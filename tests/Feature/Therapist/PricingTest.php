<?php

namespace Tests\Feature\Therapist;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use CreatesTherapist, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeService(string $name = 'Pijat Refleksi', int $base = 100000): Service
    {
        return Service::forceCreate([
            'name' => $name,
            'slug' => Str::slug($name),
            'base_price' => $base,
            'is_active' => true,
        ]);
    }

    public function test_therapist_can_see_services_and_minimum_price(): void
    {
        $profile = $this->createTherapist();
        $this->makeService();

        $this->actingAs($profile->user)
            ->get(route('therapist.pricing.edit'))
            ->assertOk()
            ->assertSee('Pijat Refleksi')
            ->assertSee('100.000');
    }

    public function test_therapist_can_save_price_above_minimum(): void
    {
        $profile = $this->createTherapist();
        $service = $this->makeService();

        $this->actingAs($profile->user)
            ->put(route('therapist.pricing.update'), [
                'services' => [$service->id => ['offered' => '1', 'price' => 150000, 'duration_minutes' => 90]],
            ])
            ->assertRedirect(route('therapist.pricing.edit'));

        $saved = $profile->services()->get()->first();
        $this->assertEquals(150000, $saved->pivot->price);
        $this->assertEquals(90, $saved->pivot->duration_minutes);
    }

    public function test_price_below_platform_minimum_is_rejected(): void
    {
        $profile = $this->createTherapist();
        $service = $this->makeService();

        $this->actingAs($profile->user)
            ->put(route('therapist.pricing.update'), [
                'services' => [$service->id => ['offered' => '1', 'price' => 50000, 'duration_minutes' => 60]],
            ])
            ->assertSessionHasErrors('services.'.$service->id.'.price');

        $this->assertCount(0, $profile->services()->get());
    }

    public function test_invalid_duration_is_rejected(): void
    {
        $profile = $this->createTherapist();
        $service = $this->makeService();

        $this->actingAs($profile->user)
            ->put(route('therapist.pricing.update'), [
                'services' => [$service->id => ['offered' => '1', 'price' => 120000, 'duration_minutes' => 45]],
            ])
            ->assertSessionHasErrors('services.'.$service->id.'.duration_minutes');
    }

    public function test_unchecked_service_is_not_validated_and_is_removed(): void
    {
        $profile = $this->createTherapist();
        $service = $this->makeService();
        $profile->services()->sync([$service->id => ['price' => 120000, 'duration_minutes' => 60, 'is_offered' => true]]);

        $this->actingAs($profile->user)
            ->put(route('therapist.pricing.update'), [
                'services' => [$service->id => ['price' => 1, 'duration_minutes' => 60]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertCount(0, $profile->services()->get());
    }
}
