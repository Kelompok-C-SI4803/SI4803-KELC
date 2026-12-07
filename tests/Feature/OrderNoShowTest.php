<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\User;
use App\Notifications\NoShowReportedNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 18 (lapor pelanggan tidak ada) dan PBI 17 (kompensasi no-show).
 * Jadwal pesanan: 2026-12-01 pukul 10:00 WIB, DP Rp 30.000, komisi bawaan 10%.
 */
class OrderNoShowTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    private function pesananTiba(TherapistProfile $profile, array $override = []): Order
    {
        return Order::factory()->arrived()->dpPaid()->denganTarif(100000, 0)->create([
            'therapist_profile_id' => $profile->id,
            'booking_date' => '2026-12-01',
            'booking_time' => '10:00:00',
        ] + $override);
    }

    private function pukul(string $waktu): void
    {
        $this->travelTo(Carbon::parse("2026-12-01 {$waktu}", Order::TIMEZONE));
    }

    private function lapor(TherapistProfile $profile, Order $order, string $keterangan = 'Sudah menunggu, pintu terkunci dan tidak dijawab')
    {
        return $this->actingAs($profile->user)
            ->patch(route('therapist.orders.no-show', $order), ['keterangan' => $keterangan]);
    }

    // ---------- PBI 18: lapor ----------

    public function test_laporan_ditolak_sebelum_15_menit_setelah_jadwal(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:14');

        $this->lapor($profile, $order)->assertSessionHas('error');

        $this->assertNull($order->fresh()->no_show_reported_at);
    }

    public function test_laporan_setelah_15_menit_tersimpan_sebagai_bukti_dan_pelanggan_diberi_notifikasi(): void
    {
        Notification::fake();
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:15');

        $this->lapor($profile, $order)->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('therapist_arrived', $order->status);
        $this->assertNotNull($order->no_show_reported_at);
        $this->assertSame('Sudah menunggu, pintu terkunci dan tidak dijawab', $order->no_show_note);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.no_show_reported', 'entity_id' => $order->id]);
        Notification::assertSentTo($order->customer, NoShowReportedNotification::class);
    }

    public function test_laporan_tanpa_keterangan_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');

        $this->lapor($profile, $order, '')->assertSessionHasErrors('keterangan');

        $this->assertNull($order->fresh()->no_show_reported_at);
    }

    public function test_terapis_lain_tidak_bisa_melapor_pesanan_orang_lain(): void
    {
        $pemilik = $this->createTherapist();
        $lain = $this->createTherapist();
        $order = $this->pesananTiba($pemilik);
        $this->pukul('10:30');

        $this->lapor($lain, $order)->assertForbidden();
    }

    public function test_laporan_ditolak_bila_pesanan_belum_ditandai_tiba(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile, ['status' => 'confirmed']);
        $this->pukul('10:30');

        $this->lapor($profile, $order)->assertSessionHas('error');

        $this->assertNull($order->fresh()->no_show_reported_at);
    }

    public function test_laporan_ganda_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');

        $this->lapor($profile, $order)->assertSessionHas('success');
        $this->lapor($profile, $order)->assertSessionHas('error');
    }

    public function test_terapis_tidak_bisa_memulai_sesi_saat_laporan_menunggu_bantahan(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->actingAs($profile->user)
            ->patch(route('therapist.orders.start', $order))
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->start_requested_at);
    }

    // ---------- PBI 17: bantahan dan kompensasi ----------

    public function test_scheduler_belum_menyelesaikan_sebelum_batas_bantahan(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->pukul('10:44');
        $this->artisan('orders:settle-no-show')->assertSuccessful();

        $this->assertSame('therapist_arrived', $order->fresh()->status);
        $this->assertSame('0.00', $profile->fresh()->balance);
    }

    public function test_tanpa_bantahan_scheduler_menyelesaikan_dan_dp_dipotong_komisi_masuk_ke_terapis(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->pukul('10:45');
        $this->artisan('orders:settle-no-show')->assertSuccessful();

        $order->refresh();
        $this->assertSame('customer_no_show', $order->status);
        $this->assertSame('27000.00', $profile->fresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'user_id' => $profile->user_id,
            'type' => 'cancellation_compensation',
            'status' => 'settled',
            'amount' => 27000,
        ]);
        $this->assertEquals(3000, $order->platform_commission);
        $this->assertEquals(27000, $order->therapist_earning);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.no_show', 'entity_id' => $order->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.no_show_compensated', 'entity_id' => $order->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'wallet.credited', 'entity_id' => $profile->id]);
    }

    public function test_scheduler_dua_kali_tidak_menggandakan_kompensasi(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->pukul('10:50');
        $this->artisan('orders:settle-no-show')->assertSuccessful();
        $this->artisan('orders:settle-no-show')->assertSuccessful();

        $this->assertSame('27000.00', $profile->fresh()->balance);
        $this->assertSame(1, $order->transactions()->where('type', 'cancellation_compensation')->count());
    }

    public function test_bantahan_pelanggan_menahan_kompensasi(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->pukul('10:40');
        $this->actingAs($order->customer)
            ->patch(route('orders.no-show-dispute', $order))
            ->assertSessionHas('success');

        $this->pukul('11:00');
        $this->artisan('orders:settle-no-show')->assertSuccessful();

        $order->refresh();
        $this->assertSame('therapist_arrived', $order->status);
        $this->assertNotNull($order->no_show_disputed_at);
        $this->assertSame('0.00', $profile->fresh()->balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.no_show_disputed', 'entity_id' => $order->id]);
    }

    public function test_pelanggan_lain_tidak_bisa_membantah(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->patch(route('orders.no-show-dispute', $order))
            ->assertForbidden();
    }

    public function test_bantahan_setelah_batas_waktu_ditolak(): void
    {
        $profile = $this->createTherapist();
        $order = $this->pesananTiba($profile);
        $this->pukul('10:30');
        $this->lapor($profile, $order);

        $this->pukul('10:46');
        $this->actingAs($order->customer)
            ->patch(route('orders.no-show-dispute', $order))
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->no_show_disputed_at);
    }
}
