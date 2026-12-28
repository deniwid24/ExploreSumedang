<?php

namespace Tests\Feature;

use App\Models\VisitorComplaint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AboutComplaintTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_guest_complaint_is_saved_privately_with_sensitive_fields_encrypted(): void
    {
        $this->setUpUsesIsolatedDatabase();
        $payload = [
            'full_name' => 'Pengunjung Sumedang',
            'contact' => 'pengunjung@example.test',
            'category' => 'wisata',
            'subject' => 'Informasi lokasi',
            'message' => 'Lokasi pada halaman ini perlu diperbarui.',
        ];

        $this->postJson(route('about.complaints.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('message', 'Pengaduan berhasil tersimpan. Admin dapat menindaklanjuti lewat kontak yang Anda berikan.')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store');

        $complaint = VisitorComplaint::query()->sole();
        $this->assertSame($payload['full_name'], $complaint->full_name);
        $this->assertSame($payload['contact'], $complaint->contact);
        $this->assertSame($payload['category'], $complaint->category);
        $this->assertSame($payload['subject'], $complaint->subject);
        $this->assertSame($payload['message'], $complaint->message);
        $this->assertSame('visitor', $complaint->source);
        $this->assertSame('new', $complaint->status);
        $this->assertNotSame($payload['full_name'], DB::table('visitor_complaints')->value('full_name'));
        $this->assertNotSame($payload['contact'], DB::table('visitor_complaints')->value('contact'));
        $this->assertNotSame($payload['subject'], DB::table('visitor_complaints')->value('subject'));
        $this->assertNotSame($payload['message'], DB::table('visitor_complaints')->value('message'));

        $this->get(route('about.index'))->assertOk()
            ->assertDontSeeText($payload['full_name'])
            ->assertDontSeeText($payload['contact'])
            ->assertDontSeeText($payload['subject'])
            ->assertDontSeeText($payload['message']);
        $this->assertGuest();
    }

    public function test_invalid_fields_and_client_controlled_metadata_are_rejected(): void
    {
        $this->setUpUsesIsolatedDatabase();

        $this->postJson(route('about.complaints.store'), [
            'contact' => 'not a contact',
            'category' => 'invented',
            'message' => 'short',
            'status' => 'published',
            'created_at' => '2020-01-01',
            'id' => 42,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'contact', 'category', 'subject', 'message', 'status', 'created_at', 'id']);

        $this->assertDatabaseCount('visitor_complaints', 0);
    }

    public function test_complaint_submission_is_rate_limited(): void
    {
        $this->setUpUsesIsolatedDatabase();
        $payload = [
            'full_name' => 'Pengunjung',
            'contact' => '08123456789',
            'category' => 'saran',
            'subject' => 'Masukan katalog',
            'message' => 'Mohon tambahkan keterangan yang lebih lengkap.',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('about.complaints.store'), $payload)->assertCreated();
        }

        $this->postJson(route('about.complaints.store'), $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('visitor_complaints', 5);
    }

    public function test_complaint_submission_requires_a_valid_web_session_token(): void
    {
        $this->setUpUsesIsolatedDatabase();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('about.complaints.store'), [
            'full_name' => 'Pengunjung',
            'contact' => 'pengunjung@example.test',
            'category' => 'saran',
            'subject' => 'Masukan',
            'message' => 'Masukan untuk menguji perlindungan formulir.',
        ])->assertStatus(419);

        $this->assertDatabaseCount('visitor_complaints', 0);
    }
}
