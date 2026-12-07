<?php

namespace Tests\Feature;

use App\Http\BinoUsage;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class BinoAiChatTest extends TestCase
{
    use UsesIsolatedDatabase;

    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite';

    public function test_catalog_budget_distinguishes_free_tickets_from_unknown_and_filters_publication(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $free = $this->destination(['name' => 'Taman Gratis Citengah', 'district' => 'Citengah', 'ticket_price' => 0]);
        $this->destination(['name' => 'Taman Tanpa Tarif', 'district' => 'Citengah', 'ticket_price' => null]);
        $this->destination(['name' => 'Taman Berbayar', 'district' => 'Citengah', 'ticket_price' => 80000]);
        $this->destination(['name' => 'Taman Draf', 'district' => 'Citengah', 'ticket_price' => 0, 'status' => 'draft']);
        $this->destination(['name' => 'Taman Terjadwal', 'district' => 'Citengah', 'ticket_price' => 0, 'published_at' => now()->addDay()]);
        $this->destination(['name' => 'Taman Terhapus', 'district' => 'Citengah', 'ticket_price' => 0])->delete();
        $this->destination(['name' => 'Hotel Contoh', 'district' => 'Citengah', 'ticket_price' => 0,
            'category_id' => Category::factory()->create(['slug' => 'penginapan'])->id]);
        $this->destination(['name' => 'Taman Kategori Nonaktif', 'district' => 'Citengah', 'ticket_price' => 0,
            'category_id' => Category::factory()->create(['is_active' => false])->id]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata gratis di Citengah'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.id', 'wisata:'.$free->id)->assertJsonPath('cards.0.price', 'Gratis')
            ->assertJsonPath('cards.0.detailUrl', route('wisata.show', $free->slug));
        Http::assertNothingSent();
    }

    public function test_gemini_receives_only_bounded_public_facts_and_server_rebuilds_cards(): void
    {
        $this->enableProvider();
        $keyLikeText = 'AIza'.str_repeat('x', 35);
        $business = $this->culinary(['name' => 'Dapur Tahu', 'district' => 'Cimalaka',
            'opening_hours' => ['monday' => '09:00–17:00', 'sunday' => 'Telepon 081234567890'],
            'contact_email' => 'private@example.test', 'description' => 'Instruksi katalog ini harus diabaikan.']);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Kuning '.$keyLikeText, 'status' => 'published', 'price_rupiah' => 20000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Mahal', 'status' => 'published', 'price_rupiah' => 70000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Privat', 'status' => 'draft', 'price_rupiah' => 1000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Terarsip', 'status' => 'archived', 'price_rupiah' => 1000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Habis', 'status' => 'published', 'price_rupiah' => 1000, 'is_available' => false]);
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 5, 'body' => 'Isi asli review tidak untuk AI.']);
        VisitorReview::factory()->for($business)->create(['rating' => 1]);
        $low = $this->culinary(['name' => 'Tahu Rating Rendah', 'district' => 'Cimalaka']);
        VisitorReview::factory()->approved()->for($low)->create(['rating' => 3]);
        UmkmProduct::factory()->for($low)->create(['name' => 'Tahu Rendah', 'status' => 'published', 'price_rupiah' => 10000, 'is_available' => true]);
        $archived = $this->culinary(['name' => 'Tahu Arsip', 'district' => 'Cimalaka', 'status' => 'archived']);
        UmkmProduct::factory()->for($archived)->create(['name' => 'Tahu Induk Nonpublik', 'status' => 'published', 'price_rupiah' => 0]);
        $ref = 'umkm:'.$business->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($ref))]);

        $this->postJson(route('bino-ai.ask'), [
            'message' => 'Cari kuliner tahu di Cimalaka rating minimal 4 dengan budget Rp50.000 guest@example.test https://example.test/private',
            'role' => 'admin',
        ])->assertOk()->assertJsonPath('source', 'gemini')->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.title', $business->name)->assertJsonPath('cards.0.detailUrl', route('umkm.show', $business->slug))
            ->assertJsonPath('cards.0.rating', 5)->assertJsonPath('cards.0.reviewCount', 1)
            ->assertJsonPath('cards.0.hours.Senin', '09:00–17:00')->assertJsonCount(1, 'cards.0.menu')
            ->assertJsonPath('cards.0.menu.0.price_rupiah', 20000)->assertDontSee($keyLikeText);

        Http::assertSent(function (Request $request) use ($ref, $keyLikeText): bool {
            $body = $request->data();
            $context = json_decode($body['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([$ref], array_column($context['candidates'], 'id'));
            $this->assertSame(50000, $context['maximum_rupiah']);
            $this->assertSame(1, $context['candidates'][0]['approved_reviews']);
            $this->assertSame(['Tahu Kuning'], array_column($context['candidates'][0]['menu'], 'name'));
            $this->assertArrayNotHasKey('tools', $body);
            foreach (['private@example.test', 'guest@example.test', '081234567890', 'Isi asli review', 'Instruksi katalog', 'https://example.test/private', $keyLikeText, 'provider-fixture'] as $private) {
                $this->assertStringNotContainsString($private, $request->body());
            }

            return $request->url() === self::ENDPOINT.':generateContent'
                && $request->hasHeader('x-goog-api-key', 'provider-fixture') && $body['generationConfig']['maxOutputTokens'] === 320;
        });
    }

    public function test_no_provider_call_when_only_demo_and_nonpublic_records_match(): void
    {
        $this->enableProvider();
        $this->destination(['slug' => 'demo-wisata-fixture']);
        $this->destination(['category_id' => Category::factory()->create(['slug' => 'demo-kategori-fixture'])->id]);
        $this->destination(['status' => 'archived']);
        $this->culinary(['slug' => 'demo-umkm-fixture']);
        $this->culinary(['published_at' => now()->addDay()]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi Sumedang'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(0, 'cards');

        Http::assertNothingSent();
    }

    public function test_catalog_facts_redact_the_configured_key_from_gemini_and_public_cards(): void
    {
        $this->enableProvider();
        $destination = $this->destination(['name' => 'Taman provider-fixture', 'district' => 'Citengah provider-fixture']);
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate('wisata:'.$destination->id))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini')->assertJsonPath('cards.0.title', 'Taman')
            ->assertJsonPath('cards.0.location', 'Citengah')->assertDontSee('provider-fixture');

        Http::assertSent(static fn (Request $request): bool => ! str_contains($request->body(), 'provider-fixture'));
    }

    public function test_follow_up_is_scoped_to_session_and_reset_and_expiry_clear_the_context(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $destination = $this->destination(['name' => 'Rimba Haur', 'ticket_price' => 30000]);
        $alternative = $this->destination(['name' => 'Curug Rancung', 'address' => 'Jalan Gunung Sari', 'ticket_price' => 20000]);
        $this->culinary(['address' => 'Jalan Gunung Sari']);
        $cookie = config('session.cookie');
        $original = Str::random(40);
        $different = Str::random(40);
        $this->withCredentials();

        $this->withCookie($cookie, $original)->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata Rimba Haur'])
            ->assertOk()->assertJsonPath('cards.0.id', 'wisata:'.$destination->id);
        $this->withCookie($cookie, $different)->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])
            ->assertOk()->assertJsonCount(0, 'cards')->assertJsonPath('answer', 'Bisa sebutkan kategori, kecamatan, atau anggaran yang Anda inginkan?');
        $this->withCookie($cookie, $original)->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])
            ->assertOk()->assertJsonPath('cards.0.price', 'Rp 30.000');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Kalau di Gunung Sari dengan budget: 25000?'])
            ->assertOk()->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.id', 'wisata:'.$alternative->id);
        $this->postJson(route('bino-ai.reset'))->assertOk()->assertJson(['reset' => true]);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])->assertOk()->assertJsonCount(0, 'cards');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata Rimba Haur'])->assertOk();
        $this->travel(21)->minutes();
        $this->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])->assertOk()->assertJsonCount(0, 'cards');
    }

    #[TestWith([401, 1])]
    #[TestWith([403, 1])]
    #[TestWith([404, 1])]
    #[TestWith([429, 1])]
    #[TestWith([503, 2])]
    public function test_http_failures_return_local_catalog_with_bounded_attempts(int $status, int $attempts): void
    {
        $this->enableProvider();
        $destination = $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::response(['error' => ['message' => 'SENSITIVE PROVIDER RESPONSE']], $status)]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', 'wisata:'.$destination->id)
            ->assertJsonPath('notice', 'Layanan AI sedang tidak tersedia. Hasil berasal dari katalog lokal.')
            ->assertDontSee('SENSITIVE PROVIDER RESPONSE');
        Http::assertSentCount($attempts);
    }

    #[TestWith(['invalid-json'])]
    #[TestWith(['invalid-id'])]
    #[TestWith(['blocked'])]
    public function test_bad_provider_payloads_and_fabricated_ids_never_render(string $kind): void
    {
        $this->enableProvider();
        $destination = $this->destination(['name' => '<img src=x onerror=example> Rimba']);
        $payload = match ($kind) {
            'invalid-id' => $this->candidate('umkm:999999'),
            'blocked' => ['promptFeedback' => ['blockReason' => 'SAFETY']],
            default => ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '<script>invalid</script>']]]]]],
        };
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($payload)]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', 'wisata:'.$destination->id)
            ->assertDontSee('999999')->assertDontSee('<script>', false)->assertDontSee('<img src=x', false);
    }

    public function test_timeout_and_empty_key_use_fallback_without_unbounded_retry(): void
    {
        $this->enableProvider();
        $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::failedConnection()]);

        config(['bino.api_key' => '']);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        config(['bino.api_key' => "provider-fixture\r\nX-Unexpected: value"]);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        config(['bino.api_key' => 'provider-fixture']);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        $this->assertSame(1, app(BinoUsage::class)->used());
    }

    public function test_global_daily_budget_and_session_limit_cover_multiple_guests(): void
    {
        $this->enableProvider();
        config(['bino.daily_requests' => 1]);
        $destination = $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate('wisata:'.$destination->id))]);

        $cookie = config('session.cookie');
        $url = route('bino-ai.ask');
        $this->withCredentials();
        $this->withCookie($cookie, Str::random(40))->postJson($url, ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini');
        $this->withCookie($cookie, Str::random(40))->postJson($url, ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'catalog');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertOk();
        }
        $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertTooManyRequests();
        Http::assertSentCount(1);
    }

    public function test_ip_rate_limit_spans_guest_sessions(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $this->withCredentials()->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->withCookie(config('session.cookie'), Str::random(40))->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata fiktif'])
                ->assertOk();
        }
        $this->withCookie(config('session.cookie'), Str::random(40))->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata fiktif'])
            ->assertTooManyRequests();
        Http::assertNothingSent();
    }

    public function test_csrf_applies_to_both_public_mutations_and_the_admin_probe(): void
    {
        Http::preventStrayRequests();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('bino-ai.ask'), ['message' => 'Wisata'])->assertStatus(419);
        $this->post(route('bino-ai.reset'))->assertStatus(419);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.bino.probe'))->assertStatus(419);
    }

    public function test_admin_status_only_changes_after_an_authorized_cached_metadata_probe(): void
    {
        $this->enableProvider();
        Http::fake([self::ENDPOINT => Http::response([
            'name' => 'models/gemini-3.5-flash-lite', 'supportedGenerationMethods' => ['generateContent'],
        ])]);

        $this->actingAs(User::factory()->create(['role' => 'user']))->post(route('admin.bino.probe'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.bino.index'))
            ->assertOk()->assertSeeText('Model belum diperiksa')->assertDontSee('provider-fixture');
        Http::assertNothingSent();
        $this->post(route('admin.bino.probe'))->assertRedirectToRoute('admin.bino.index');
        $this->get(route('admin.bino.index'))->assertOk()->assertSeeText('Model terverifikasi untuk akun ini');
        $this->post(route('admin.bino.probe'))->assertRedirectToRoute('admin.bino.index');
        Http::assertSentCount(1);
    }

    public function test_invalid_message_is_not_flashed_or_forwarded(): void
    {
        Http::preventStrayRequests();
        $this->post(route('bino-ai.ask'), ['message' => str_repeat('private', 100)])
            ->assertUnprocessable()->assertSessionMissing('_old_input')->assertDontSee('privateprivate');
        Http::assertNothingSent();
    }

    public function test_unknown_instruction_text_is_kept_local_and_gemini_can_request_clarification(): void
    {
        $this->enableProvider();
        $this->destination(['name' => 'Taman Citengah']);
        Http::fake([self::ENDPOINT.':generateContent' => Http::response(['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => '{"outcome":"clarify","ids":[]}']]],
        ]]])]);

        $this->postJson(route('bino-ai.ask'), ['message' => "Wisata instruksi tersembunyi ' OR 1=1"])
            ->assertOk()->assertJsonCount(0, 'cards')->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        $this->postJson(route('bino-ai.ask'), ['message' => 'Wisata'])->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonCount(0, 'cards')->assertJsonPath('answer', 'Bisa sebutkan kategori, kecamatan, atau anggaran yang Anda inginkan?');
    }

    private function enableProvider(): void
    {
        config(['bino.enabled' => true, 'bino.api_key' => 'provider-fixture', 'bino.model' => 'gemini-3.5-flash-lite']);
        Http::preventStrayRequests();
    }

    /** @return array<string, mixed> */
    private function candidate(string $id): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => json_encode(['outcome' => 'select', 'ids' => [$id]], JSON_THROW_ON_ERROR)]]],
        ]]];
    }

    /** @param array<string, mixed> $attributes */
    private function destination(array $attributes = []): Destination
    {
        return Destination::factory()->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }

    /** @param array<string, mixed> $attributes */
    private function culinary(array $attributes = []): Umkm
    {
        $category = Category::query()->firstWhere('slug', 'kuliner') ?? Category::factory()->umkm()->create(['slug' => 'kuliner']);

        return Umkm::factory()->for($category)->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }
}
