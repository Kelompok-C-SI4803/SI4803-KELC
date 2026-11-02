<?php

namespace Tests\Feature\Therapist;

use App\Models\ServiceArea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class ServiceAreaTest extends TestCase
{
    use CreatesTherapist, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeArea(string $district, bool $active = true): ServiceArea
    {
        return ServiceArea::forceCreate([
            'city' => 'Bandung',
            'district' => $district,
            'is_active' => $active,
        ]);
    }

    public function test_therapist_can_see_active_areas(): void
    {
        $profile = $this->createTherapist();
        $this->makeArea('Coblong');
        $this->makeArea('Wilayah Nonaktif', false);

        $this->actingAs($profile->user)
            ->get(route('therapist.areas.edit'))
            ->assertOk()
            ->assertSee('Coblong')
            ->assertDontSee('Wilayah Nonaktif');
    }

    public function test_customer_cannot_access_area_settings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('therapist.areas.edit'))
            ->assertForbidden();
    }

    public function test_therapist_can_save_areas_with_transport_fee(): void
    {
        $profile = $this->createTherapist();
        $area = $this->makeArea('Coblong');

        $this->actingAs($profile->user)
            ->put(route('therapist.areas.update'), [
                'areas' => [$area->id => ['enabled' => '1', 'transport_fee' => 15000]],
            ])
            ->assertRedirect(route('therapist.areas.edit'));

        $saved = $profile->serviceAreas()->get();
        $this->assertCount(1, $saved);
        $this->assertEquals(15000, $saved->first()->pivot->transport_fee);
    }

    public function test_unchecked_area_is_removed(): void
    {
        $profile = $this->createTherapist();
        $a = $this->makeArea('Coblong');
        $b = $this->makeArea('Cicendo');
        $profile->serviceAreas()->sync([$a->id => ['transport_fee' => 0], $b->id => ['transport_fee' => 0]]);

        $this->actingAs($profile->user)
            ->put(route('therapist.areas.update'), [
                'areas' => [
                    $a->id => ['enabled' => '1', 'transport_fee' => 0],
                    $b->id => ['transport_fee' => 0],
                ],
            ])
            ->assertRedirect();

        $this->assertEquals([$a->id], $profile->serviceAreas()->pluck('service_areas.id')->all());
    }

    public function test_negative_transport_fee_is_rejected(): void
    {
        $profile = $this->createTherapist();
        $area = $this->makeArea('Coblong');

        $this->actingAs($profile->user)
            ->put(route('therapist.areas.update'), [
                'areas' => [$area->id => ['enabled' => '1', 'transport_fee' => -1000]],
            ])
            ->assertSessionHasErrors('areas.'.$area->id.'.transport_fee');

        $this->assertCount(0, $profile->serviceAreas()->get());
    }

    public function test_inactive_area_is_ignored(): void
    {
        $profile = $this->createTherapist();
        $inactive = $this->makeArea('Wilayah Nonaktif', false);

        $this->actingAs($profile->user)
            ->put(route('therapist.areas.update'), [
                'areas' => [$inactive->id => ['enabled' => '1', 'transport_fee' => 5000]],
            ])
            ->assertRedirect();

        $this->assertCount(0, $profile->serviceAreas()->get());
    }
}
