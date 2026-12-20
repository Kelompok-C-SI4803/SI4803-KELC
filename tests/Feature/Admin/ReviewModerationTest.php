<?php

namespace Tests\Feature\Admin;

use App\Models\Review;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_melihat_daftar_ulasan(): void
    {
        $review = Review::factory()->create(['comment' => 'Pijatan sangat nyaman']);

        $this->actingAs($this->admin())
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Pijatan sangat nyaman')
            ->assertSee($review->order->order_number);
    }

    public function test_filter_disembunyikan(): void
    {
        Review::factory()->create(['comment' => 'Ulasan tampil biasa']);
        Review::factory()->disembunyikan()->create(['comment' => 'Ulasan yang disembunyikan']);

        $this->actingAs($this->admin())
            ->get(route('admin.reviews.index', ['tampil' => 'hidden']))
            ->assertSee('Ulasan yang disembunyikan')
            ->assertDontSee('Ulasan tampil biasa');
    }

    public function test_admin_menyembunyikan_ulasan_dengan_alasan_dan_tercatat(): void
    {
        $admin = $this->admin();
        $review = Review::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.reviews.hide', $review), ['reason' => 'Mengandung kata kasar'])
            ->assertRedirect();

        $fresh = $review->fresh();
        $this->assertFalse($fresh->is_visible);
        $this->assertTrue($fresh->is_moderated);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'review.hidden',
            'entity_id' => $review->id,
        ]);
    }

    public function test_admin_menampilkan_kembali_ulasan(): void
    {
        $review = Review::factory()->disembunyikan()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.reviews.show', $review), ['reason' => 'Ternyata sesuai aturan'])
            ->assertRedirect();

        $this->assertTrue($review->fresh()->is_visible);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.shown', 'entity_id' => $review->id]);
    }

    public function test_alasan_wajib(): void
    {
        $review = Review::factory()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.reviews.hide', $review), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertTrue($review->fresh()->is_visible);
    }

    public function test_menyembunyikan_ulasan_yang_sudah_disembunyikan_ditolak(): void
    {
        $review = Review::factory()->disembunyikan()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.reviews.hide', $review), ['reason' => 'Sembunyikan lagi'])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('audit_logs', ['action' => 'review.hidden']);
    }

    public function test_pelanggan_tidak_boleh_memoderasi(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $review = Review::factory()->create();

        $this->actingAs($customer)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($customer)
            ->patch(route('admin.reviews.hide', $review), ['reason' => 'Percobaan tidak sah'])
            ->assertForbidden();

        $this->assertTrue($review->fresh()->is_visible);
    }

    public function test_moderasi_memperbarui_rating_terapis(): void
    {
        $admin = $this->admin();
        $review = Review::factory()->create(['rating' => 5]);
        $profileId = $review->therapist_profile_id;

        $profile = TherapistProfile::find($profileId);
        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(5.00, $profile->average_rating);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.hide', $review), ['reason' => 'Mengandung kata kasar'])
            ->assertRedirect();

        $profile = TherapistProfile::find($profileId);
        $this->assertSame(0, $profile->total_reviews);
        $this->assertEquals(0.00, $profile->average_rating);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.show', $review), ['reason' => 'Ternyata sesuai aturan'])
            ->assertRedirect();

        $profile = TherapistProfile::find($profileId);
        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(5.00, $profile->average_rating);
    }
}
