<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PPLKELC-60 — label & warna status sama di pelanggan, terapis, dan admin. */
class OrderStatusConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_menunggu_persetujuan_sama_di_tiga_peran(): void
    {
        $order = Order::factory()->pending()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($order->customer)->get(route('orders.mine'))
            ->assertOk()->assertSee('Menunggu persetujuan')->assertSee('badge-warning', false);

        $this->actingAs($order->therapistProfile->user)->get(route('therapist.orders.index'))
            ->assertOk()->assertSee('Menunggu persetujuan')->assertSee('badge-warning', false);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Menunggu persetujuan')->assertSee('badge-warning', false);
    }

    public function test_pesanan_dibatalkan_terapis_berbadge_merah_di_semua_peran(): void
    {
        $order = Order::factory()->cancelled('therapist')->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($order->customer)->get(route('orders.mine'))
            ->assertSee('Dibatalkan terapis')->assertSee('badge-danger', false);

        $this->actingAs($order->therapistProfile->user)
            ->get(route('therapist.orders.index', ['filter' => 'ditolak']))
            ->assertSee('Dibatalkan terapis')->assertSee('badge-danger', false);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertSee('Dibatalkan terapis')->assertSee('badge-danger', false);
    }

    public function test_kartu_pelanggan_menampilkan_info_kunci(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs($order->customer)->get(route('orders.mine'))
            ->assertSee($order->service->name)
            ->assertSee($order->service_address)
            ->assertSee('Rp '.number_format($order->total_amount, 0, ',', '.'));
    }
}
