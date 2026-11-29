<?php

namespace Tests\Feature\Therapist;

use App\Models\Order;
use App\Models\TherapistProfile;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

/**
 * PBI 28 — Riwayat layanan dan pendapatan terapis.
 */
class TherapistEarningsTest extends TestCase
{
    use CreatesTherapist;
    use RefreshDatabase;

    /** Total Rp 150.000, komisi Rp 15.000, pendapatan bersih Rp 135.000. */
    private function pesananSelesai(TherapistProfile $profile, ?Carbon $selesai = null, array $override = []): Order
    {
        return Order::factory()->completed()->denganTarif(135000, 15000)->create(array_merge([
            'therapist_profile_id' => $profile->id,
            'completed_at' => $selesai ?? now(),
            'platform_commission' => 15000,
            'therapist_earning' => 135000,
        ], $override));
    }

    private function lunasi(Order $order): void
    {
        Transaction::create([
            'transaction_number' => 'T-'.uniqid(),
            'order_id' => $order->id,
            'user_id' => $order->customer_id,
            'type' => 'final_payment',
            'amount' => 105000,
            'payment_method' => 'qris',
            'status' => 'settled',
            'settled_at' => now(),
        ]);
    }

    public function test_halaman_menampilkan_saldo_pendapatan_bulan_ini_dan_pesanan_selesai(): void
    {
        $profile = $this->createTherapist();
        $profile->update(['balance' => 135000]);
        $order = $this->pesananSelesai($profile);
        $this->lunasi($order);

        $this->actingAs($profile->user)->get(route('therapist.earnings.index'))
            ->assertOk()
            ->assertSee('Saldo saat ini')
            ->assertSee('Pendapatan bulan ini')
            ->assertSee($order->order_number)
            ->assertSee('150.000')
            ->assertSee('15.000')
            ->assertSee('135.000');
    }

    public function test_filter_per_bulan_hanya_menampilkan_bulan_terpilih(): void
    {
        $profile = $this->createTherapist();
        $bulanIni = $this->pesananSelesai($profile);
        $duaBulanLalu = now(Order::TIMEZONE)->subMonthsNoOverflow(2)->startOfMonth()->addDays(14);
        $lama = $this->pesananSelesai($profile, $duaBulanLalu);

        $this->actingAs($profile->user)
            ->get(route('therapist.earnings.index', ['bulan' => now(Order::TIMEZONE)->format('Y-m')]))
            ->assertSee($bulanIni->order_number)
            ->assertDontSee($lama->order_number);

        $this->actingAs($profile->user)
            ->get(route('therapist.earnings.index', ['bulan' => $duaBulanLalu->format('Y-m')]))
            ->assertSee($lama->order_number)
            ->assertDontSee($bulanIni->order_number);
    }

    public function test_hanya_pesanan_selesai_milik_terapis_itu_yang_tampil(): void
    {
        $profile = $this->createTherapist();
        $lain = $this->createTherapist();
        $berjalan = Order::factory()->inProgress()->create(['therapist_profile_id' => $profile->id]);
        $milikLain = $this->pesananSelesai($lain);

        $this->actingAs($profile->user)->get(route('therapist.earnings.index'))
            ->assertOk()
            ->assertDontSee($berjalan->order_number)
            ->assertDontSee($milikLain->order_number);
    }

    public function test_status_pembayaran_lunas_dan_menunggu_pelunasan(): void
    {
        $profile = $this->createTherapist();
        $this->pesananSelesai($profile);

        $this->actingAs($profile->user)->get(route('therapist.earnings.index'))
            ->assertSee('Menunggu pelunasan');

        $lunas = $this->pesananSelesai($profile);
        $this->lunasi($lunas);

        $this->actingAs($profile->user)->get(route('therapist.earnings.index'))
            ->assertSee('Lunas');
    }

    public function test_riwayat_penarikan_tampil(): void
    {
        $profile = $this->createTherapist();
        Transaction::create([
            'transaction_number' => 'WD-'.uniqid(),
            'user_id' => $profile->user_id,
            'type' => 'withdrawal',
            'amount' => 80000,
            'payment_method' => 'e_wallet',
            'status' => 'pending',
            'destination_provider' => 'gopay',
            'destination_account' => '081234567890',
        ]);

        $this->actingAs($profile->user)->get(route('therapist.earnings.index'))
            ->assertSee('Riwayat penarikan')
            ->assertSee('80.000')
            ->assertSee('GoPay')
            ->assertSee('7890')
            ->assertDontSee('081234567890')
            ->assertSee('Menunggu diproses');
    }

    public function test_format_bulan_tidak_valid_tidak_menyebabkan_error(): void
    {
        $profile = $this->createTherapist();

        $this->actingAs($profile->user)->get(route('therapist.earnings.index', ['bulan' => 'abc']))
            ->assertOk()
            ->assertSee('Format bulan tidak valid');
    }

    public function test_pelanggan_tidak_boleh_membuka_halaman_pendapatan(): void
    {
        $pelanggan = User::factory()->create(['role' => 'customer']);

        $this->actingAs($pelanggan)->get(route('therapist.earnings.index'))->assertForbidden();
    }

    public function test_menu_pendapatan_muncul_untuk_terapis(): void
    {
        $profile = $this->createTherapist();

        $this->actingAs($profile->user)->get(route('therapist.orders.index'))
            ->assertSee('href="'.route('therapist.earnings.index').'"', false);
    }
}
