<?php

namespace Tests\Feature\Customer;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI 19 AC2, AC3 — Halaman "Pesanan Saya".
 */
class MyOrdersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_melihat_pesanannya_dengan_status_saat_ini(): void
    {
        $order = Order::factory()->arrived()->create();
        $lain = Order::factory()->create();

        $this->actingAs($order->customer)
            ->get(route('orders.mine'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee($lain->order_number)
            ->assertSee('Terapis tiba')
            ->assertSee('aria-current="step"', false);
    }

    public function test_pesanan_batal_menampilkan_status_akhir(): void
    {
        $order = Order::factory()->cancelled('therapist')->create();

        $this->actingAs($order->customer)
            ->get(route('orders.mine'))
            ->assertSee('Dibatalkan oleh terapis');
    }

    public function test_menu_pesanan_saya_ada_di_navigasi_pelanggan(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('orders.mine'))
            ->assertSee('Pesanan Saya')
            ->assertSee(route('orders.mine'));
    }

    public function test_terapis_tidak_boleh_membuka_pesanan_saya(): void
    {
        $therapist = User::factory()->create(['role' => 'therapist']);

        $this->actingAs($therapist)->get(route('orders.mine'))->assertForbidden();
    }
}
