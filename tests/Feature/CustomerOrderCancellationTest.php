<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerOrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Sekarang = Rabu 18 Nov 2026, 10.00 WIB. Batas 48 jam = Jumat 20 Nov 2026, 10.00 WIB.
        $this->travelTo(Carbon::parse('2026-11-18 10:00:00', 'Asia/Jakarta'));
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer', 'is_active' => true]);
    }

    private function order(string $state, string $tanggal, string $jam, ?User $pelanggan = null): Order
    {
        $pelanggan ??= $this->customer();

        return Order::factory()->{$state}()->create([
            'customer_id' => $pelanggan->id,
            'booking_date' => $tanggal,
            'booking_time' => $jam,
        ]);
    }

    private function batal(User $user, Order $order, array $data = [])
    {
        return $this->actingAs($user)->post(route('orders.cancel', $order), $data);
    }

    public function test_pelanggan_dapat_membatalkan_pesanan_confirmed_lebih_dari_2_hari(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);

        $this->batal($pelanggan, $order, ['reason' => 'Ada acara keluarga'])
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('cancelled_by_customer', $order->status);
        $this->assertSame('Ada acara keluarga', $order->cancellation_reason);
    }

    public function test_pesanan_pending_approval_juga_dapat_dibatalkan(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('pending', '2026-11-25', '10:00:00', $pelanggan);

        $this->batal($pelanggan, $order);

        $this->assertSame('cancelled_by_customer', $order->fresh()->status);
        $this->assertSame('Dibatalkan oleh pelanggan', $order->fresh()->cancellation_reason);
    }

    public function test_slot_kembali_available_setelah_dibatalkan(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $this->assertSame('booked', $order->timeSlot->status);

        $this->batal($pelanggan, $order);

        $this->assertSame('available', $order->timeSlot->fresh()->status);
    }

    public function test_tepat_48_jam_sebelum_sesi_masih_boleh_dibatalkan(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-20', '10:00:00', $pelanggan);

        $this->batal($pelanggan, $order)->assertSessionHas('status');

        $this->assertSame('cancelled_by_customer', $order->fresh()->status);
    }

    public function test_kurang_dari_24_jam_ditolak_dan_status_tidak_berubah(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-19', '09:59:00', $pelanggan);

        $this->batal($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame('booked', $order->timeSlot->fresh()->status);
    }

    public function test_batas_waktu_dihitung_dengan_zona_waktu_asia_jakarta(): void
    {
        // Sesi Kamis 08.00 WIB = 22 jam dari sekarang -> ditolak (di bawah batas tutup 24 jam).
        // Kalau jam salah dibaca sebagai UTC (= 15.00 WIB, 29 jam), pesanan malah lolos dengan kompensasi.
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-19', '08:00:00', $pelanggan);

        $this->batal($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    #[DataProvider('statusTidakBisaDibatalkan')]
    public function test_status_selain_pending_dan_confirmed_tidak_dapat_dibatalkan(string $state): void
    {
        $pelanggan = $this->customer();
        $order = $this->order($state, '2026-12-25', '10:00:00', $pelanggan);
        $statusAwal = $order->status;

        $this->batal($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame($statusAwal, $order->fresh()->status);
    }

    public static function statusTidakBisaDibatalkan(): array
    {
        return [
            'therapist_arrived' => ['arrived'],
            'in_progress' => ['inProgress'],
            'completed' => ['completed'],
            'sudah dibatalkan' => ['cancelled'],
        ];
    }

    public function test_pelanggan_lain_tidak_boleh_membatalkan(): void
    {
        $order = $this->order('confirmed', '2026-11-25', '10:00:00');

        $this->batal($this->customer(), $order)->assertForbidden();

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_tamu_diarahkan_ke_login_dan_terapis_ditolak(): void
    {
        $order = $this->order('confirmed', '2026-11-25', '10:00:00');
        $terapis = User::factory()->create(['role' => 'therapist', 'is_active' => true]);

        $this->post(route('orders.cancel', $order))->assertRedirect('/login');
        $this->batal($terapis, $order)->assertForbidden();

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_dp_dikembalikan_penuh_dan_tercatat(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $dp = Transaction::create([
            'transaction_number' => 'DP-TEST-0001',
            'order_id' => $order->id,
            'user_id' => $pelanggan->id,
            'type' => 'down_payment',
            'amount' => $order->down_payment_amount,
            'payment_method' => 'qris',
            'status' => 'settled',
            'settled_at' => now(),
        ]);

        $this->batal($pelanggan, $order);

        $refund = Transaction::where('order_id', $order->id)->where('type', 'refund')->first();
        $this->assertNotNull($refund);
        $this->assertEquals($dp->amount, $refund->amount);
        $this->assertSame('settled', $refund->status);
        $this->assertSame('refunded', $dp->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'order.refunded')->where('entity_id', $order->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'order.cancelled')->where('entity_id', $order->id)->exists());
    }

    public function test_tanpa_dp_lunas_tidak_ada_refund(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('pending', '2026-11-25', '10:00:00', $pelanggan);

        $this->batal($pelanggan, $order);

        $this->assertSame(0, Transaction::where('type', 'refund')->count());
    }

    public function test_pembatalan_kedua_tidak_membuat_refund_ganda(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        Transaction::create([
            'transaction_number' => 'DP-TEST-0002',
            'order_id' => $order->id,
            'user_id' => $pelanggan->id,
            'type' => 'down_payment',
            'amount' => $order->down_payment_amount,
            'payment_method' => 'qris',
            'status' => 'settled',
            'settled_at' => now(),
        ]);

        $this->batal($pelanggan, $order);
        $this->batal($pelanggan, $order)->assertSessionHas('error');

        $this->assertSame(1, Transaction::where('type', 'refund')->count());
    }

    public function test_tombol_batal_tampil_bila_masih_boleh(): void
    {
        $order = $this->order('confirmed', '2026-11-25', '10:00:00');

        $this->view('orders._cancel', ['order' => $order])
            ->assertSee('Batalkan pesanan')
            ->assertSee('dikembalikan penuh');
    }

    public function test_tombol_batal_disembunyikan_dengan_penjelasan_kebijakan_bila_kurang_dari_24_jam(): void
    {
        $order = $this->order('confirmed', '2026-11-19', '09:00:00');

        $this->view('orders._cancel', ['order' => $order])
            ->assertDontSee('Batalkan pesanan')
            ->assertSee('kurang dari 24 jam');
    }

    public function test_tidak_ada_tombol_untuk_pesanan_yang_sudah_berjalan(): void
    {
        $order = $this->order('inProgress', '2026-12-25', '10:00:00');

        $this->view('orders._cancel', ['order' => $order])
            ->assertDontSee('Batalkan pesanan');
    }
}
