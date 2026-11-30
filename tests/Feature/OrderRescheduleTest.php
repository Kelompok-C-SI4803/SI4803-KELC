<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\OrderRescheduledNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class OrderRescheduleTest extends TestCase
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

    private function order(string $state, string $tanggal = '2026-11-25', string $jam = '10:00:00', ?User $pelanggan = null, array $extra = []): Order
    {
        $pelanggan ??= $this->customer();

        return Order::factory()->{$state}()->create([
            'customer_id' => $pelanggan->id,
            'booking_date' => $tanggal,
            'booking_time' => $jam,
        ] + $extra);
    }

    private function slotBaru(Order $order, string $tanggal = '2026-12-01', string $mulai = '10:00:00', string $selesai = '11:00:00', string $status = 'available', ?int $terapisId = null): TimeSlot
    {
        return TimeSlot::factory()->create([
            'therapist_profile_id' => $terapisId ?? $order->therapist_profile_id,
            'slot_date' => $tanggal,
            'start_time' => $mulai,
            'end_time' => $selesai,
            'status' => $status,
        ]);
    }

    private function pindah(User $user, Order $order, ?int $slotId)
    {
        return $this->actingAs($user)->post(route('orders.reschedule.store', $order), ['time_slot_id' => $slotId]);
    }

    public static function statusBolehDijadwalUlang(): array
    {
        return [
            'pending' => ['pending'],
            'confirmed' => ['confirmed'],
        ];
    }

    #[DataProvider('statusBolehDijadwalUlang')]
    public function test_pelanggan_dapat_menjadwalkan_ulang_pesanan(string $state): void
    {
        $pelanggan = $this->customer();
        $order = $this->order($state, '2026-11-25', '10:00:00', $pelanggan);
        $slotLama = $order->timeSlot;
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id)
            ->assertRedirect(route('orders.mine'))
            ->assertSessionHas('status');

        $order->refresh();
        $statusAwal = $state === 'pending' ? 'pending_approval' : 'confirmed';
        $this->assertSame($statusAwal, $order->status);
        $this->assertSame($slotBaru->id, $order->time_slot_id);
        $this->assertSame('2026-12-01', $order->booking_date->toDateString());
        $this->assertSame('10:00:00', $order->booking_time);
        $this->assertSame('available', $slotLama->fresh()->status);
        $this->assertSame('booked', $slotBaru->fresh()->status);
    }

    public function test_dp_tidak_berubah_saat_jadwal_ulang(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('pending', '2026-11-25', '10:00:00', $pelanggan);
        $dp = Transaction::create([
            'transaction_number' => 'DP-TEST-RESCHEDULE',
            'order_id' => $order->id,
            'user_id' => $pelanggan->id,
            'type' => 'down_payment',
            'amount' => $order->down_payment_amount,
            'payment_method' => 'qris',
            'status' => 'settled',
            'settled_at' => now(),
        ]);
        $nominalDp = $order->down_payment_amount;
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('status');

        $this->assertSame($nominalDp, $order->fresh()->down_payment_amount);
        $this->assertSame('settled', $dp->fresh()->status);
        $this->assertSame(1, Transaction::where('order_id', $order->id)->count());
    }

    public function test_tepat_48_jam_sebelum_jadwal_lama_masih_boleh(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-20', '10:00:00', $pelanggan);
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('status');

        $this->assertSame($slotBaru->id, $order->fresh()->time_slot_id);
    }

    public function test_kurang_dari_48_jam_ditolak_dan_tidak_ada_yang_berubah(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-20', '09:59:00', $pelanggan);
        $slotLama = $order->timeSlot;
        $slotBaru = $this->slotBaru($order);
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame('booked', $slotLama->fresh()->status);
        $this->assertSame('available', $slotBaru->fresh()->status);
    }

    public function test_batas_waktu_dihitung_dengan_zona_waktu_asia_jakarta(): void
    {
        // Jadwal Jumat 08.00 WIB = 46 jam dari sekarang -> ditolak.
        // Kalau jam salah dibaca sebagai UTC (= 15.00 WIB, 53 jam), jadwal ulang malah lolos.
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-20', '08:00:00', $pelanggan);
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('error');

        $this->assertNotSame($slotBaru->id, $order->fresh()->time_slot_id);
    }

    public static function statusTidakBolehDijadwalUlang(): array
    {
        return [
            'therapist_arrived' => ['arrived'],
            'in_progress' => ['inProgress'],
            'completed' => ['completed'],
            'sudah dibatalkan' => ['cancelled'],
        ];
    }

    #[DataProvider('statusTidakBolehDijadwalUlang')]
    public function test_status_selain_pending_dan_confirmed_ditolak(string $state): void
    {
        $pelanggan = $this->customer();
        $order = $this->order($state, '2026-12-25', '10:00:00', $pelanggan);
        $slotBaru = $this->slotBaru($order, '2026-12-28');
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame('available', $slotBaru->fresh()->status);
    }

    public function test_slot_milik_terapis_lain_ditolak(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $terapisLain = TherapistProfile::factory()->create();
        $slotLain = $this->slotBaru($order, '2026-12-01', '10:00:00', '11:00:00', 'available', $terapisLain->id);
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotLain->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame('available', $slotLain->fresh()->status);
    }

    public static function statusSlotTidakTersedia(): array
    {
        return [
            'booked' => ['booked'],
            'blocked' => ['blocked'],
        ];
    }

    #[DataProvider('statusSlotTidakTersedia')]
    public function test_slot_yang_tidak_tersedia_ditolak(string $statusSlot): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotBaru = $this->slotBaru($order, '2026-12-01', '10:00:00', '11:00:00', $statusSlot);
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame($statusSlot, $slotBaru->fresh()->status);
    }

    public function test_slot_yang_sudah_lewat_ditolak(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotLewat = $this->slotBaru($order, '2026-11-17');
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotLewat->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
    }

    public function test_slot_yang_sama_dengan_jadwal_saat_ini_ditolak(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);

        $this->pindah($pelanggan, $order, $order->time_slot_id)->assertSessionHas('error');

        $this->assertSame('booked', $order->timeSlot->fresh()->status);
    }

    public function test_klik_ganda_tidak_memindahkan_dua_kali(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotLama = $order->timeSlot;
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('status');
        $this->pindah($pelanggan, $order, $slotBaru->id)->assertSessionHas('error');

        $this->assertSame($slotBaru->id, $order->fresh()->time_slot_id);
        $this->assertSame('booked', $slotBaru->fresh()->status);
        $this->assertSame('available', $slotLama->fresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'order.rescheduled')->where('entity_id', $order->id)->count());
    }

    public function test_slot_yang_lebih_pendek_dari_durasi_layanan_ditolak(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan, ['duration_minutes' => 90]);
        $slotPendek = $this->slotBaru($order, '2026-12-01', '10:00:00', '11:00:00');
        $slotLamaId = $order->time_slot_id;

        $this->pindah($pelanggan, $order, $slotPendek->id)->assertSessionHas('error');

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame('available', $slotPendek->fresh()->status);
    }

    public function test_pelanggan_lain_tidak_boleh_menjadwalkan_ulang(): void
    {
        $order = $this->order('confirmed');
        $slotBaru = $this->slotBaru($order);
        $lain = $this->customer();
        $slotLamaId = $order->time_slot_id;

        $this->pindah($lain, $order, $slotBaru->id)->assertForbidden();
        $this->actingAs($lain)->get(route('orders.reschedule.create', $order))->assertForbidden();

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
    }

    public function test_tamu_diarahkan_ke_login_dan_terapis_ditolak(): void
    {
        $order = $this->order('confirmed');
        $slotBaru = $this->slotBaru($order);
        $terapis = User::factory()->create(['role' => 'therapist', 'is_active' => true]);

        $this->post(route('orders.reschedule.store', $order), ['time_slot_id' => $slotBaru->id])->assertRedirect('/login');
        $this->get(route('orders.reschedule.create', $order))->assertRedirect('/login');
        $this->pindah($terapis, $order, $slotBaru->id)->assertForbidden();
    }

    public function test_audit_log_mencatat_jadwal_lama_dan_baru(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotLamaId = $order->time_slot_id;
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id);

        $log = AuditLog::where('action', 'order.rescheduled')->where('entity_id', $order->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('order', $log->entity_type);
        $this->assertSame($slotLamaId, $log->old_values['time_slot_id']);
        $this->assertSame('2026-11-25', $log->old_values['booking_date']);
        $this->assertSame($slotBaru->id, $log->new_values['time_slot_id']);
        $this->assertSame('2026-12-01', $log->new_values['booking_date']);
    }

    public function test_terapis_menerima_notifikasi_jadwal_ulang(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotBaru = $this->slotBaru($order);

        $this->pindah($pelanggan, $order, $slotBaru->id);

        $notifikasi = $order->therapistProfile->user->notifications()
            ->where('type', OrderRescheduledNotification::class)
            ->get();

        $this->assertCount(1, $notifikasi);
        $this->assertSame($order->id, $notifikasi->first()->data['order_id']);
        $this->assertStringContainsString($order->order_number, $notifikasi->first()->data['message']);
        $this->assertStringContainsString('25/11/2026', $notifikasi->first()->data['message']);
        $this->assertStringContainsString('01/12/2026', $notifikasi->first()->data['message']);
    }

    public function test_semua_perubahan_dibatalkan_bila_pencatatan_audit_gagal(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $slotLama = $order->timeSlot;
        $slotBaru = $this->slotBaru($order);
        $slotLamaId = $order->time_slot_id;

        AuditLog::creating(function () {
            throw new RuntimeException('Log gagal disimpan.');
        });

        $this->withoutExceptionHandling();

        try {
            $this->pindah($pelanggan, $order, $slotBaru->id);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertSame($slotLamaId, $order->fresh()->time_slot_id);
        $this->assertSame('booked', $slotLama->fresh()->status);
        $this->assertSame('available', $slotBaru->fresh()->status);
        $this->assertSame(0, $order->therapistProfile->user->notifications()
            ->where('type', OrderRescheduledNotification::class)->count());
    }

    public function test_halaman_hanya_menampilkan_slot_tersedia_milik_terapis_yang_sama(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);
        $tersedia = $this->slotBaru($order, '2026-12-01', '10:00:00', '11:00:00');
        $terisi = $this->slotBaru($order, '2026-12-01', '12:00:00', '13:00:00', 'booked');
        $terapisLain = TherapistProfile::factory()->create();
        $milikLain = $this->slotBaru($order, '2026-12-01', '14:00:00', '15:00:00', 'available', $terapisLain->id);
        $lewat = $this->slotBaru($order, '2026-11-17', '16:00:00', '17:00:00');

        $this->actingAs($pelanggan)->get(route('orders.reschedule.create', $order))
            ->assertOk()
            ->assertSee('value="'.$tersedia->id.'"', false)
            ->assertDontSee('value="'.$terisi->id.'"', false)
            ->assertDontSee('value="'.$milikLain->id.'"', false)
            ->assertDontSee('value="'.$lewat->id.'"', false)
            ->assertDontSee('value="'.$order->time_slot_id.'"', false);
    }

    public function test_halaman_menampilkan_pesan_bila_tidak_ada_slot_lain(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);

        $this->actingAs($pelanggan)->get(route('orders.reschedule.create', $order))
            ->assertOk()
            ->assertSee('Belum ada slot lain');
    }

    public function test_halaman_dialihkan_bila_sudah_lewat_batas(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-20', '09:59:00', $pelanggan);

        $this->actingAs($pelanggan)->get(route('orders.reschedule.create', $order))
            ->assertRedirect(route('orders.mine'))
            ->assertSessionHas('error');
    }

    public function test_tombol_jadwal_ulang_tampil_di_pesanan_saya_bila_masih_boleh(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-25', '10:00:00', $pelanggan);

        $this->actingAs($pelanggan)->get(route('orders.mine'))
            ->assertOk()
            ->assertSee(route('orders.reschedule.create', $order), false);
    }

    public function test_tombol_jadwal_ulang_hilang_dengan_penjelasan_bila_kurang_dari_2_hari(): void
    {
        $pelanggan = $this->customer();
        $order = $this->order('confirmed', '2026-11-19', '10:00:00', $pelanggan);

        $this->actingAs($pelanggan)->get(route('orders.mine'))
            ->assertOk()
            ->assertDontSee(route('orders.reschedule.create', $order), false)
            ->assertSee('Jadwal ulang tidak tersedia lagi');
    }
}
