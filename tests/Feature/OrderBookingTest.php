<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderBookingTest extends TestCase
{
    use RefreshDatabase;

    private TherapistProfile $terapis;

    private Service $layanan;

    private ServiceArea $wilayah;

    private TimeSlot $slot;

    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::updateOrCreate(['key' => 'min_down_payment_percent'], ['value' => '30']);
        PlatformSetting::updateOrCreate(['key' => 'platform_commission_percent'], ['value' => '10']);

        $this->terapis = TherapistProfile::factory()->create();
        $this->layanan = Service::factory()->create();
        $this->terapis->services()->attach($this->layanan->id, [
            'price' => 125000, 'duration_minutes' => 60, 'is_offered' => true,
        ]);

        $this->wilayah = ServiceArea::forceCreate([
            'city' => 'Bandung', 'district' => 'Coblong', 'subdistrict' => 'Dago',
            'postal_code' => '40135', 'is_active' => true,
        ]);
        $this->terapis->serviceAreas()->attach($this->wilayah->id, ['transport_fee' => 15000]);

        $this->slot = TimeSlot::factory()->create([
            'therapist_profile_id' => $this->terapis->id,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);
        $this->pelanggan = User::factory()->create();
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'time_slot_id' => $this->slot->id,
            'service_id' => $this->layanan->id,
            'service_area_id' => $this->wilayah->id,
            'service_address' => 'Jl. Dago No. 10, Coblong, Bandung',
            'service_latitude' => -6.8915,
            'service_longitude' => 107.6107,
            'notes' => 'Pegal di bahu',
        ], $override);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('orders.create', $this->slot))->assertRedirect(route('login'));
    }

    public function test_terapis_tidak_boleh_membuka_formulir(): void
    {
        $this->actingAs(User::factory()->therapist()->create())
            ->get(route('orders.create', $this->slot))
            ->assertForbidden();
    }

    public function test_pelanggan_melihat_formulir_untuk_slot_tersedia(): void
    {
        $this->actingAs($this->pelanggan)
            ->get(route('orders.create', $this->slot))
            ->assertOk()
            ->assertSee('Formulir Pemesanan');
    }

    public function test_formulir_menampilkan_peta_pemilihan_lokasi(): void
    {
        $this->actingAs($this->pelanggan)
            ->get(route('orders.create', $this->slot))
            ->assertOk()
            ->assertSee('Titik Lokasi di Peta')
            ->assertSee('name="service_latitude"', false)
            ->assertSee('name="service_longitude"', false)
            ->assertSee('Gunakan lokasi saya');
    }

    public function test_slot_yang_sudah_dipesan_dialihkan_dari_formulir(): void
    {
        $this->slot->update(['status' => 'booked']);

        $this->actingAs($this->pelanggan)
            ->get(route('orders.create', $this->slot))
            ->assertRedirect(route('therapists.show', $this->terapis));
    }

    public function test_pelanggan_dapat_membuat_pesanan_dan_biaya_dihitung_benar(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data())
            ->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertSame('pending_approval', $order->status);
        $this->assertSame($this->pelanggan->id, $order->customer_id);
        $this->assertEquals(140000, (float) $order->total_amount);       // 125.000 + 15.000
        $this->assertEquals(42000, (float) $order->down_payment_amount); // 30%
        $this->assertEquals(98000, (float) $order->remaining_amount);    // total - DP
        $this->assertSame('booked', $this->slot->fresh()->status);
        $this->assertGreaterThan(0, AuditLog::count());
    }

    public function test_pesanan_menyimpan_koordinat_lokasi(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data([
                'service_latitude' => -6.9175,
                'service_longitude' => 107.6191,
            ]))
            ->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertEqualsWithDelta(-6.9175, (float) $order->service_latitude, 0.00001);
        $this->assertEqualsWithDelta(107.6191, (float) $order->service_longitude, 0.00001);
        $this->assertSame('Jl. Dago No. 10, Coblong, Bandung', $order->service_address);
    }

    public function test_koordinat_wajib_diisi(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data([
                'service_latitude' => null,
                'service_longitude' => null,
            ]))
            ->assertSessionHasErrors(['service_latitude', 'service_longitude']);

        $this->assertSame(0, Order::count());
        $this->assertSame('available', $this->slot->fresh()->status);
    }

    public function test_koordinat_di_luar_rentang_ditolak(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data([
                'service_latitude' => 91,
                'service_longitude' => 181,
            ]))
            ->assertSessionHasErrors(['service_latitude', 'service_longitude']);

        $this->assertSame(0, Order::count());
    }

    public function test_koordinat_batas_rentang_masih_diterima(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data([
                'service_latitude' => 90,
                'service_longitude' => -180,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Order::count());
    }

    public function test_koordinat_bukan_angka_ditolak(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data([
                'service_latitude' => 'abc',
                'service_longitude' => 'xyz',
            ]))
            ->assertSessionHasErrors(['service_latitude', 'service_longitude']);

        $this->assertSame(0, Order::count());
    }

    public function test_komisi_dikunci_saat_pesanan_dibuat(): void
    {
        PlatformSetting::updateOrCreate(['key' => 'platform_commission_percent'], ['value' => '15']);

        $this->actingAs($this->pelanggan)->post(route('orders.store'), $this->data());

        // Pengaturan diubah setelah pesan: komisi pesanan ini tidak ikut berubah.
        PlatformSetting::updateOrCreate(['key' => 'platform_commission_percent'], ['value' => '25']);

        $this->assertEquals(15, (float) Order::firstOrFail()->fresh()->commission_percent);
    }

    public function test_slot_tidak_bisa_dipesan_dua_kali(): void
    {
        $this->actingAs($this->pelanggan)->post(route('orders.store'), $this->data());

        $this->actingAs(User::factory()->create())
            ->post(route('orders.store'), $this->data())
            ->assertSessionHasErrors('time_slot_id');

        $this->assertSame(1, Order::count());
    }

    public function test_layanan_yang_tidak_ditawarkan_ditolak(): void
    {
        $lain = Service::factory()->create();

        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data(['service_id' => $lain->id]))
            ->assertSessionHasErrors('service_id');

        $this->assertSame(0, Order::count());
        $this->assertSame('available', $this->slot->fresh()->status);
    }

    public function test_wilayah_di_luar_jangkauan_ditolak(): void
    {
        $lain = ServiceArea::forceCreate([
            'city' => 'Bandung', 'district' => 'Sukajadi', 'subdistrict' => 'Pasteur',
            'postal_code' => '40161', 'is_active' => true,
        ]);

        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data(['service_area_id' => $lain->id]))
            ->assertSessionHasErrors('service_area_id');

        $this->assertSame(0, Order::count());
    }

    public function test_alamat_wajib_diisi(): void
    {
        $this->actingAs($this->pelanggan)
            ->post(route('orders.store'), $this->data(['service_address' => '']))
            ->assertSessionHasErrors('service_address');
    }

    public function test_pelanggan_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $this->actingAs($this->pelanggan)->post(route('orders.store'), $this->data());
        $order = Order::firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.show', $order))
            ->assertForbidden();

        $this->actingAs($this->pelanggan)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number);
    }
}
