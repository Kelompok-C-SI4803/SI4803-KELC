<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderDownPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function pelanggan(): User
    {
        return User::factory()->create(['role' => 'customer', 'is_active' => true]);
    }

    /** Total Rp 150.000 (tarif 135.000 + transport 15.000), DP 45.000, sisa 105.000. */
    private function pesanan(User $pelanggan, array $override = []): Order
    {
        return Order::factory()->pending()->denganTarif(135000, 15000)->create(array_merge([
            'customer_id' => $pelanggan->id,
        ], $override));
    }

    private function bayarDp(User $user, Order $order, string $metode = 'qris')
    {
        return $this->actingAs($user)->post(route('orders.down-payment.store', $order), [
            'payment_method' => $metode,
        ]);
    }

    public function test_ringkasan_menampilkan_dp_dan_sisa_pembayaran(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesanan($pelanggan);

        $this->actingAs($pelanggan)
            ->get(route('orders.down-payment.show', $order))
            ->assertOk()
            ->assertSee('Rp 45.000')
            ->assertSee('Rp 105.000');
    }

    public function test_bayar_dp_membuat_transaksi_settled_dan_status_pesanan_tetap_pending(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesanan($pelanggan);

        $this->bayarDp($pelanggan, $order, 'e_wallet')
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'type' => 'down_payment',
            'status' => 'settled',
            'amount' => 45000,
            'payment_method' => 'e_wallet',
        ]);
        $this->assertSame('pending_approval', $order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.down_payment_paid', 'entity_id' => $order->id]);
    }

    public function test_dp_ditambah_sisa_sama_dengan_total_dan_dibulatkan_ke_rupiah(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->pending()->denganTarif(100001, 0)->create([
            'customer_id' => $pelanggan->id,
            'down_payment_amount' => 30000.30,
            'remaining_amount' => 70000.70,
        ]);

        $this->bayarDp($pelanggan, $order)->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('30000.00', $order->down_payment_amount);
        $this->assertSame('70001.00', $order->remaining_amount);
        $this->assertEquals($order->total_amount, $order->down_payment_amount + $order->remaining_amount);
    }

    public function test_tombol_bayar_ditekan_dua_kali_hanya_membuat_satu_transaksi(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesanan($pelanggan);

        $this->bayarDp($pelanggan, $order)->assertSessionHas('success');
        $this->bayarDp($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', 'down_payment')->count());
    }

    public function test_pelanggan_lain_tidak_bisa_membayar_dp_pesanan_orang(): void
    {
        $order = $this->pesanan($this->pelanggan());

        $this->bayarDp($this->pelanggan(), $order)->assertForbidden();

        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }

    public function test_dp_tidak_bisa_dibayar_untuk_pesanan_yang_bukan_menunggu_persetujuan(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->confirmed()->create(['customer_id' => $pelanggan->id]);

        $this->bayarDp($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }

    public function test_metode_pembayaran_tidak_valid_ditolak(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesanan($pelanggan);

        $this->bayarDp($pelanggan, $order, 'kartu_kredit')->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }

    public function test_catatan_keluhan_pesanan_tersimpan_terenkripsi(): void
    {
        $order = Order::factory()->create(['notes' => 'Nyeri punggung bawah sejak seminggu']);

        $mentah = DB::table('orders')->where('id', $order->id)->value('notes');

        $this->assertStringNotContainsString('Nyeri punggung', $mentah);
        $this->assertSame('Nyeri punggung bawah sejak seminggu', $order->fresh()->notes);
    }

    public function test_dp_tidak_bisa_dibayar_setelah_batas_waktu(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesanan($pelanggan);

        $this->travel(Order::DP_PAYMENT_WINDOW_MINUTES + 1)->minutes();

        $this->bayarDp($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }
}
