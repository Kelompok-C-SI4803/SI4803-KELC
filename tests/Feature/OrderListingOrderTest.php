<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PPLKELC-34: urutan daftar pesanan untuk pelanggan dan admin.
 */
class OrderListingOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Lima pesanan campuran. Urutan pembuatan sengaja acak supaya urutan tampil
     * benar-benar berasal dari aturan, bukan dari urutan id.
     */
    private function buatPesanan(?int $customerId = null): void
    {
        $milik = $customerId ? ['customer_id' => $customerId] : [];

        Order::factory()->completed()->create($milik + [
            'order_number' => 'ORD-T-SELESAI-LAMA',
            'booking_date' => now()->subDays(10)->toDateString(),
            'booking_time' => '09:00:00',
            'created_at' => now()->subDays(30),
        ]);

        Order::factory()->cancelled()->create($milik + [
            'order_number' => 'ORD-T-BATAL-BARU',
            'booking_date' => now()->subDays(2)->toDateString(),
            'booking_time' => '09:00:00',
            'created_at' => now()->subDays(20),
        ]);

        Order::factory()->confirmed()->create($milik + [
            'order_number' => 'ORD-T-AKTIF-JAUH',
            'booking_date' => now()->addDays(5)->toDateString(),
            'booking_time' => '10:00:00',
            'created_at' => now()->subDays(10),
        ]);

        Order::factory()->pending()->create($milik + [
            'order_number' => 'ORD-T-AKTIF-DEKAT',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '08:00:00',
            'created_at' => now()->subDays(5),
        ]);

        Order::factory()->completed()->create($milik + [
            'order_number' => 'ORD-T-SELESAI-JAUH',
            'booking_date' => now()->addDays(9)->toDateString(),
            'booking_time' => '09:00:00',
            'created_at' => now()->subDay(),
        ]);
    }

    public function test_pelanggan_melihat_pesanan_aktif_dulu_lalu_riwayat(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer']);
        $this->buatPesanan($pelanggan->id);

        $this->actingAs($pelanggan)
            ->get(route('orders.mine'))
            ->assertOk()
            ->assertSeeInOrder([
                'Pesanan aktif (2)',
                'ORD-T-AKTIF-DEKAT',
                'ORD-T-AKTIF-JAUH',
                'Riwayat pesanan (3)',
                'ORD-T-SELESAI-JAUH',
                'ORD-T-BATAL-BARU',
                'ORD-T-SELESAI-LAMA',
            ]);
    }

    public function test_admin_default_aktif_dulu_dengan_jadwal_terdekat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->buatPesanan();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'ORD-T-AKTIF-DEKAT',
                'ORD-T-AKTIF-JAUH',
                'ORD-T-SELESAI-JAUH',
                'ORD-T-BATAL-BARU',
                'ORD-T-SELESAI-LAMA',
            ]);
    }

    public function test_admin_urut_jadwal_terbaru_dulu(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->buatPesanan();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['urut' => 'jadwal']))
            ->assertOk()
            ->assertSeeInOrder([
                'ORD-T-SELESAI-JAUH',
                'ORD-T-AKTIF-JAUH',
                'ORD-T-AKTIF-DEKAT',
                'ORD-T-BATAL-BARU',
                'ORD-T-SELESAI-LAMA',
            ]);
    }

    public function test_admin_urut_tanggal_dibuat_terbaru_dulu(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->buatPesanan();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['urut' => 'dibuat']))
            ->assertOk()
            ->assertSeeInOrder([
                'ORD-T-SELESAI-JAUH',
                'ORD-T-AKTIF-DEKAT',
                'ORD-T-AKTIF-JAUH',
                'ORD-T-BATAL-BARU',
                'ORD-T-SELESAI-LAMA',
            ]);
    }

    public function test_admin_urut_status_sesuai_alur(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->buatPesanan();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['urut' => 'status']))
            ->assertOk()
            ->assertSeeInOrder([
                'ORD-T-AKTIF-DEKAT',
                'ORD-T-AKTIF-JAUH',
                'ORD-T-SELESAI-JAUH',
                'ORD-T-SELESAI-LAMA',
                'ORD-T-BATAL-BARU',
            ]);
    }

    public function test_admin_pilihan_urutan_tampil_dan_yang_dipilih_ditandai(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['urut' => 'dibuat']))
            ->assertOk()
            ->assertSee('Urutkan pesanan')
            ->assertSee('Aktif dulu (jadwal terdekat)')
            ->assertSee('urutan: Tanggal dibuat (terbaru)', false);
    }

    public function test_urutan_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['urut' => 'ngawur']))
            ->assertSessionHasErrors('urut');
    }
}
