<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\PartnerApplication;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VisitorReview;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class VisitorReviewTest extends TestCase
{
    use UsesIsolatedDatabase;

    public function test_guest_submission_to_both_public_targets_stays_pending_and_private(): void
    {
        foreach (['wisata' => $this->destination(), 'umkm' => $this->business()] as $type => $target) {
            $this->post(route($type.'.reviews.store', $target->slug), [
                'rating' => '4', 'display_name' => 'Nama samaran', 'body' => 'Teks masih menunggu.',
            ])->assertRedirect(route($type.'.show', $target->slug).'#tulis-ulasan')
                ->assertSessionHas('review_status', 'Ulasan Anda dikirim dan menunggu moderasi.');

            $review = $target->reviews()->sole();
            $this->assertSame('pending', $review->status);
            $this->assertSame(4, $review->rating);
            $this->assertNull($review->reviewed_by);
            $this->get(route($type.'.show', $target->slug))->assertOk()
                ->assertSeeText('Belum ada rating')->assertSeeText('menunggu moderasi')->assertDontSeeText($review->body);
        }
        $this->assertGuest();
    }

    #[TestWith([0])]
    #[TestWith([6])]
    #[TestWith([2.5])]
    #[TestWith([true])]
    #[TestWith([[5]])]
    public function test_rating_requires_an_integer_between_one_and_five(mixed $rating): void
    {
        $this->postJson(route('wisata.reviews.store', $this->destination()->slug), ['rating' => $rating])
            ->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->assertDatabaseCount('visitor_reviews', 0);
    }

    public function test_hidden_archived_deleted_and_missing_targets_cannot_receive_reviews(): void
    {
        $trashed = $this->business();
        $trashed->delete();
        $hidden = $this->destination();
        $hidden->category->update(['is_active' => false]);
        $targets = [
            ['wisata', Destination::factory()->create()->slug],
            ['wisata', $hidden->slug],
            ['umkm', Umkm::factory()->create(['status' => 'archived'])->slug],
            ['umkm', $trashed->slug],
            ['wisata', 'missing'],
        ];
        foreach ($targets as [$type, $slug]) {
            $this->postJson(route($type.'.reviews.store', $slug), ['rating' => 3])->assertNotFound();
        }
        $this->assertDatabaseCount('visitor_reviews', 0);
    }

    public function test_guest_fields_honeypot_duplicate_and_rate_limit(): void
    {
        $url = route('wisata.reviews.store', $this->destination()->slug);
        $this->postJson($url, [
            'rating' => 5, 'status' => 'approved', 'reviewed_by' => 1, 'destination_id' => 1,
            'website' => 'filled', 'display_name' => 'qa@example.test', 'body' => 'Hubungi 0812 3456 7890',
        ])->assertUnprocessable()->assertJsonValidationErrors(['status', 'reviewed_by', 'destination_id', 'website', 'display_name', 'body']);

        $this->post($url, ['rating' => 5])->assertRedirect();
        $this->postJson($url, ['rating' => 4])->assertUnprocessable()->assertJsonValidationErrors('rating');
        for ($attempt = 0; $attempt < 7; $attempt++) {
            $this->postJson($url, ['rating' => 0])->assertUnprocessable();
        }
        $this->postJson($url, ['rating' => 5])->assertTooManyRequests();
        $this->assertDatabaseCount('visitor_reviews', 1);
        $this->assertNull(VisitorReview::query()->sole()->display_name);
    }

    public function test_review_writes_require_csrf(): void
    {
        $target = $this->destination();
        $review = VisitorReview::factory()->for($target)->create();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('wisata.reviews.store', $target->slug), ['rating' => 4])->assertStatus(419);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.reviews.decide', [$review, 'approve']), ['decision_reason' => 'Relevan.'])->assertStatus(419);
        $this->assertSame('pending', $review->fresh()->status);
    }

    #[TestWith(['user'])]
    #[TestWith(['mitra'])]
    public function test_non_admins_cannot_read_or_moderate_pending_reviews(string $role): void
    {
        $review = VisitorReview::factory()->create();
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('admin.reviews.index'))->assertForbidden();
        $this->get(route('admin.reviews.show', $review))->assertForbidden();
        $this->post(route('admin.reviews.decide', [$review, 'approve']), ['decision_reason' => 'Relevan.'])->assertForbidden();
        $this->assertSame('pending', $review->fresh()->status);
    }

    public function test_approval_updates_public_aggregates_and_preserves_original_rating_and_content(): void
    {
        $target = $this->destination();
        $originalBody = '<script>Ulasan asli</script>';
        VisitorReview::factory()->approved()->for($target)->create(['rating' => 5]);
        $pending = VisitorReview::factory()->for($target)->create(['rating' => 1, 'body' => $originalBody]);
        VisitorReview::factory()->rejected()->for($target)->create(['rating' => 1, 'body' => 'Teks ditolak privat.']);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('wisata.show', $target->slug);

        $this->get($url)->assertOk()->assertSeeText('5,0')->assertSeeText('(1 ulasan)')->assertDontSeeText('Ulasan asli');
        $this->actingAs($admin)->postJson(route('admin.reviews.decide', [$pending, 'approve']), ['decision_reason' => 'Relevan.', 'rating' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->post(route('admin.reviews.decide', [$pending, 'approve']), ['decision_reason' => 'Alasan audit privat.'])
            ->assertRedirectToRoute('admin.reviews.show', $pending);
        $this->post(route('admin.reviews.decide', [$pending, 'reject']), ['decision_reason' => 'Keputusan kedua.', 'rejection_basis' => 'spam'])
            ->assertStatus(409);

        $pending->refresh();
        $this->assertSame('approved', $pending->status);
        $this->assertSame($admin->id, $pending->reviewed_by);
        $this->assertNotNull($pending->reviewed_at);
        $this->assertSame('Alasan audit privat.', $pending->decision_reason);
        $this->assertSame(1, $pending->rating);
        $this->assertSame($originalBody, $pending->body);
        $this->get($url)->assertOk()->assertSeeText('3,0')->assertSeeText('(2 ulasan)')
            ->assertSee($originalBody)->assertDontSee($originalBody, false)
            ->assertDontSeeText('Alasan audit privat.')->assertDontSeeText('Teks ditolak privat.');
        $this->get(route('admin.reviews.show', $pending))->assertOk()->assertSeeText('Waktu moderasi');
    }

    public function test_allowed_rejection_basis_and_audit_survive_target_soft_deletion(): void
    {
        $business = $this->business();
        $review = VisitorReview::factory()->for($business)->create(['rating' => 2]);
        $business->delete();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $route = route('admin.reviews.decide', [$review, 'reject']);

        $this->postJson($route, ['decision_reason' => 'Nilai rendah.', 'rejection_basis' => 'low_rating'])
            ->assertUnprocessable()->assertJsonValidationErrors('rejection_basis');
        $this->post($route, ['decision_reason' => 'Pesan di luar topik.', 'rejection_basis' => 'off_topic'])
            ->assertRedirectToRoute('admin.reviews.show', $review);
        $this->get(route('admin.reviews.show', $review))->assertOk()->assertSeeText($business->name)
            ->assertSeeText('Tidak terkait pengalaman pada target. Pesan di luar topik.');
        $this->assertSame('rejected', $review->fresh()->status);
        $this->get(route('umkm.show', $business->slug))->assertNotFound();
    }

    public function test_approved_rating_reaches_home_catalog_bino_and_admin_filters_without_leaking_comments(): void
    {
        $destination = $this->destination(['name' => 'Wisata %_ Asri']);
        $business = $this->business(['category_id' => Category::factory()->umkm()->create(['slug' => 'kuliner'])->id]);
        VisitorReview::factory()->approved()->for($destination)->create(['rating' => 4, 'display_name' => 'Alias wisata']);
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 2, 'body' => 'Komentar usaha hanya pada detail.']);
        VisitorReview::factory()->for($business)->create(['rating' => 5, 'body' => 'Pending privat.']);
        VisitorReview::factory()->approved()->for($this->destination(['name' => 'Wisata XY Asri']))->create(['rating' => 4]);

        $this->get(route('home'))->assertOk()->assertSeeText('4,0 (1 ulasan)')->assertSeeText('2,0 (1 ulasan)');
        $this->get(route('wisata.index'))->assertOk()->assertSeeText('4,0 (1 ulasan)');
        $this->get(route('umkm.index', ['category' => 'kuliner']))->assertOk()->assertSeeText('2,0 (1 ulasan)');
        $this->get(route('umkm.show', $business->slug))->assertOk()->assertSeeText('2,0')->assertSeeText('Komentar usaha hanya pada detail.')->assertDontSeeText('Pending privat.');
        $this->get(route('bino-ai.index'))->assertOk()->assertSeeText('2.0')->assertDontSeeText('Komentar usaha hanya pada detail.')->assertDontSeeText('Alias wisata');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.reviews.index', [
            'q' => '%_', 'type' => 'wisata', 'status' => 'approved', 'rating' => '4',
        ]))->assertOk()->assertSeeText('Alias wisata')->assertDontSeeText('Wisata XY Asri')->assertDontSeeText('Pending privat.');
        $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('Menunggu moderasi');
    }

    public function test_partner_rating_filters_read_only_approved_reviews_for_their_business(): void
    {
        $owner = User::factory()->create(['role' => 'mitra']);
        $business = $this->business(['owner_id' => $owner->id]);
        PartnerApplication::factory()->for($owner)->for($business->category)->create([
            'status' => 'approved', 'approved_umkm_id' => $business->id, 'terms_version' => 'tests',
        ]);
        $other = $this->business();
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 2, 'body' => 'Ulasan sendiri dua bintang.']);
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 4, 'body' => 'Ulasan sendiri empat bintang.']);
        VisitorReview::factory()->for($business)->create(['body' => 'Pending privat.']);
        VisitorReview::factory()->rejected()->for($business)->create(['body' => 'Ditolak privat.']);
        VisitorReview::factory()->approved()->for($other)->create(['body' => 'Ulasan milik usaha lain.']);

        $this->actingAs($owner)->get(route('mitra.reviews.index', ['usaha' => $other->id]))->assertNotFound();
        $this->get(route('mitra.reviews.index', ['usaha' => $business->id, 'rating' => 2]))->assertOk()
            ->assertSeeText('3,0')->assertSeeText('2 ulasan')->assertSeeText('Ulasan sendiri dua bintang.')
            ->assertDontSeeText('Ulasan sendiri empat bintang.')->assertDontSeeText('Pending privat.')
            ->assertDontSeeText('Ditolak privat.')->assertDontSeeText('Ulasan milik usaha lain.');
        $this->get(route('mitra.dashboard'))->assertOk()->assertSeeText('2 ulasan')->assertSeeText('Ulasan sendiri empat bintang.');
    }

    public function test_review_pages_preserve_filters_and_show_only_the_requested_slice(): void
    {
        $owner = User::factory()->create(['role' => 'mitra']);
        $business = $this->business(['owner_id' => $owner->id]);
        PartnerApplication::factory()->for($owner)->for($business->category)->create([
            'status' => 'approved', 'approved_umkm_id' => $business->id, 'terms_version' => 'tests',
        ]);
        $first = VisitorReview::factory()->approved()->for($business)->create(['rating' => 4, 'body' => 'Ulasan paling lama.']);
        VisitorReview::factory()->approved()->for($business)->count(12)->create(['rating' => 4, 'reviewed_by' => $first->reviewed_by]);
        $latest = VisitorReview::factory()->approved()->for($business)->create([
            'rating' => 4, 'reviewed_by' => $first->reviewed_by, 'body' => 'Ulasan paling baru.',
        ]);

        $this->get(route('umkm.show', ['slug' => $business->slug, 'ulasan' => 3]))->assertOk()
            ->assertSeeText($first->body)->assertDontSeeText($latest->body);
        $this->actingAs($owner)->get(route('mitra.reviews.index', ['usaha' => $business->id, 'rating' => 4, 'page' => 2]))
            ->assertOk()->assertSeeText($first->body)->assertDontSeeText($latest->body)->assertSee('rating=4');
        $this->actingAs($first->reviewer)->get(route('admin.reviews.index', ['type' => 'umkm', 'rating' => 4, 'page' => 2]))
            ->assertOk()->assertSeeText($first->body)->assertDontSeeText($latest->body)->assertSee('type=umkm');
    }

    #[TestWith(['no target'])]
    #[TestWith(['two targets'])]
    #[TestWith(['orphan target'])]
    #[TestWith(['invalid rating'])]
    #[TestWith(['fractional rating'])]
    #[TestWith(['missing audit'])]
    public function test_database_preserves_target_rating_and_moderation_invariants(string $problem): void
    {
        $destination = Destination::factory()->create();
        $business = Umkm::factory()->create();
        $row = ['destination_id' => $destination->id, 'rating' => 3, 'created_at' => now(), 'updated_at' => now()];
        $row = array_replace($row, match ($problem) {
            'no target' => ['destination_id' => null],
            'two targets' => ['umkm_id' => $business->id],
            'orphan target' => ['destination_id' => $destination->id + 1],
            'invalid rating' => ['rating' => 6],
            'fractional rating' => ['rating' => 2.5],
            'missing audit' => ['status' => 'approved'],
        });

        $this->expectException(QueryException::class);
        DB::table('visitor_reviews')->insert($row);
    }

    /** @param array<string, mixed> $attributes */
    private function destination(array $attributes = []): Destination
    {
        return Destination::factory()->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }

    /** @param array<string, mixed> $attributes */
    private function business(array $attributes = []): Umkm
    {
        return Umkm::factory()->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }
}
