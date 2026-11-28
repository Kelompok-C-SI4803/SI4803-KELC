<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $nama = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($nama),
            'slug' => Str::slug($nama),
            'description' => fake()->sentence(),
            'default_duration_minutes' => 60,
            'base_price' => fake()->randomElement([90000, 100000, 120000, 150000]),
            'icon' => 'activity',
            'is_active' => true,
        ];
    }
}
