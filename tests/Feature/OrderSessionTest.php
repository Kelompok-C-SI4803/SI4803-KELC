<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\OrderSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 23 (Start Sesi) dan PBI 24 (End Sesi): terapis meminta, pelanggan mengonfirmasi.
 */
class OrderSessionTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function pesanan(string $state, ?int $profileId = null, array $override = []): Order
    {
        $profileId ??= $this->createTherapist()->id;

        return Order::factory()->{$state}()->create([
            'therapist_profile_id' => $profileId,
            'booking_date' => now(Order::TIMEZONE)->toDateString(),
        ] + $override);
    }

    // ---------- PBI 23: Start sesi ----------

    public function test_terapis_meminta_mulai_tetapi_status_belum_berubah_tanpa_konfirmasi_pelanggan(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('arrived', $profile->id);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.start', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('therapist_arrived', $order->status);
        $this->assertNotNull($order->start_requested_at);
        $this->assertNull($order->started_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.start_requested', 'entity_id' => $order->id]);
    }

    public function test_pelanggan_mengonfirmasi_mulai_menjadi_in_progress_dan_started_at_terisi(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('arrived', $profile->id, ['start_requested_at' => now()]);

        $this->actingAs($order->customer)
            ->patch(route('orders.confirm-start', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('in_progress', $order->status);
        $this->assertNotNull($order->started_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.started', 'entity_id' => $order->id]);
    }

    public function test_pelanggan_tidak_bisa_mengonfirmasi_mulai_sebelum_terapis_meminta(): void
    {
        $order = $this->pesanan('arrived');

        $this->actingAs($order->customer)
            ->patch(route('orders.confirm-start', $order))
            ->assertSessionHas('error');

        $this->assertSame('therapist_arrived', $order->fresh()->status);
        $this->assertNull($order->fresh()->started_at);
    }

    public function test_terapis_tidak_bisa_meminta_mulai_sebelum_menandai_tiba(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('confirmed', $profile->id);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.start', $order))
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->start_requested_at);
    }

    public function test_permintaan_mulai_ganda_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('arrived', $profile->id);

        $this->actingAs($profile->user)->patch(route('therapist.orders.start', $order))->assertSessionHas('success');
        $this->actingAs($profile->user)->patch(route('therapist.orders.start', $order))->assertSessionHas('error');

        $this->assertSame(1, AuditLog::where('action', 'order.start_requested')->count());
    }

    public function test_klik_ganda_konfirmasi_mulai_tidak_mengulang_transisi(): void
    {
        $order = $this->pesanan('arrived', null, ['start_requested_at' => now()]);

        $this->actingAs($order->customer)->patch(route('orders.confirm-start', $order))->assertSessionHas('success');
        $this->actingAs($order->customer)->patch(route('orders.confirm-start', $order))->assertSessionHas('error');

        $this->assertSame(1, AuditLog::where('action', 'order.started')->count());
    }

    // ---------- PBI 24: End sesi ----------

    public function test_terapis_meminta_selesai_tetapi_status_belum_berubah(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('inProgress', $profile->id, ['started_at' => now()->subMinutes(61)]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.end', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('in_progress', $order->status);
        $this->assertNotNull($order->end_requested_at);
        $this->assertNull($order->completed_at);
    }

    public function test_pelanggan_mengonfirmasi_selesai_menjadi_completed(): void
    {
        $order = $this->pesanan('inProgress', null, ['end_requested_at' => now()]);

        $this->actingAs($order->customer)
            ->patch(route('orders.confirm-end', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertFalse($order->completed_automatically);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.completed', 'entity_id' => $order->id]);
    }

    public function test_pelanggan_tidak_bisa_mengonfirmasi_selesai_sebelum_terapis_meminta(): void
    {
        $order = $this->pesanan('inProgress');

        $this->actingAs($order->customer)
            ->patch(route('orders.confirm-end', $order))
            ->assertSessionHas('error');

        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_terapis_tidak_bisa_meminta_selesai_pada_pesanan_yang_belum_berlangsung(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('arrived', $profile->id);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.end', $order))
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->end_requested_at);
    }

    // ---------- PBI 24 AC2: konfirmasi otomatis ----------

    public function test_scheduler_menyelesaikan_otomatis_setelah_30_menit(): void
    {
        $order = $this->pesanan('inProgress', null, ['end_requested_at' => now()->subMinutes(31)]);

        $this->artisan('orders:auto-confirm-end')->assertSuccessful();

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertTrue($order->completed_automatically);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.end_auto_confirmed', 'entity_id' => $order->id]);
    }

    public function test_scheduler_tidak_menyentuh_permintaan_yang_belum_lewat_batas(): void
    {
        $order = $this->pesanan('inProgress', null, ['end_requested_at' => now()->subMinutes(10)]);

        $this->artisan('orders:auto-confirm-end')->assertSuccessful();

        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_scheduler_tidak_menyelesaikan_sesi_yang_terapisnya_belum_meminta_selesai(): void
    {
        $order = $this->pesanan('inProgress');

        $this->artisan('orders:auto-confirm-end')->assertSuccessful();

        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_batas_waktu_otomatis_bisa_diatur_lewat_platform_setting(): void
    {
        $this->assertSame(30, OrderSessionService::autoConfirmMinutes());

        PlatformSetting::set('end_session_auto_confirm_minutes', '5');
        $order = $this->pesanan('inProgress', null, ['end_requested_at' => now()->subMinutes(6)]);

        $this->artisan('orders:auto-confirm-end')->assertSuccessful();

        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_scheduler_terdaftar_dan_tidak_menyelesaikan_dua_kali(): void
    {
        $order = $this->pesanan('inProgress', null, ['end_requested_at' => now()->subHour()]);

        $this->artisan('orders:auto-confirm-end')->assertSuccessful();
        $this->artisan('orders:auto-confirm-end')->assertSuccessful();

        $this->assertSame(1, AuditLog::where('action', 'order.end_auto_confirmed')->count());
    }

    // ---------- Otorisasi ----------

    public function test_terapis_lain_tidak_boleh_memulai_atau_menyelesaikan_pesanan(): void
    {
        $lain = $this->createTherapist();
        $arrived = $this->pesanan('arrived');
        $berlangsung = $this->pesanan('inProgress');

        $this->actingAs($lain->user)->patch(route('therapist.orders.start', $arrived))->assertForbidden();
        $this->actingAs($lain->user)->patch(route('therapist.orders.end', $berlangsung))->assertForbidden();

        $this->assertNull($arrived->fresh()->start_requested_at);
        $this->assertNull($berlangsung->fresh()->end_requested_at);
    }

    public function test_pelanggan_lain_tidak_boleh_mengonfirmasi(): void
    {
        $arrived = $this->pesanan('arrived', null, ['start_requested_at' => now()]);
        $berlangsung = $this->pesanan('inProgress', null, ['end_requested_at' => now()]);
        $lain = User::factory()->create(['role' => 'customer']);

        $this->actingAs($lain)->patch(route('orders.confirm-start', $arrived))->assertForbidden();
        $this->actingAs($lain)->patch(route('orders.confirm-end', $berlangsung))->assertForbidden();

        $this->assertSame('therapist_arrived', $arrived->fresh()->status);
        $this->assertSame('in_progress', $berlangsung->fresh()->status);
    }

    public function test_pelanggan_tidak_bisa_memakai_rute_terapis_dan_tamu_diarahkan_login(): void
    {
        $order = $this->pesanan('arrived');

        $this->actingAs($order->customer)->patch(route('therapist.orders.start', $order))->assertForbidden();

        auth()->logout();
        $this->patch(route('orders.confirm-start', $order))->assertRedirect(route('login'));
    }

    // ---------- Tampilan ----------

    public function test_halaman_terapis_menampilkan_tombol_sesuai_tahap(): void
    {
        $profile = $this->createTherapist();
        $arrived = $this->pesanan('arrived', $profile->id);

        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertOk()->assertSee('Mulai sesi')->assertDontSee('Selesaikan sesi');

        $arrived->update(['start_requested_at' => now()]);
        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertSee('Menunggu pelanggan mengonfirmasi mulai sesi');

        $arrived->forceFill(['status' => 'in_progress', 'started_at' => now()->subMinutes(61)])->save();
        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertSee('Selesaikan sesi')->assertSee('Sesi berlangsung');
    }

    public function test_sesi_berlangsung_tetap_tampil_walau_bukan_tanggal_hari_ini(): void
    {
        $profile = $this->createTherapist();
        $this->pesanan('inProgress', $profile->id, [
            'booking_date' => now(Order::TIMEZONE)->subDay()->toDateString(),
            'started_at' => now()->subMinutes(61),
        ]);

        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertOk()->assertSee('Selesaikan sesi');
    }

    public function test_halaman_pesanan_saya_menampilkan_tombol_konfirmasi(): void
    {
        $arrived = $this->pesanan('arrived', null, ['start_requested_at' => now()]);

        $this->actingAs($arrived->customer)->get(route('orders.mine'))
            ->assertOk()->assertSee('Konfirmasi mulai sesi');

        $arrived->forceFill(['status' => 'in_progress', 'started_at' => now(), 'end_requested_at' => now()])->save();

        $this->actingAs($arrived->customer)->get(route('orders.mine'))
            ->assertSee('Konfirmasi sesi selesai')->assertSee('dianggap selesai otomatis');
    }

    // ---------- Perbaikan hasil review ----------

    public function test_terapis_tidak_bisa_menyelesaikan_sesi_sebelum_durasi_pesanan_habis(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('inProgress', $profile->id, [
            'duration_minutes' => 60,
            'started_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.end', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('in_progress', $order->status);
        $this->assertNull($order->end_requested_at);
    }

    public function test_terapis_bisa_menyelesaikan_sesi_tepat_setelah_durasi_habis(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesanan('inProgress', $profile->id, [
            'duration_minutes' => 60,
            'started_at' => now()->subMinutes(60),
        ]);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.end', $order))
            ->assertSessionHas('success');

        $this->assertNotNull($order->fresh()->end_requested_at);
    }

    public function test_tombol_selesai_disembunyikan_sampai_durasi_habis(): void
    {
        $profile = $this->createTherapist();
        $this->pesanan('inProgress', $profile->id, [
            'duration_minutes' => 60,
            'started_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertOk()
            ->assertDontSee('Selesaikan sesi')
            ->assertSee('Tombol selesai aktif mulai');
    }

    public function test_pesanan_tiba_dari_hari_lalu_tetap_tampil_agar_bisa_dimulai(): void
    {
        $profile = $this->createTherapist();
        $this->pesanan('arrived', $profile->id, [
            'booking_date' => now(Order::TIMEZONE)->subDay()->toDateString(),
        ]);

        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertOk()->assertSee('Mulai sesi');
    }

    // ---------- Alur end-to-end sampai pelunasan (PBI 19 → 23 → 24 → 26) ----------

    public function test_alur_lengkap_dari_tiba_sampai_pelunasan(): void
    {
        $profile = $this->createTherapist();
        $order = Order::factory()->confirmed()->dpPaid()->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => now(Order::TIMEZONE)->toDateString(),
            'total_amount' => 150000,
            'down_payment_amount' => 45000,
            'remaining_amount' => 105000,
        ]);
        $this->assertTrue($order->hasPaidDownPayment());
        $terapis = $profile->user;
        $pelanggan = $order->customer;

        $this->actingAs($terapis)->patch(route('therapist.orders.arrive', $order));
        $this->actingAs($terapis)->patch(route('therapist.orders.start', $order));
        $this->actingAs($pelanggan)->patch(route('orders.confirm-start', $order));

        $this->travel(61)->minutes();

        $this->actingAs($terapis)->patch(route('therapist.orders.end', $order));
        $this->actingAs($pelanggan)->patch(route('orders.confirm-end', $order));

        $this->assertSame('completed', $order->fresh()->status);

        $this->actingAs($pelanggan)
            ->post(route('orders.settlement.store', $order), ['payment_method' => 'qris'])
            ->assertRedirect();

        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'type' => 'final_payment', 'status' => 'settled']);
        $this->assertSame(135000.0, (float) $profile->fresh()->balance);
    }
}
