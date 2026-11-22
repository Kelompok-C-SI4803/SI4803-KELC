<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSettlementTest extends TestCase
{
    use RefreshDatabase;

    private function pelanggan(): User
    {
        return User::factory()->create(['role' => 'customer', 'is_active' => true]);
    }

    /** Total Rp 150.000 (tarif 135.000 + transport 15.000), DP 45.000, sisa 105.000. */
    private function pesananSelesai(User $pelanggan, array $override = []): Order
    {
        return Order::factory()->completed()->denganTarif(135000, 15000)->create(array_merge([
            'customer_id' => $pelanggan->id,
        ], $override));
    }

    private function bayar(User $user, Order $order, string $metode = 'qris')
    {
        return $this->actingAs($user)->post(route('orders.settlement.store', $order), [
            'payment_method' => $metode,
        ]);
    }

    private function komisi(string $persen): void
    {
        PlatformSetting::updateOrCreate(['key' => 'platform_commission_percent'], ['value' => $persen]);
    }

    private function saldo(Order $order): float
    {
        return (float) TherapistProfile::find($order->therapist_profile_id)->balance;
    }

    public function test_komisi_12_5_persen_dari_150000_dan_saldo_terapis_bertambah(): void
    {
        $this->komisi('12.5');
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->bayar($pelanggan, $order)
            ->assertRedirect(route('orders.settlement.show', $order))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('18750.00', $order->platform_commission);
        $this->assertSame('131250.00', $order->therapist_earning);
        $this->assertEquals(131250, $this->saldo($order));
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'type' => 'final_payment',
            'status' => 'settled',
            'amount' => 105000,
            'payment_method' => 'qris',
        ]);
    }

    public function test_tombol_bayar_ditekan_dua_kali_saldo_hanya_bertambah_sekali(): void
    {
        $this->komisi('12.5');
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->bayar($pelanggan, $order)->assertSessionHas('status');
        $this->bayar($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', 'final_payment')->count());
        $this->assertEquals(131250, $this->saldo($order));
    }

    public function test_komisi_memakai_persentase_saat_pesanan_dibuat(): void
    {
        $this->komisi('20');
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan, ['commission_percent' => 10]);

        $this->bayar($pelanggan, $order);

        $this->assertSame('15000.00', $order->refresh()->platform_commission);
        $this->assertSame('135000.00', $order->therapist_earning);
    }

    public function test_pesanan_belum_selesai_tidak_bisa_dilunasi(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->inProgress()->create(['customer_id' => $pelanggan->id]);

        $this->bayar($pelanggan, $order)->assertSessionHas('error');

        $this->assertDatabaseMissing('transactions', ['order_id' => $order->id, 'type' => 'final_payment']);
        $this->assertEquals(0, $this->saldo($order));
    }

    public function test_pelanggan_lain_tidak_boleh_membayar(): void
    {
        $order = $this->pesananSelesai($this->pelanggan());

        $this->bayar($this->pelanggan(), $order)->assertForbidden();
        $this->assertDatabaseMissing('transactions', ['order_id' => $order->id, 'type' => 'final_payment']);
    }

    public function test_admin_tidak_boleh_membayar(): void
    {
        $order = $this->pesananSelesai($this->pelanggan());
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->bayar($admin, $order)->assertForbidden();
    }

    public function test_metode_pembayaran_tidak_valid_ditolak(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->bayar($pelanggan, $order, 'tunai')->assertSessionHasErrors('payment_method');
        $this->assertDatabaseMissing('transactions', ['order_id' => $order->id, 'type' => 'final_payment']);
    }

    public function test_halaman_pelunasan_menampilkan_sisa_pembayaran(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->actingAs($pelanggan)->get(route('orders.settlement.show', $order))
            ->assertOk()
            ->assertSee('Sisa pembayaran')
            ->assertSee('105.000');
    }

    public function test_pelunasan_tercatat_di_audit_log(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->bayar($pelanggan, $order);

        $this->assertDatabaseHas('audit_logs', ['action' => 'order.settled', 'entity_id' => $order->id]);
    }

    public function test_dasbor_admin_menampilkan_pendapatan_platform(): void
    {
        $this->komisi('12.5');
        $pelanggan = $this->pelanggan();
        $this->bayar($pelanggan, $this->pesananSelesai($pelanggan));
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pendapatan Platform')
            ->assertSee('18.750');
    }
}
