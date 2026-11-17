<?php

namespace Database\Factories;

use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TherapistProfileFactory extends Factory
{
    protected $model = TherapistProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->therapist(),
            'bio' => fake()->sentence(12),
            'years_of_experience' => fake()->numberBetween(1, 10),
            'status' => 'approved',
            'verified_at' => now(),
            'average_rating' => fake()->randomFloat(2, 4, 5),
            'total_reviews' => fake()->numberBetween(0, 50),
            'is_available' => true,
        ];
    }
}
