<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 19 AC1 — Terapis menandai "sudah tiba".
 */
class OrderArrivalTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function todayOrder(int $profileId, string $state = 'confirmed'): Order
    {
        return Order::factory()->{$state}()->create([
            'therapist_profile_id' => $profileId,
            'booking_date' => now(Order::TIMEZONE)->toDateString(),
        ]);
    }

    public function test_terapis_menandai_tiba_pada_hari_h_dan_tercatat_di_audit_log(): void
    {
        $profile = $this->createTherapist();
        $order = $this->todayOrder($profile->id);

        $this->actingAs($profile->user)
            ->get(route('therapist.orders.index'))
            ->assertSee('Saya sudah tiba');

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertSessionHas('success');

        $this->assertSame('therapist_arrived', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.arrived', 'entity_id' => $order->id]);
    }

    /** PPLKELC-55 — link perjalanan opsional: tiba tetap bisa tanpa link. */
    public function test_terapis_bisa_menandai_tiba_tanpa_link_perjalanan(): void
    {
        $profile = $this->createTherapist();
        $order = $this->todayOrder($profile->id);

        $this->assertNull($order->driver_tracking_url);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertSessionHas('success');

        $order = $order->fresh();
        $this->assertSame('therapist_arrived', $order->status);
        $this->assertNull($order->driver_tracking_url);
    }

    /** PPLKELC-55 — kalau link diisi, tiba tetap bisa dan link tidak hilang. */
    public function test_terapis_bisa_menandai_tiba_dengan_link_perjalanan_dan_link_tetap_tersimpan(): void
    {
        $profile = $this->createTherapist();
        $order = $this->todayOrder($profile->id);
        $link = 'https://maps.google.com/?q=-6.9175,107.6191';

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.tracking', $order), ['driver_tracking_url' => $link])
            ->assertSessionHas('success');

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertSessionHas('success');

        $order = $order->fresh();
        $this->assertSame('therapist_arrived', $order->status);
        $this->assertSame($link, $order->driver_tracking_url);
    }

    public function test_tidak_bisa_tiba_sebelum_hari_h(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now(Order::TIMEZONE)->addDays(2)->toDateString(),
        ]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_pesanan_pending_tidak_bisa_ditandai_tiba(): void
    {
        $profile = $this->createTherapist();
        $order = $this->todayOrder($profile->id, 'pending');

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending_approval', $order->fresh()->status);
    }

    public function test_terapis_lain_tidak_boleh_menandai_tiba(): void
    {
        $order = $this->todayOrder($this->createTherapist()->id);
        $lain = $this->createTherapist();

        $this->actingAs($lain->user)
            ->patch(route('therapist.orders.arrive', $order))
            ->assertForbidden();

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_pesanan_tanpa_dp_tidak_dapat_diterima(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.accept', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending_approval', $order->fresh()->status);
    }
}
