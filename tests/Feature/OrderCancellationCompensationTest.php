<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class OrderCancellationCompensationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sekarang = Rabu 18 Nov 2026, 10.00 WIB.
        // Batas tanpa potongan = 48 jam sebelum sesi (Jumat 10.00), batas tutup = 24 jam sebelum sesi (Kamis 10.00).
        $this->travelTo(Carbon::parse('2026-11-18 10:00:00', 'Asia/Jakarta'));
    }

    private function pelanggan(): User
    {
        return User::factory()->create(['role' => 'customer', 'is_active' => true]);
    }

    /** Total Rp 100.000, DP 30% = Rp 30.000. Saldo terapis dipastikan mulai dari nol. */
    private function pesanan(string $tanggal, string $jam, bool $dpLunas = true, string $state = 'confirmed'): Order
    {
        $pelanggan = $this->pelanggan();

        $order = Order::factory()->{$state}()->denganTarif(100000, 0)->create([
            'customer_id' => $pelanggan->id,
            'booking_date' => $tanggal,
            'booking_time' => $jam,
        ]);

        $order->therapistProfile->update(['balance' => 0]);

        if ($dpLunas) {
            Transaction::create([
                'transaction_number' => 'DP-TEST-'.$order->id,
                'order_id' => $order->id,
                'user_id' => $pelanggan->id,
                'type' => 'down_payment',
                'amount' => 30000,
                'payment_method' => 'qris',
                'status' => 'settled',
                'settled_at' => now(),
            ]);
        }

        return $order;
    }

    private function batal(Order $order, array $data = [])
    {
        return $this->actingAs($order->customer)->post(route('orders.cancel', $order), $data);
    }

    private function transaksi(Order $order, string $tipe): ?Transaction
    {
        return Transaction::where('order_id', $order->id)->where('type', $tipe)->first();
    }

    public static function zonaPembatalan(): array
    {
        return [
            'tepat 48 jam = bebas' => ['2026-11-20', '10:00:00', 'free'],
            '47 jam 59 menit = kompensasi' => ['2026-11-20', '09:59:00', 'compensation'],
            'tepat 24 jam = kompensasi' => ['2026-11-19', '10:00:00', 'compensation'],
            '23 jam 59 menit = tutup' => ['2026-11-19', '09:59:00', 'closed'],
        ];
    }

    #[DataProvider('zonaPembatalan')]
    public function test_zona_pembatalan_menurut_waktu_sesi(string $tanggal, string $jam, string $zona): void
    {
        $order = $this->pesanan($tanggal, $jam, false);

        $this->assertSame($zona, $order->cancellationZone());
    }

    public function test_status_selain_pending_dan_confirmed_tidak_punya_zona(): void
    {
        $order = $this->pesanan('2026-11-25', '10:00:00', false, 'arrived');

        $this->assertSame('unavailable', $order->cancellationZone());
        $this->assertFalse($order->canBeCancelledByCustomer());
    }

    public function test_batal_di_zona_kompensasi_membagi_dp_antara_terapis_dan_pelanggan(): void
    {
        $order = $this->pesanan('2026-11-19', '14:00:00');
        $terapis = $order->therapistProfile;

        $this->batal($order, ['acknowledge_compensation' => '1'])->assertSessionHas('status');

        $order->refresh();
        $kompensasi = $this->transaksi($order, 'cancellation_compensation');
        $refund = $this->transaksi($order, 'refund');

        $this->assertSame('cancelled_by_customer', $order->status);
        $this->assertSame('available', $order->timeSlot->fresh()->status);
        $this->assertNotNull($kompensasi);
        $this->assertSame('15000.00', (string) $kompensasi->amount);
        $this->assertSame($terapis->user_id, $kompensasi->user_id);
        $this->assertNotNull($refund);
        $this->assertSame('15000.00', (string) $refund->amount);
        $this->assertSame($order->customer_id, $refund->user_id);
        $this->assertSame('refunded', $this->transaksi($order, 'down_payment')->status);
        $this->assertSame('15000.00', $terapis->fresh()->balance);
        $this->assertTrue(AuditLog::where('action', 'wallet.credited')->where('entity_id', $terapis->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'order.refunded')->where('entity_id', $order->id)->exists());
    }

    public function test_tanpa_persetujuan_kompensasi_pembatalan_ditolak(): void
    {
        $order = $this->pesanan('2026-11-19', '14:00:00');

        $this->batal($order)->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('booked', $order->timeSlot->fresh()->status);
        $this->assertNull($this->transaksi($order, 'cancellation_compensation'));
        $this->assertNull($this->transaksi($order, 'refund'));
        $this->assertSame('0.00', $order->therapistProfile->fresh()->balance);
    }

    public function test_zona_kompensasi_tanpa_dp_dibayar_tidak_perlu_persetujuan(): void
    {
        $order = $this->pesanan('2026-11-19', '14:00:00', false);

        $this->batal($order)->assertSessionHas('status');

        $this->assertSame('cancelled_by_customer', $order->fresh()->status);
        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }

    public function test_kurang_dari_24_jam_ditolak_walau_pelanggan_setuju(): void
    {
        $order = $this->pesanan('2026-11-19', '09:59:00');

        $this->batal($order, ['acknowledge_compensation' => '1'])->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNull($this->transaksi($order, 'cancellation_compensation'));
    }

    public function test_tepat_24_jam_sebelum_sesi_masih_boleh_dengan_kompensasi(): void
    {
        $order = $this->pesanan('2026-11-19', '10:00:00');

        $this->batal($order, ['acknowledge_compensation' => '1'])->assertSessionHas('status');

        $this->assertSame('cancelled_by_customer', $order->fresh()->status);
        $this->assertNotNull($this->transaksi($order, 'cancellation_compensation'));
    }

    public function test_zona_bebas_tetap_refund_penuh_tanpa_kompensasi(): void
    {
        $order = $this->pesanan('2026-11-25', '10:00:00');

        $this->batal($order)->assertSessionHas('status');

        $this->assertNull($this->transaksi($order, 'cancellation_compensation'));
        $this->assertSame('30000.00', (string) $this->transaksi($order, 'refund')->amount);
        $this->assertSame('0.00', $order->therapistProfile->fresh()->balance);
    }

    public function test_persentase_kompensasi_dibaca_dari_platform_setting(): void
    {
        PlatformSetting::set('cancellation_compensation_percent', '25');
        $order = $this->pesanan('2026-11-19', '14:00:00');

        $this->batal($order, ['acknowledge_compensation' => '1']);

        $this->assertSame('7500.00', (string) $this->transaksi($order, 'cancellation_compensation')->amount);
        $this->assertSame('22500.00', (string) $this->transaksi($order, 'refund')->amount);
        $this->assertSame('7500.00', $order->therapistProfile->fresh()->balance);
    }

    public static function persentaseEkstrem(): array
    {
        return [
            '100 persen: semua ke terapis' => [100, 30000, 0],
            '0 persen: semua ke pelanggan' => [0, 0, 30000],
        ];
    }

    #[DataProvider('persentaseEkstrem')]
    public function test_persentase_kompensasi_100_dan_0(int $persen, int $kompensasi, int $refund): void
    {
        PlatformSetting::set('cancellation_compensation_percent', (string) $persen);
        $order = $this->pesanan('2026-11-19', '14:00:00');

        $this->batal($order, ['acknowledge_compensation' => '1'])->assertSessionHas('status');

        $this->assertSame('cancelled_by_customer', $order->fresh()->status);
        $this->assertSame($kompensasi > 0 ? 1 : 0, Transaction::where('order_id', $order->id)->where('type', 'cancellation_compensation')->count());
        $this->assertSame($refund > 0 ? 1 : 0, Transaction::where('order_id', $order->id)->where('type', 'refund')->count());
        $this->assertSame(number_format($kompensasi, 2, '.', ''), $order->therapistProfile->fresh()->balance);
    }

    public function test_batas_tutup_dibaca_dari_platform_setting(): void
    {
        // Batas tutup 48 jam: zona kompensasi hilang, jadwal 28 jam lagi sudah tidak bisa dibatalkan.
        PlatformSetting::set('cancellation_cutoff_hours', '48');
        $tertutup = $this->pesanan('2026-11-19', '14:00:00');

        $this->batal($tertutup, ['acknowledge_compensation' => '1'])->assertSessionHas('error');
        $this->assertSame('confirmed', $tertutup->fresh()->status);

        // Batas tutup 12 jam: jadwal 23 jam 59 menit lagi masih bisa dibatalkan dengan kompensasi.
        PlatformSetting::set('cancellation_cutoff_hours', '12');
        $terbuka = $this->pesanan('2026-11-19', '09:59:00');

        $this->batal($terbuka, ['acknowledge_compensation' => '1'])->assertSessionHas('status');
        $this->assertSame('cancelled_by_customer', $terbuka->fresh()->status);
    }

    public function test_semua_perubahan_dibatalkan_bila_kompensasi_terapis_gagal(): void
    {
        $order = $this->pesanan('2026-11-19', '14:00:00');

        AuditLog::creating(function (AuditLog $log) {
            if ($log->action === 'wallet.credited') {
                throw new RuntimeException('Kompensasi gagal dicatat.');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->batal($order, ['acknowledge_compensation' => '1']);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('booked', $order->timeSlot->fresh()->status);
        $this->assertSame('settled', $this->transaksi($order, 'down_payment')->status);
        $this->assertNull($this->transaksi($order, 'cancellation_compensation'));
        $this->assertNull($this->transaksi($order, 'refund'));
        $this->assertSame('0.00', $order->therapistProfile->fresh()->balance);
    }

    public function test_pesanan_saya_zona_kompensasi_menampilkan_peringatan_dan_persetujuan(): void
    {
        $order = $this->pesanan('2026-11-19', '14:00:00');

        $this->actingAs($order->customer)->get(route('orders.mine'))
            ->assertOk()
            ->assertSee('Batalkan dengan kompensasi')
            ->assertSee('acknowledge_compensation', false)
            ->assertSee('Rp 15.000');
    }

    public function test_pesanan_saya_tombol_hilang_di_bawah_batas_tutup(): void
    {
        $order = $this->pesanan('2026-11-19', '09:59:00');

        $this->actingAs($order->customer)->get(route('orders.mine'))
            ->assertOk()
            ->assertDontSee(route('orders.cancel', $order), false)
            ->assertSee('kurang dari 24 jam');
    }
}
