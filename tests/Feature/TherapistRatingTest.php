<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\TherapistProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TherapistRatingTest extends TestCase
{
    use RefreshDatabase;

    private function makeReview(TherapistProfile $profile, int $rating, bool $visible = true): Review
    {
        return Review::factory()->create([
            'therapist_profile_id' => $profile->id,
            'rating' => $rating,
            'is_visible' => $visible,
        ]);
    }

    public function test_rating_dihitung_saat_ulasan_dibuat(): void
    {
        $profile = TherapistProfile::factory()->create();

        $this->makeReview($profile, 4);
        $this->makeReview($profile, 5);

        $profile->refresh();

        $this->assertSame(2, $profile->total_reviews);
        $this->assertEquals(4.50, $profile->average_rating);
    }

    public function test_ulasan_tersembunyi_tidak_dihitung(): void
    {
        $profile = TherapistProfile::factory()->create();

        $this->makeReview($profile, 5);
        $hidden = $this->makeReview($profile, 1);

        $hidden->update(['is_visible' => false]);

        $profile->refresh();

        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(5.00, $profile->average_rating);
    }

    public function test_ulasan_yang_ditampilkan_kembali_dihitung_lagi(): void
    {
        $profile = TherapistProfile::factory()->create();

        $review = $this->makeReview($profile, 3, visible: false);
        $profile->refresh();
        $this->assertSame(0, $profile->total_reviews);

        $review->update(['is_visible' => true]);
        $profile->refresh();

        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(3.00, $profile->average_rating);
    }

    public function test_rating_dihitung_ulang_saat_ulasan_dihapus(): void
    {
        $profile = TherapistProfile::factory()->create();

        $this->makeReview($profile, 5);
        $toDelete = $this->makeReview($profile, 1);

        $toDelete->delete();
        $profile->refresh();

        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(5.00, $profile->average_rating);
    }

    public function test_semua_ulasan_tersembunyi_membuat_rating_nol(): void
    {
        $profile = TherapistProfile::factory()->create();

        $review = $this->makeReview($profile, 4);
        $review->update(['is_visible' => false]);

        $profile->refresh();

        $this->assertSame(0, $profile->total_reviews);
        $this->assertEquals(0.00, $profile->average_rating);
    }

    public function test_command_memperbaiki_rating_yang_salah(): void
    {
        $profile = TherapistProfile::factory()->create();
        $this->makeReview($profile, 4);

        $profile->update(['average_rating' => 1.00, 'total_reviews' => 99]);

        $this->artisan('ratings:recalculate')->assertSuccessful();

        $profile->refresh();

        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(4.00, $profile->average_rating);
    }
}
