<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function transaksi(array $override = []): Transaction
    {
        $order = Order::factory()->pending()->create();

        return Transaction::create(array_merge([
            'transaction_number' => 'TRX-'.strtoupper(uniqid()),
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'type' => 'down_payment',
            'amount' => 42000,
            'payment_method' => 'qris',
            'status' => 'settled',
            'settled_at' => now(),
        ], $override));
    }

    public function test_admin_melihat_daftar_transaksi(): void
    {
        $trx = $this->transaksi();

        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee($trx->transaction_number)
            ->assertSee('Uang muka (DP)')
            ->assertSee('Laporan Transaksi');
    }

    public function test_filter_jenis_hanya_menampilkan_jenis_itu(): void
    {
        $dp = $this->transaksi(['type' => 'down_payment']);
        $refund = $this->transaksi(['type' => 'refund']);

        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index', ['type' => 'refund']))
            ->assertOk()
            ->assertSee($refund->transaction_number)
            ->assertDontSee($dp->transaction_number);
    }

    public function test_filter_status(): void
    {
        $settled = $this->transaksi(['status' => 'settled']);
        $failed = $this->transaksi(['status' => 'failed']);

        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index', ['status' => 'failed']))
            ->assertSee($failed->transaction_number)
            ->assertDontSee($settled->transaction_number);
    }

    public function test_filter_rentang_tanggal(): void
    {
        $lama = $this->transaksi();
        $lama->forceFill(['created_at' => now()->subDays(10)])->save();
        $baru = $this->transaksi();

        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index', ['from' => now()->subDay()->toDateString()]))
            ->assertSee($baru->transaction_number)
            ->assertDontSee($lama->transaction_number);
    }

    public function test_tanggal_akhir_sebelum_awal_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index', ['from' => '2026-11-20', 'to' => '2026-11-10']))
            ->assertSessionHasErrors('to');
    }

    public function test_jenis_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index', ['type' => 'ngawur']))
            ->assertSessionHasErrors('type');
    }

    public function test_ringkasan_menghitung_sesuai_filter(): void
    {
        $this->transaksi(['amount' => 40000]);
        $this->transaksi(['amount' => 60000]);

        $this->actingAs($this->admin())
            ->get(route('admin.transactions.index'))
            ->assertSee('Rp 100.000');
    }

    public function test_ekspor_csv_berisi_data_terfilter(): void
    {
        $dp = $this->transaksi(['type' => 'down_payment']);
        $refund = $this->transaksi(['type' => 'refund']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.transactions.export', ['type' => 'refund']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('No. Transaksi', $csv);
        $this->assertStringContainsString($refund->transaction_number, $csv);
        $this->assertStringNotContainsString($dp->transaction_number, $csv);
    }

    public function test_pelanggan_dan_tamu_tidak_boleh_mengakses(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('admin.transactions.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.transactions.export'))->assertForbidden();

        auth()->logout();

        $this->get(route('admin.transactions.index'))->assertRedirect(route('login'));
    }
}
