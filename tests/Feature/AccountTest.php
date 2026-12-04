<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PartnerApplication;
use App\Models\User;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_account_shows_identity_and_closed_registration_for_a_user_without_applications(): void
    {
        $user = User::factory()->unverified()->create();
        config(['partner-registration.enabled' => false]);

        $this->actingAs($user->fresh())->get(route('account'))->assertOk()
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeText([$user->name, $user->email, 'Email belum terverifikasi', 'Belum mengajukan', 'Pendaftaran mitra belum dibuka.'])
            ->assertSeeText('Lihat informasi pendaftaran')
            ->assertDontSee('href="'.route('partner-email-verification.show').'"', false)
            ->assertSeeHtml('action="'.route('logout').'"');
    }

    public function test_account_shows_only_its_pending_and_rejected_applications_and_escapes_business_names(): void
    {
        $user = User::factory()->unverified()->create();
        $pending = PartnerApplication::factory()->for($user)->create([
            'business_name' => 'Usaha QA <contoh>', 'terms_version' => 'qa',
        ]);
        $rejected = PartnerApplication::factory()->for($user)->for($pending->category)->create([
            'status' => PartnerApplication::STATUS_REJECTED, 'terms_version' => 'qa',
        ]);
        $other = PartnerApplication::factory()->for($pending->category)->create(['terms_version' => 'qa']);

        $this->actingAs($user->fresh())->get(route('account', ['user_id' => $other->user_id]))->assertOk()
            ->assertSee($pending->business_name)
            ->assertDontSee($pending->business_name, false)
            ->assertSeeText([$rejected->business_name, 'Menunggu persetujuan', 'Ditolak'])
            ->assertSeeHtml('href="'.route('partner-email-verification.show').'"')
            ->assertDontSeeText([$other->business_name, $other->user->email, $pending->owner_whatsapp, $pending->business_address]);
    }

    public function test_account_links_to_the_open_registration_form_when_configuration_is_complete(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->umkm()->create();
        config([
            'partner-registration.enabled' => true,
            'partner-registration.terms_version' => 'qa',
            'partner-registration.terms_url' => 'https://example.test/syarat-ketentuan-mitra',
            'partner-registration.category_slugs.umkm' => [$category->slug],
        ]);

        $this->actingAs($user->fresh())->get(route('account'))->assertOk()
            ->assertSeeHtml('class="es-button es-button--primary" href="'.route('partner-applications.create').'">Daftar Mitra</a>')
            ->assertSeeText('Email terverifikasi')
            ->assertDontSeeText('Lihat informasi pendaftaran');
    }
}
