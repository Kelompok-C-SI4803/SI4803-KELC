<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TherapistReviewTest extends TestCase
{
    use RefreshDatabase;

    private function profile(): TherapistProfile
    {
        return TherapistProfile::factory()->create([
            'user_id' => User::factory()->therapist(),
            'status' => 'approved',
        ]);
    }

    private function review(TherapistProfile $profile, string $comment, int $rating, bool $visible = true): void
    {
        $order = Order::factory()->completed()->create([
            'therapist_profile_id' => $profile->id,
            'time_slot_id' => null,
        ]);

        Review::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'therapist_profile_id' => $profile->id,
            'rating' => $rating,
            'comment' => $comment,
            'is_visible' => $visible,
            'is_moderated' => ! $visible,
        ]);
    }

    public function test_terapis_hanya_melihat_ulasan_miliknya_yang_tampil(): void
    {
        $profile = $this->profile();
        $this->review($profile, 'KOMENTAR-MILIK-SENDIRI', 4);
        $this->review($profile, 'KOMENTAR-DISEMBUNYIKAN', 1, false);
        $this->review($this->profile(), 'KOMENTAR-TERAPIS-LAIN', 2);

        $this->actingAs($profile->user)
            ->get(route('therapist.reviews.index'))
            ->assertOk()
            ->assertSee('KOMENTAR-MILIK-SENDIRI')
            ->assertDontSee('KOMENTAR-DISEMBUNYIKAN')
            ->assertDontSee('KOMENTAR-TERAPIS-LAIN')
            ->assertViewHas('total', 1)
            ->assertViewHas('average', fn ($average) => (float) $average === 4.0);
    }

    public function test_belum_ada_ulasan(): void
    {
        $this->actingAs($this->profile()->user)
            ->get(route('therapist.reviews.index'))
            ->assertOk()
            ->assertSee('Belum ada ulasan.');
    }

    public function test_pelanggan_tidak_bisa_membuka_halaman(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('therapist.reviews.index'))
            ->assertForbidden();
    }
}
