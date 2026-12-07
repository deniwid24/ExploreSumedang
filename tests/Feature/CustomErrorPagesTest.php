<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PDOException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class CustomErrorPagesTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false, 'logging.default' => 'null']);
    }

    #[TestWith(['admin.dashboard', 'mitra'])]
    #[TestWith(['mitra.dashboard', 'admin'])]
    public function test_role_guards_keep_their_403_response_and_show_the_error_page(string $restrictedRoute, string $role): void
    {
        $this->actingAs(User::factory()->make(['role' => $role]));

        $this->get(route($restrictedRoute))
            ->assertForbidden()
            ->assertSeeText('Akses Ditolak')
            ->assertSeeText('Anda tidak memiliki izin')
            ->assertHeaderMissing('Location');
    }

    public function test_missing_page_shows_a_404_and_both_navigation_links_lead_to_public_pages(): void
    {
        $this->withoutVite();

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertHeaderMissing('Location')
            ->assertSeeText('Halaman Tidak Ditemukan')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('kategori.index').'"', false);

        $this->get(route('home'))->assertOk();
        $this->get(route('kategori.index'))->assertOk();
    }

    public function test_expired_csrf_token_shows_a_safe_get_link_without_replaying_the_submission(): void
    {
        $this->withoutVite();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->withHeader('Referer', 'https://external.example/form')
            ->post(route('admin.login.store'), ['password' => 'test-private-password', 'otp' => '739246'])
            ->assertStatus(419)
            ->assertSeeText('Sesi Telah Berakhir')
            ->assertSee('href="'.route('admin.login').'"', false)
            ->assertDontSee('external.example')
            ->assertDontSee('test-private-password')
            ->assertDontSee('739246')
            ->assertDontSee('<form', false)
            ->assertHeaderMissing('Location');

        $this->get(route('admin.login'))->assertOk()->assertSee('name="_token"', false);
        $this->assertGuest('web');
    }

    public function test_rate_limited_html_preserves_retry_after_and_json_keeps_its_response(): void
    {
        config(['bino.enabled' => false]);
        $this->freezeTime();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('bino-ai.reset'))->assertOk();
        }

        $this->post(route('bino-ai.reset'))
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')
            ->assertHeader('X-RateLimit-Remaining', '0')
            ->assertHeaderMissing('Refresh')
            ->assertSeeText('Terlalu Banyak Permintaan');

        $this->postJson(route('bino-ai.reset'))
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')
            ->assertExactJson(['message' => 'Too Many Attempts.']);
    }

    public function test_database_failure_renders_an_html_500_without_resolving_vite_or_leaking_details(): void
    {
        DB::connection()->setPdo(static fn () => throw new PDOException('Private database failure at C:\\private\\settings.php'));
        $this->mock(Vite::class)->shouldNotReceive('__invoke', 'asset');
        Route::get('/test-unavailable-database', static fn () => DB::select('select private_column from private_table'));

        $this->get('/test-unavailable-database')
            ->assertInternalServerError()
            ->assertSeeText('Terjadi Kesalahan Sistem')
            ->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('Private database failure')
            ->assertDontSee('private_table')
            ->assertDontSee('settings.php')
            ->assertDontSee('Stack trace')
            ->assertDontSee('SQLSTATE');

        $this->getJson('/test-unavailable-database')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Server Error']);
    }

    public function test_maintenance_returns_html_or_json_with_the_original_503_and_retry_headers(): void
    {
        $maintenance = $this->mock(MaintenanceMode::class);
        $maintenance->shouldReceive('active')->andReturnTrue();
        $maintenance->shouldReceive('data')->andReturn(['retry' => 120]);

        $this->get('/')
            ->assertServiceUnavailable()
            ->assertHeader('Retry-After', '120')
            ->assertSeeText('Layanan Sementara Tidak Tersedia');

        $this->get('/api/status')
            ->assertServiceUnavailable()
            ->assertHeader('Retry-After', '120')
            ->assertExactJson(['message' => 'Service Unavailable']);
    }

    public function test_verification_errors_keep_their_privacy_headers_and_public_json_message(): void
    {
        $url = '/verifikasi-email/halaman-hilang?otp=739246';

        $this->get($url)
            ->assertNotFound()
            ->assertSeeText('Halaman Tidak Ditemukan')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('739246');

        $this->getJson($url)
            ->assertNotFound()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertExactJson(['message' => 'Verifikasi email tidak tersedia untuk akun ini.']);
    }

    #[TestWith(['admin.error-test', 'Operasi admin belum dapat diproses. Silakan coba lagi nanti.'])]
    #[TestWith(['partner-applications.error-test', 'Pengajuan belum dapat diproses. Silakan coba lagi nanti.'])]
    public function test_scoped_storage_errors_keep_the_existing_503_and_public_message(string $name, string $message): void
    {
        Route::get('/test-storage-error', static fn () => throw new QueryException(
            'sqlite', 'select secret from private_table', [], new PDOException('Private storage failure'),
        ))->name($name);

        $this->get('/test-storage-error')
            ->assertServiceUnavailable()
            ->assertSeeText('Layanan Sementara Tidak Tersedia')
            ->assertSeeText($message)
            ->assertDontSee('private_table');

        $this->getJson('/test-storage-error')
            ->assertServiceUnavailable()
            ->assertExactJson(['message' => $message]);
    }
}
