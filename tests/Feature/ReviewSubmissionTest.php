<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_bisa_membuka_form_dan_memberi_ulasan(): void
    {
        $order = Order::factory()->completed()->create();

        $this->actingAs($order->customer)
            ->get(route('reviews.create', $order))
            ->assertOk()
            ->assertSee('Kirim ulasan');

        $this->actingAs($order->customer)
            ->post(route('reviews.store', $order), ['rating' => 5, 'comment' => 'Bagus'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('reviews.create', $order));

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'therapist_profile_id' => $order->therapist_profile_id,
            'rating' => 5,
            'comment' => 'Bagus',
            'is_visible' => true,
            'is_moderated' => false,
        ]);
    }

    public function test_pelanggan_lain_ditolak(): void
    {
        $order = Order::factory()->completed()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', $order), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_sesi_belum_selesai_ditolak(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->actingAs($order->customer)
            ->post(route('reviews.store', $order), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_ulasan_kedua_ditolak(): void
    {
        $order = Order::factory()->completed()->create();
        $url = route('reviews.store', $order);

        $this->actingAs($order->customer)->post($url, ['rating' => 4]);
        $this->actingAs($order->customer)->post($url, ['rating' => 1])->assertStatus(409);

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_rating_di_luar_batas_ditolak(): void
    {
        $order = Order::factory()->completed()->create();

        $this->actingAs($order->customer)
            ->post(route('reviews.store', $order), ['rating' => 6])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_ulasan_baru_memperbarui_rating_terapis(): void
    {
        $order = Order::factory()->completed()->create();

        TherapistProfile::whereKey($order->therapist_profile_id)
            ->update(['average_rating' => 1.00, 'total_reviews' => 99]);

        $this->actingAs($order->customer)
            ->post(route('reviews.store', $order), ['rating' => 5, 'comment' => 'Bagus'])
            ->assertSessionHasNoErrors();

        $profile = TherapistProfile::find($order->therapist_profile_id);

        $this->assertSame(1, $profile->total_reviews);
        $this->assertEquals(5.00, $profile->average_rating);
    }
}
