<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorComplaint;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class V311SupportTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_only_an_admin_can_change_public_contact_details_and_clear_them(): void
    {
        $settings = route('admin.settings.contacts');
        $update = route('admin.settings.contacts.update');
        $contact = [
            'email' => 'contact@example.test',
            'instagram' => 'explore_fixture',
            'whatsapp' => '081234567890',
            'address' => 'Alamat contoh QA',
        ];

        $this->get($settings)->assertRedirectToRoute('admin.login');
        $this->patch($update, $contact)->assertRedirectToRoute('admin.login');
        foreach (['user', 'mitra'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get($settings)->assertForbidden();
            $this->patch($update, $contact)->assertForbidden();
        }
        $this->assertDatabaseCount('site_contacts', 0);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get($settings)->assertOk()->assertHeaderContains('Cache-Control', 'no-store');
        $this->patchJson($update, array_replace($contact, [
            'email' => 'invalid',
            'instagram' => 'https://example.test/',
            'whatsapp' => 'invalid',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'instagram', 'whatsapp']);
        $this->assertDatabaseCount('site_contacts', 0);
        $this->patch($update, $contact)->assertRedirectToRoute('admin.settings.contacts')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('site_contacts', array_replace($contact, ['id' => 1, 'instagram' => '@explore_fixture']));

        $this->get(route('about.index'))->assertOk()
            ->assertSee('mailto:contact@example.test', false)
            ->assertSee('https://www.instagram.com/explore_fixture/', false)
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSeeText('Alamat contoh QA');

        $this->patch($update, array_fill_keys(array_keys($contact), null))
            ->assertRedirectToRoute('admin.settings.contacts')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('site_contacts', 1);
        $this->assertDatabaseHas('site_contacts', ['id' => 1, 'email' => null, 'instagram' => null, 'whatsapp' => null, 'address' => null]);
        $this->get(route('about.index'))->assertOk()
            ->assertDontSee('mailto:contact@example.test', false)
            ->assertSeeText('Informasi sedang disiapkan');
    }

    public function test_complaints_are_private_and_an_admin_can_filter_and_update_their_status(): void
    {
        $visitor = [
            'full_name' => 'Nama pengunjung QA',
            'contact' => 'visitor@example.test',
            'category' => 'saran',
            'subject' => 'Subjek pengunjung QA',
            'message' => 'Pesan pengunjung QA yang hanya dapat dibaca admin.',
        ];
        $this->postJson(route('about.complaints.store'), $visitor)->assertCreated();
        $first = VisitorComplaint::query()->sole();
        $partner = [
            'full_name' => 'Nama mitra QA',
            'contact' => '081234567890',
            'category' => 'saran',
            'subject' => 'Subjek mitra QA',
            'message' => 'Pesan bantuan QA yang hanya dapat dibaca admin.',
        ];
        $inbox = route('admin.complaints.index');
        $update = route('admin.complaints.update', $first);
        $this->get($inbox)->assertRedirectToRoute('admin.login');
        $this->patch($update, ['status' => 'done'])->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create(['role' => 'mitra']));
        $this->post(route('mitra.help.complaints.store'), $partner)->assertRedirectToRoute('mitra.help');
        $second = VisitorComplaint::query()->where('source', 'partner')->sole();
        $this->assertSame('akun_mitra', $second->category);
        $this->assertSame('new', $second->status);
        $this->get($inbox)->assertForbidden();
        $this->patch($update, ['status' => 'done'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->get($inbox)->assertForbidden();
        $this->patch($update, ['status' => 'done'])->assertForbidden();
        $this->assertSame('new', $first->fresh()->status);
        $this->get(route('about.index'))->assertOk()
            ->assertDontSeeText($visitor['subject'])->assertDontSeeText($partner['subject']);
        $this->assertNotSame($partner['message'], DB::table('visitor_complaints')->where('id', $second->id)->value('message'));

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get($inbox)->assertOk()->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeText($visitor['subject'])->assertSeeText($partner['subject'])
            ->assertSee('mailto:visitor@example.test', false)
            ->assertSee('https://wa.me/6281234567890', false);
        $this->get(route('admin.complaints.index', ['source' => 'partner']))->assertOk()
            ->assertSeeText($partner['subject'])->assertDontSeeText($visitor['subject']);
        $this->patchJson($update, ['status' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('new', $first->fresh()->status);
        $this->patch($update, ['status' => 'done'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('done', $first->fresh()->status);
        $this->assertSame('new', $second->fresh()->status);
        $this->get(route('admin.complaints.index', ['status' => 'done']))->assertOk()
            ->assertSeeText($visitor['subject'])->assertDontSeeText($partner['subject']);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('newComplaints', 1);
    }
}
