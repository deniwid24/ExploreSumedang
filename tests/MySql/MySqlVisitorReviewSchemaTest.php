<?php

namespace Tests\MySql;

use App\Models\Destination;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesMySqlSchema;
use Tests\MySqlTestCase;

class MySqlVisitorReviewSchemaTest extends MySqlTestCase
{
    use UsesMySqlSchema;

    public function test_guarded_mysql_enforces_review_constraints_and_surfaces_approved_rating_in_catalog(): void
    {
        $destination = Destination::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $business = Umkm::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $row = ['destination_id' => $destination->id, 'rating' => 2, 'created_at' => now(), 'updated_at' => now()];
        $checkConstraint = $this->checkConstraintErrorCode();
        $invalid = [
            [['destination_id' => null], $checkConstraint],
            [['umkm_id' => $business->id], $checkConstraint],
            [['rating' => 6], $checkConstraint],
            [['status' => 'approved'], $checkConstraint],
            [['destination_id' => 0], 1452],
        ];
        foreach ($invalid as [$overrides, $nativeCode]) {
            try {
                DB::table('visitor_reviews')->insert(array_replace($row, $overrides));
                $this->fail('MySQL accepted a review that violates a database constraint.');
            } catch (QueryException $exception) {
                $this->assertSame($nativeCode, (int) $exception->errorInfo[1]);
            }
        }

        $this->post(route('wisata.reviews.store', $destination->slug), ['rating' => '2'])->assertRedirect();
        $review = $destination->reviews()->sole();
        $this->get(route('wisata.index'))->assertOk()->assertDontSeeText('2,0 (1 ulasan)');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.reviews.decide', [$review, 'approve']), ['decision_reason' => 'Pengalaman relevan.'])->assertRedirect();
        $this->get(route('wisata.index'))->assertOk()->assertSeeText('2,0 (1 ulasan)');
    }
}
