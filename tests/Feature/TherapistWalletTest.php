<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\TherapistWallet;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class TherapistWalletTest extends TestCase
{
    use RefreshDatabase;

    private function pesananDenganSaldo(int $saldo): Order
    {
        $order = Order::factory()->completed()->create();
        $order->therapistProfile->update(['balance' => $saldo]);

        return $order;
    }

    public function test_credit_menambah_saldo_dan_mencatat_transaksi(): void
    {
        $order = $this->pesananDenganSaldo(10000);
        $terapis = $order->therapistProfile;

        $transaksi = TherapistWallet::credit($terapis, 50000, 'cancellation_compensation', ['order' => $order, 'notes' => 'Kompensasi uji']);

        $this->assertSame('60000.00', $terapis->balance);
        $this->assertSame('60000.00', $terapis->fresh()->balance);
        $this->assertSame('cancellation_compensation', $transaksi->type);
        $this->assertSame($terapis->user_id, $transaksi->user_id);
        $this->assertSame($order->id, $transaksi->order_id);
        $this->assertSame('settled', $transaksi->status);
        $this->assertNotNull($transaksi->settled_at);
        $this->assertSame('50000.00', (string) $transaksi->amount);
    }

    public function test_credit_berurutan_menjumlahkan_saldo_dan_nomor_transaksi_unik(): void
    {
        $order = $this->pesananDenganSaldo(0);
        $terapis = $order->therapistProfile;

        $a = TherapistWallet::credit($terapis, 20000, 'cancellation_compensation', ['order' => $order]);
        $b = TherapistWallet::credit($terapis, 30000, 'cancellation_compensation', ['order' => $order]);

        $this->assertSame('50000.00', $terapis->fresh()->balance);
        $this->assertNotSame($a->transaction_number, $b->transaction_number);
        $this->assertSame(2, Transaction::where('type', 'cancellation_compensation')->count());
    }

    public function test_credit_tercatat_di_audit_log(): void
    {
        $order = $this->pesananDenganSaldo(10000);
        $terapis = $order->therapistProfile;

        TherapistWallet::credit($terapis, 5000, 'cancellation_compensation', ['order' => $order]);

        $log = AuditLog::where('action', 'wallet.credited')->where('entity_id', $terapis->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('therapist_profile', $log->entity_type);
        $this->assertEquals(10000, $log->old_values['balance']);
        $this->assertEquals(15000, $log->new_values['balance']);
        $this->assertEquals(5000, $log->new_values['amount']);
    }

    public function test_debit_mengurangi_saldo_dan_mencatat_withdrawal(): void
    {
        $terapis = $this->pesananDenganSaldo(100000)->therapistProfile;

        $transaksi = TherapistWallet::debit($terapis, 40000, 'withdrawal', ['notes' => 'Tarik saldo uji']);

        $this->assertSame('60000.00', $terapis->fresh()->balance);
        $this->assertSame('withdrawal', $transaksi->type);
        $this->assertSame('bank_transfer', $transaksi->payment_method);
        $this->assertNull($transaksi->order_id);
        $this->assertTrue(AuditLog::where('action', 'wallet.debited')->where('entity_id', $terapis->id)->exists());
    }

    public function test_debit_melebihi_saldo_ditolak(): void
    {
        $terapis = $this->pesananDenganSaldo(10000)->therapistProfile;

        try {
            TherapistWallet::debit($terapis, 10001, 'withdrawal');
            $this->fail('Seharusnya melempar DomainException.');
        } catch (DomainException) {
            // diharapkan
        }

        $this->assertSame('10000.00', $terapis->fresh()->balance);
        $this->assertSame(0, Transaction::where('type', 'withdrawal')->count());
    }

    public function test_debit_tepat_sebesar_saldo_diizinkan(): void
    {
        $terapis = $this->pesananDenganSaldo(25000)->therapistProfile;

        TherapistWallet::debit($terapis, 25000, 'withdrawal');

        $this->assertSame('0.00', $terapis->fresh()->balance);
    }

    public function test_jumlah_nol_atau_negatif_ditolak(): void
    {
        $terapis = $this->pesananDenganSaldo(10000)->therapistProfile;

        foreach ([0, -5000] as $jumlah) {
            try {
                TherapistWallet::credit($terapis, $jumlah, 'cancellation_compensation');
                $this->fail('credit seharusnya menolak jumlah '.$jumlah);
            } catch (InvalidArgumentException) {
                // diharapkan
            }

            try {
                TherapistWallet::debit($terapis, $jumlah, 'withdrawal');
                $this->fail('debit seharusnya menolak jumlah '.$jumlah);
            } catch (InvalidArgumentException) {
                // diharapkan
            }
        }

        $this->assertSame('10000.00', $terapis->fresh()->balance);
        $this->assertSame(0, Transaction::count());
    }

    public function test_tipe_transaksi_yang_tidak_sah_ditolak(): void
    {
        $terapis = $this->pesananDenganSaldo(10000)->therapistProfile;

        try {
            TherapistWallet::credit($terapis, 1000, 'refund');
            $this->fail('credit seharusnya menolak tipe refund.');
        } catch (InvalidArgumentException) {
            // diharapkan
        }

        try {
            TherapistWallet::debit($terapis, 1000, 'cancellation_compensation');
            $this->fail('debit seharusnya menolak tipe cancellation_compensation.');
        } catch (InvalidArgumentException) {
            // diharapkan
        }

        $this->assertSame('10000.00', $terapis->fresh()->balance);
    }

    public function test_saldo_dan_transaksi_dibatalkan_bila_audit_gagal(): void
    {
        $order = $this->pesananDenganSaldo(10000);
        $terapis = $order->therapistProfile;

        AuditLog::creating(function () {
            throw new RuntimeException('Log gagal disimpan.');
        });

        try {
            TherapistWallet::credit($terapis, 50000, 'cancellation_compensation', ['order' => $order]);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertSame('10000.00', $terapis->fresh()->balance);
        $this->assertSame(0, Transaction::where('type', 'cancellation_compensation')->count());
    }
}
