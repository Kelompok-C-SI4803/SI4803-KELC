<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v4/redirection/tok-123';

    private int $snapStatus = 201;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment.driver' => 'midtrans',
            'services.midtrans.server_key' => 'SB-Mid-server-TEST',
            'services.midtrans.signature_key' => 'SB-Mid-signature-TEST',
            'services.midtrans.client_key' => 'SB-Mid-client-TEST',
            'services.midtrans.is_production' => false,
        ]);

        Http::preventStrayRequests();
        Http::fake(fn () => Http::response(
            $this->snapStatus === 201
                ? ['token' => 'tok-123', 'redirect_url' => self::SNAP_URL]
                : ['error_messages' => ['gagal']],
            $this->snapStatus,
        ));
    }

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

    private function notifikasi(Transaction $transaksi, string $status = 'settlement', array $override = []): array
    {
        $payload = array_merge([
            'order_id' => $transaksi->transaction_number,
            'status_code' => '200',
            'gross_amount' => number_format((float) $transaksi->amount, 2, '.', ''),
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'mid-trx-001',
        ], $override);

        $payload['signature_key'] = $override['signature_key'] ?? hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount']
                .(config('services.midtrans.signature_key') ?: config('services.midtrans.server_key')),
        );

        return $payload;
    }

    public function test_bayar_dp_membuat_transaksi_pending_dan_mengarahkan_ke_midtrans(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);

        $this->actingAs($pelanggan)
            ->post(route('orders.down-payment.store', $order))
            ->assertRedirect(self::SNAP_URL);

        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => 'down_payment', 'status' => 'pending', 'amount' => 45000,
        ]);
        $this->assertFalse($order->fresh()->hasPaidDownPayment());

        Http::assertSent(fn ($request) => str_contains($request->url(), '/snap/v1/transactions')
            && $request->data()['transaction_details']['gross_amount'] === 45000);
    }

    public function test_webhook_settlement_mengubah_dp_menjadi_settled(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi))->assertOk();

        $transaksi->refresh();
        $this->assertSame('settled', $transaksi->status);
        $this->assertSame('qris', $transaksi->payment_method);
        $this->assertSame('mid-trx-001', $transaksi->payment_reference);
        $this->assertTrue($order->fresh()->hasPaidDownPayment());
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.down_payment_paid', 'entity_id' => $order->id]);
    }

    public function test_webhook_yang_dikirim_dua_kali_tidak_menggandakan_apa_pun(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $payload = $this->notifikasi($transaksi);
        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();
        $this->postJson(route('webhooks.midtrans'), $payload)->assertOk();

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('status', 'settled')->count());
        $this->assertSame(1, AuditLog::where('action', 'order.down_payment_paid')->where('entity_id', $order->id)->count());
    }

    public function test_webhook_dengan_signature_salah_ditolak(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi, 'settlement', ['signature_key' => 'palsu']))
            ->assertForbidden();

        $this->assertSame('pending', $transaksi->fresh()->status);
    }

    public function test_webhook_dengan_nominal_tidak_cocok_ditolak(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi, 'settlement', ['gross_amount' => '1000.00']))
            ->assertStatus(400);

        $this->assertSame('pending', $transaksi->fresh()->status);
    }

    public function test_webhook_expire_menandai_transaksi_gagal(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi, 'expire'))->assertOk();

        $this->assertSame('failed', $transaksi->fresh()->status);
        $this->assertFalse($order->fresh()->hasPaidDownPayment());
    }

    public function test_pelunasan_lewat_midtrans_menambah_saldo_terapis_hanya_setelah_webhook(): void
    {
        $pelanggan = $this->pelanggan();
        $order = $this->pesananSelesai($pelanggan);
        $saldoAwal = (float) TherapistProfile::find($order->therapist_profile_id)->balance;

        $this->actingAs($pelanggan)
            ->post(route('orders.settlement.store', $order))
            ->assertRedirect(self::SNAP_URL);

        $transaksi = Transaction::where('order_id', $order->id)->where('type', 'final_payment')->firstOrFail();
        $this->assertSame('pending', $transaksi->status);
        $this->assertEquals(105000, $transaksi->amount);
        $this->assertEquals($saldoAwal, TherapistProfile::find($order->therapist_profile_id)->balance);

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi))->assertOk();

        $this->assertSame('settled', $transaksi->fresh()->status);
        $this->assertEquals($saldoAwal + 135000, TherapistProfile::find($order->therapist_profile_id)->balance);
    }

    public function test_gateway_tidak_bisa_dihubungi_menandai_transaksi_gagal(): void
    {
        $this->snapStatus = 500;

        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);

        $this->actingAs($pelanggan)
            ->post(route('orders.down-payment.store', $order))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'type' => 'down_payment', 'status' => 'failed']);
    }

    public function test_mode_simulasi_tidak_memanggil_internet(): void
    {
        config(['services.payment.driver' => 'simulation']);

        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);

        $this->actingAs($pelanggan)
            ->post(route('orders.down-payment.store', $order), ['payment_method' => 'qris'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertTrue($order->fresh()->hasPaidDownPayment());
        Http::assertNothingSent();
    }

    public function test_signature_memakai_server_key_bila_signature_key_kosong(): void
    {
        config(['services.midtrans.signature_key' => null]);

        $pelanggan = $this->pelanggan();
        $order = $this->pesananDp($pelanggan);
        $this->actingAs($pelanggan)->post(route('orders.down-payment.store', $order));
        $transaksi = Transaction::where('order_id', $order->id)->firstOrFail();

        $this->postJson(route('webhooks.midtrans'), $this->notifikasi($transaksi))->assertOk();

        $this->assertSame('settled', $transaksi->fresh()->status);
    }
}
