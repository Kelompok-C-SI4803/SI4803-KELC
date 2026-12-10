<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class OrderEmergencyCancelTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function batal(Order $order, $user, string $alasan = 'Terapis sakit mendadak.')
    {
        return $this->actingAs($user)
            ->patch(route('therapist.orders.emergency-cancel', $order), ['reason' => $alasan]);
    }

    public function test_batal_darurat_mengembalikan_dp_penuh_dan_melepas_slot(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->denganTarif(135000, 15000)->dpPaid()
            ->create(['therapist_profile_id' => $profile->id]);

        $this->batal($order, $profile->user)->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('cancelled_by_therapist', $order->status);
        $this->assertSame('Terapis sakit mendadak.', $order->cancellation_reason);
        $this->assertSame('available', $order->timeSlot->status);

        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => 'refund', 'status' => 'settled', 'amount' => 45000,
        ]);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => 'down_payment', 'status' => 'refunded',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.cancelled', 'entity_id' => $order->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.refunded', 'entity_id' => $order->id]);
    }

    public function test_alasan_wajib_diisi(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batal($order, $profile->user, '')->assertSessionHasErrors('reason');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseMissing('transactions', ['order_id' => $order->id, 'type' => 'refund']);
    }

    public function test_pesanan_yang_belum_terkonfirmasi_tidak_bisa_dibatalkan_darurat(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batal($order, $profile->user)->assertSessionHas('error');

        $this->assertSame('pending_approval', $order->fresh()->status);
    }

    public function test_terapis_lain_tidak_boleh_membatalkan(): void
    {
        $profile = $this->createTherapist();
        $lain = $this->createTherapist();
        $order = Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->batal($order, $lain->user)->assertForbidden();

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_menolak_pesanan_yang_dp_nya_sudah_dibayar_juga_mengembalikan_dp(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->pending()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.reject', $order), ['reason' => 'Jadwal saya bentrok.'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'type' => 'refund', 'status' => 'settled']);
    }

    public function test_halaman_pesanan_masuk_menampilkan_form_batal_darurat(): void
    {
        $profile = $this->createTherapist();
        Order::factory()->confirmed()->dpPaid()->create(['therapist_profile_id' => $profile->id]);

        $this->actingAs($profile->user)
            ->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertSee('Pesanan terkonfirmasi')
            ->assertSee('Batalkan (darurat)');
    }
}
