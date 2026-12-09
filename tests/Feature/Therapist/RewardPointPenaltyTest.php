<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class RewardPointPenaltyTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function batalDarurat(Order $order, $user)
    {
        return $this->actingAs($user)
            ->patch(route('therapist.orders.emergency-cancel', $order), ['reason' => 'Terapis sakit mendadak.']);
    }

    public function test_batal_darurat_memotong_poin_default_10(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batalDarurat($order, $profile->user)->assertSessionHas('success');

        $this->assertSame(90, $profile->fresh()->reward_points);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'therapist.reward_points_deducted',
            'entity_id' => $profile->id,
        ]);
    }

    public function test_menolak_pesanan_pending_tidak_memotong_poin(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->pending()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => 'Jadwal saya bentrok.'])
            ->assertSessionHas('success');

        $this->assertSame(100, $profile->fresh()->reward_points);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'therapist.reward_points_deducted']);
    }

    public function test_besar_potongan_dibaca_dari_platform_setting(): void
    {
        PlatformSetting::set('therapist_cancel_penalty_points', 25);

        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batalDarurat($order, $profile->user);

        $this->assertSame(75, $profile->fresh()->reward_points);
    }

    public function test_poin_tidak_boleh_minus(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 5]);
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batalDarurat($order, $profile->user);

        $this->assertSame(0, $profile->fresh()->reward_points);
    }

    public function test_potongan_nol_tidak_mengubah_poin(): void
    {
        PlatformSetting::set('therapist_cancel_penalty_points', 0);

        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batalDarurat($order, $profile->user);

        $this->assertSame(100, $profile->fresh()->reward_points);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'therapist.reward_points_deducted']);
    }

    public function test_pembatalan_oleh_pelanggan_tidak_memotong_poin_terapis(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->confirmed()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now()->addDays(10)->toDateString(),
        ]);

        $order->cancelByCustomer('Berubah rencana');

        $this->assertSame(100, $profile->fresh()->reward_points);
    }

    public function test_pembatalan_gagal_tidak_memotong_poin(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 100]);
        $order = Order::factory()->pending()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batalDarurat($order, $profile->user)->assertSessionHas('error');

        $this->assertSame(100, $profile->fresh()->reward_points);
    }

    public function test_sisa_poin_tampil_di_halaman_pendapatan(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['reward_points' => 85]);

        $this->actingAs($profile->user)
            ->get(route('therapist.earnings.index'))
            ->assertOk()
            ->assertSee('Poin reward')
            ->assertSee('85');
    }
}
