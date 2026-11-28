<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class OrderApprovalTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    public function test_terapis_hanya_melihat_pesanan_masuk_miliknya(): void
    {
        $profile = $this->createTherapist();
        $milik = Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);
        $lain = Order::factory()->pending()->create();

        $this->actingAs($profile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee($milik->order_number)
            ->assertDontSee($lain->order_number);
    }

    public function test_terapis_menerima_pesanan_dan_tercatat_di_audit_log(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.accept', $order))
            ->assertRedirect();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $profile->user_id,
            'action' => 'order.confirmed',
            'entity_id' => $order->id,
        ]);
    }

    public function test_terapis_menolak_dengan_alasan_dan_slot_kembali_tersedia(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => 'Jadwal saya bentrok mendadak.'])
            ->assertRedirect();

        $fresh = $order->fresh();

        $this->assertSame('cancelled_by_therapist', $fresh->status);
        $this->assertSame('Jadwal saya bentrok mendadak.', $fresh->cancellation_reason);
        $this->assertSame('available', $fresh->timeSlot->status);
    }

    public function test_penolakan_tanpa_alasan_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending_approval', $order->fresh()->status);
    }

    public function test_terapis_lain_tidak_boleh_memproses_pesanan(): void
    {
        $order = Order::factory()->pending()->create();
        $lain = $this->createTherapist();

        $this->actingAs($lain->user)
            ->patch(route('therapist.orders.accept', $order))
            ->assertForbidden();
    }

    public function test_pesanan_yang_sudah_diproses_tidak_dapat_diterima_lagi(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.accept', $order))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_pelanggan_tidak_boleh_membuka_halaman_pesanan_masuk(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs($order->customer)
            ->get(route('therapist.orders.index'))
            ->assertForbidden();
    }

    public function test_terapis_belum_approved_diarahkan_ke_status_pendaftaran(): void
    {
        $profile = $this->createTherapist('pending');

        $this->actingAs($profile->user)
            ->get(route('therapist.orders.index'))
            ->assertRedirect(route('therapist.verification-status'));
    }

    public function test_pesanan_confirmed_tidak_dapat_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => 'Tombol dari tab lama.'])
            ->assertSessionHas('error', 'Pesanan ini sudah diproses.')
            ->assertSessionMissing('success');

        $fresh = $order->fresh();

        $this->assertSame('confirmed', $fresh->status);
        $this->assertNull($fresh->cancellation_reason);
        $this->assertSame('booked', $fresh->timeSlot->status);
    }

    public function test_pesanan_yang_sudah_dibatalkan_tidak_dapat_ditolak_lagi(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->cancelled('therapist')->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => 'Coba tolak lagi.'])
            ->assertSessionHas('error', 'Pesanan ini sudah diproses.');

        $this->assertSame('cancelled_by_therapist', $order->fresh()->status);
    }
}
