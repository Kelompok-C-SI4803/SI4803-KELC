<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Tombol Bayar hanya tampil pada status yang tepat; endpoint menolak pembayaran ganda;
 * status ikut berubah setelah webhook Midtrans.
 */
class PaymentStatusTest extends TestCase
{
    use RefreshDatabase;

    private function pelanggan(): User
    {
        return User::factory()->create(['role' => 'customer', 'is_active' => true]);
    }

    /** Total Rp 150.000, DP 45.000, sisa 105.000. */
    private function pesananDp(User $pelanggan): Order
    {
        return Order::factory()->pending()->denganTarif(135000, 15000)->create(['customer_id' => $pelanggan->id]);
    }

    private function pesananSelesai(User $pelanggan): Order
    {
        return Order::factory()->completed()->denganTarif(135000, 15000)->dpPaid()->create(['customer_id' => $pelanggan->id]);
    }

    private function transaksi(Order $order, string $type, string $status, int $amount): Transaction
    {
        return Transaction::create([
            'transaction_number' => 'TS-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8)),
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'type' => $type,
            'amount' => $amount,
            'payment_method' => 'qris',
            'status' => $status,
            'settled_at' => $status === 'settled' ? now() : null,
        ]);
    }

    private function halamanDetail(User $pelanggan, Order $order)
    {
        return $this->actingAs($pelanggan)->get(route('orders.show', $order))->assertOk();
    }

    private function gunakanMidtrans(): void
    {
        config([
            'services.payment.driver' => 'midtrans',
            'services.midtrans.server_key' => 'SB-Mid-server-TEST',
            'services.midtrans.signature_key' => 'SB-Mid-signature-TEST',
            'services.midtrans.is_production' => false,
        ]);

        Http::preventStrayRequests();
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'tok-1',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/tok-1',
        ], 201)]);
    }

    private function notifikasi(Transaction $transaksi): array
    {
        $payload = [
            'order_id' => $transaksi->transaction_number,
            'status_code' => '200',
            'gross_amount' => number_format((float) $transaksi->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'mid-trx-001',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('services.midtrans.signature_key'),
        );

        return $payload;
    }

    // ---------------------------------------------------------------- Status DP

    public function test_dp_belum_dibayar_menampilkan_tombol_bayar_dp(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);

        $this->halamanDetail($pelanggan, $order)
            ->assertSee('Bayar DP Rp 45.000')
            ->assertSee(route('orders.down-payment.show', $order), false);

        $this->actingAs($pelanggan)->get(route('orders.mine'))->assertSee('Bayar DP Rp 45.000');
    }

    public function test_dp_sudah_dibayar_menampilkan_status_tanggal_nominal_tanpa_tombol_bayar(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $dp = $this->transaksi($order, 'down_payment', 'settled', 45000);

        foreach ([route('orders.show', $order), route('orders.mine')] as $url) {
            $this->actingAs($pelanggan)->get($url)
                ->assertOk()
                ->assertSee('DP: Sudah dibayar')
                ->assertSee('Rp 45.000')
                ->assertSee($dp->settled_at->timezone('Asia/Jakarta')->format('d/m/Y'))
                ->assertDontSee('Bayar DP Rp');
        }
    }

    public function test_dp_menunggu_konfirmasi_tidak_menampilkan_tombol_bayar_utama(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->transaksi($order, 'down_payment', 'pending', 45000);

        $this->halamanDetail($pelanggan, $order)
            ->assertSee('Menunggu konfirmasi pembayaran')
            ->assertSee('Perbarui status')
            ->assertDontSee('Bayar DP Rp');
    }

    public function test_dp_kedaluwarsa_tidak_menampilkan_tombol_bayar(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);

        $this->travel(Order::DP_PAYMENT_WINDOW_MINUTES + 1)->minutes();

        $this->halamanDetail($pelanggan, $order)
            ->assertSee('Batas waktu pembayaran DP sudah lewat')
            ->assertDontSee('Bayar DP Rp');
    }

    public function test_dp_yang_sudah_dikembalikan_ditampilkan_sebagai_dikembalikan(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->cancelledByTherapist()->denganTarif(135000, 15000)->create(['customer_id' => $pelanggan->id]);
        $this->transaksi($order, 'down_payment', 'refunded', 45000);

        $this->halamanDetail($pelanggan, $order)
            ->assertSee('DP dikembalikan')
            ->assertDontSee('Bayar DP Rp');
    }

    // ---------------------------------------------------------------- Status pelunasan

    public function test_pelunasan_tidak_ditawarkan_sebelum_sesi_selesai(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->confirmed()->denganTarif(135000, 15000)->dpPaid()->create(['customer_id' => $pelanggan->id]);

        $this->halamanDetail($pelanggan, $order)->assertDontSee('Bayar pelunasan');
        $this->actingAs($pelanggan)->get(route('orders.mine'))->assertDontSee('Bayar pelunasan');
    }

    public function test_pelunasan_belum_dibayar_menampilkan_tombol_setelah_sesi_selesai(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);

        $this->halamanDetail($pelanggan, $order)->assertSee('Bayar pelunasan Rp 105.000');
        $this->actingAs($pelanggan)->get(route('orders.mine'))->assertSee('Bayar pelunasan Rp 105.000');
    }

    public function test_pelunasan_menunggu_konfirmasi_tidak_menampilkan_tombol_bayar_utama(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $this->transaksi($order, 'final_payment', 'pending', 105000);

        $this->halamanDetail($pelanggan, $order)
            ->assertSee('Pelunasan: Menunggu konfirmasi pembayaran')
            ->assertDontSee('Bayar pelunasan Rp');
    }

    public function test_pelunasan_sudah_dibayar_menampilkan_status_tanggal_nominal_tanpa_tombol_bayar(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $lunas = $this->transaksi($order, 'final_payment', 'settled', 105000);

        foreach ([route('orders.show', $order), route('orders.mine')] as $url) {
            $this->actingAs($pelanggan)->get($url)
                ->assertOk()
                ->assertSee('Pelunasan: Sudah dibayar')
                ->assertSee('Rp 105.000')
                ->assertSee($lunas->settled_at->timezone('Asia/Jakarta')->format('d/m/Y'))
                ->assertDontSee('Bayar pelunasan Rp')
                ->assertDontSee('Pembayaran &amp; pelunasan', false);
        }
    }

    // ---------------------------------------------------------------- Endpoint menolak pembayaran ganda

    public function test_endpoint_dp_menolak_pembayaran_ganda_walau_pesanan_sudah_diterima_terapis(): void
    {
        $pelanggan = $this->pelanggan();
        $order = Order::factory()->confirmed()->denganTarif(135000, 15000)->dpPaid()->create(['customer_id' => $pelanggan->id]);

        $this->actingAs($pelanggan)
            ->post(route('orders.down-payment.store', $order), ['payment_method' => 'qris'])
            ->assertSessionHas('error', 'DP pesanan ini sudah dibayar.');

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', 'down_payment')->count());
    }

    public function test_endpoint_pelunasan_menolak_pembayaran_ganda(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $bayar = fn () => $this->actingAs($pelanggan)
            ->post(route('orders.settlement.store', $order), ['payment_method' => 'qris']);

        $bayar()->assertSessionHasNoErrors();
        $bayar()->assertSessionHas('error', 'Pesanan ini sudah dilunasi.');

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', 'final_payment')->count());
    }

    public function test_endpoint_menolak_pembayaran_ganda_di_mode_midtrans_tanpa_menghubungi_gateway(): void
    {
        $this->gunakanMidtrans();
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $this->transaksi($order, 'final_payment', 'settled', 105000);

        $this->actingAs($pelanggan)
            ->post(route('orders.settlement.store', $order))
            ->assertSessionHas('error');
        $this->actingAs($pelanggan)
            ->post(route('orders.down-payment.store', $order))
            ->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertSame(0, Transaction::where('order_id', $order->id)->where('status', 'pending')->count());
    }

    // ---------------------------------------------------------------- Status berubah setelah webhook

    public function test_status_dp_berubah_menjadi_sudah_dibayar_setelah_webhook(): void
    {
        $this->gunakanMidtrans();
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $pending = $this->transaksi($order, 'down_payment', 'pending', 45000);

        $this->halamanDetail($pelanggan, $order)->assertSee('Menunggu konfirmasi pembayaran');

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($pending))->assertOk();

        $this->halamanDetail($pelanggan, $order->fresh())
            ->assertSee('DP: Sudah dibayar')
            ->assertSee('Rp 45.000')
            ->assertDontSee('Menunggu konfirmasi pembayaran')
            ->assertDontSee('Bayar DP Rp');
    }

    public function test_status_pelunasan_berubah_menjadi_sudah_dibayar_setelah_webhook(): void
    {
        $this->gunakanMidtrans();
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $pending = $this->transaksi($order, 'final_payment', 'pending', 105000);

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($pending))->assertOk();

        $this->halamanDetail($pelanggan, $order->fresh())
            ->assertSee('Pelunasan: Sudah dibayar')
            ->assertSee('Rp 105.000')
            ->assertDontSee('Bayar pelunasan Rp');
    }
}
