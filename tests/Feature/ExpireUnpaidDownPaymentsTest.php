<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireUnpaidDownPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesanan_tanpa_dp_yang_melewati_batas_dibatalkan_dan_slot_dilepas(): void
    {
        $order = Order::factory()->pending()->create();

        $this->travel(Order::DP_PAYMENT_WINDOW_MINUTES + 1)->minutes();
        $this->artisan('orders:expire-unpaid-dp')->assertSuccessful();

        $order->refresh();
        $this->assertSame('cancelled_by_customer', $order->status);
        $this->assertSame('available', $order->timeSlot->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.cancelled', 'entity_id' => $order->id]);
    }

    public function test_pesanan_yang_masih_dalam_batas_waktu_tidak_dibatalkan(): void
    {
        $order = Order::factory()->pending()->create();

        $this->travel(Order::DP_PAYMENT_WINDOW_MINUTES - 10)->minutes();
        $this->artisan('orders:expire-unpaid-dp')->assertSuccessful();

        $this->assertSame('pending_approval', $order->fresh()->status);
    }

    public function test_pesanan_yang_dp_nya_sudah_dibayar_tidak_dibatalkan(): void
    {
        $order = Order::factory()->pending()->dpPaid()->create();

        $this->travel(Order::DP_PAYMENT_WINDOW_MINUTES + 1)->minutes();
        $this->artisan('orders:expire-unpaid-dp')->assertSuccessful();

        $this->assertSame('pending_approval', $order->fresh()->status);
    }
}
