<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            // ulasan selalu milik pesanan selesai; pelanggan dan terapisnya mengikuti pesanan itu
            'order_id' => Order::factory()->completed(),
            'customer_id' => fn (array $a) => Order::find($a['order_id'])->customer_id,
            'therapist_profile_id' => fn (array $a) => Order::find($a['order_id'])->therapist_profile_id,
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
            'is_moderated' => false,
            'is_visible' => true,
        ];
    }

    public function denganRating(int $rating): static
    {
        return $this->state(fn () => ['rating' => $rating]);
    }

    /** Ulasan yang sudah dimoderasi dan disembunyikan admin. */
    public function disembunyikan(): static
    {
        return $this->state(fn () => ['is_moderated' => true, 'is_visible' => false]);
    }
}
