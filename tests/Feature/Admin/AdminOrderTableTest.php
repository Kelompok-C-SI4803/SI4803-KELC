<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTableTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_dasbor_menampilkan_tabel_pesanan(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($order->customer->name)
            ->assertSee('Menunggu persetujuan');
    }

    public function test_filter_status_hanya_menampilkan_status_itu(): void
    {
        $pending = Order::factory()->pending()->create();
        $selesai = Order::factory()->completed()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard', ['status' => 'completed']))
            ->assertOk()
            ->assertSee($selesai->order_number)
            ->assertDontSee($pending->order_number);
    }

    public function test_status_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard', ['status' => 'ngawur']))
            ->assertSessionHasErrors('status');
    }

    public function test_tabel_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pesanan');
    }

    public function test_pelanggan_tidak_boleh_membuka_dasbor(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
