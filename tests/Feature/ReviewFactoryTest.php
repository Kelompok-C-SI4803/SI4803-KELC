<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_membuat_ulasan_untuk_pesanan_selesai(): void
    {
        $review = Review::factory()->create();

        $this->assertSame('completed', $review->order->status);
        $this->assertSame($review->order->customer_id, $review->customer_id);
        $this->assertSame($review->order->therapist_profile_id, $review->therapist_profile_id);
        $this->assertGreaterThanOrEqual(1, $review->rating);
        $this->assertLessThanOrEqual(5, $review->rating);
        $this->assertTrue($review->is_visible);
        $this->assertFalse($review->is_moderated);
    }

    public function test_state_dengan_rating(): void
    {
        $this->assertSame(3, Review::factory()->denganRating(3)->create()->rating);
    }

    public function test_state_disembunyikan(): void
    {
        $review = Review::factory()->disembunyikan()->create();

        $this->assertFalse($review->is_visible);
        $this->assertTrue($review->is_moderated);
    }

    public function test_satu_pesanan_hanya_boleh_punya_satu_ulasan(): void
    {
        $review = Review::factory()->create();

        $this->expectException(QueryException::class);

        Review::factory()->create(['order_id' => $review->order_id]);
    }
}
