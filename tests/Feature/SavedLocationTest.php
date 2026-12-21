<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * R1 — Lokasi pelanggan tersimpan, jadi tidak perlu diisi ulang saat memesan.
 * PPLKELC-30 — Titik koordinat dari peta ikut tersimpan.
 */
class SavedLocationTest extends TestCase
{
    use RefreshDatabase;

    private TherapistProfile $terapis;

    private Service $layanan;

    private ServiceArea $wilayah;

    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::updateOrCreate(['key' => 'min_down_payment_percent'], ['value' => '30']);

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

        $this->pelanggan = User::factory()->create();
    }

    private function slotBaru(int $jam = 10): TimeSlot
    {
        return TimeSlot::factory()->create([
            'therapist_profile_id' => $this->terapis->id,
            'start_time' => sprintf('%02d:00:00', $jam),
            'end_time' => sprintf('%02d:00:00', $jam + 1),
        ]);
    }

    private function pesan(array $override = []): void
    {
        $this->actingAs($this->pelanggan)->post(route('orders.store'), array_merge([
            'time_slot_id' => $this->slotBaru()->id,
            'service_id' => $this->layanan->id,
            'service_area_id' => $this->wilayah->id,
            'service_address' => 'Jl. Dago No. 10, Coblong, Bandung',
            'service_latitude' => -6.8915,
            'service_longitude' => 107.6107,
            'save_location' => '1',
        ], $override))->assertRedirect();
    }

    public function test_lokasi_tersimpan_saat_memesan_bila_dicentang(): void
    {
        $this->pesan();

        $this->pelanggan->refresh();
        $this->assertSame($this->wilayah->id, $this->pelanggan->saved_service_area_id);
        $this->assertSame('Jl. Dago No. 10, Coblong, Bandung', $this->pelanggan->saved_address);
    }

    public function test_koordinat_tersimpan_ke_profil_saat_memesan_bila_dicentang(): void
    {
        $this->pesan(['service_latitude' => -6.9175, 'service_longitude' => 107.6191]);

        $this->pelanggan->refresh();
        $this->assertEqualsWithDelta(-6.9175, (float) $this->pelanggan->saved_latitude, 0.00001);
        $this->assertEqualsWithDelta(107.6191, (float) $this->pelanggan->saved_longitude, 0.00001);
    }

    public function test_lokasi_tidak_tersimpan_bila_tidak_dicentang(): void
    {
        $this->pesan(['save_location' => '0']);

        $this->pelanggan->refresh();
        $this->assertNull($this->pelanggan->saved_service_area_id);
        $this->assertNull($this->pelanggan->saved_address);
        $this->assertNull($this->pelanggan->saved_latitude);
        $this->assertNull($this->pelanggan->saved_longitude);
    }

    public function test_formulir_pesanan_berikutnya_terisi_lokasi_tersimpan(): void
    {
        $this->pesan(['service_address' => 'Jl. Ir. H. Juanda No. 99, Bandung']);

        $this->actingAs($this->pelanggan->fresh())
            ->get(route('orders.create', $this->slotBaru(13)))
            ->assertOk()
            ->assertSee('Jl. Ir. H. Juanda No. 99, Bandung')
            ->assertSee('Terisi otomatis dari lokasi tersimpan Anda')
            ->assertSee('value="'.$this->wilayah->id.'" data-transport="15000" selected', false)
            ->assertSee('<label for="save_location">', false);
    }

    public function test_formulir_pesanan_berikutnya_terisi_koordinat_tersimpan(): void
    {
        $this->pesan(['service_latitude' => -6.9175, 'service_longitude' => 107.6191]);

        $this->actingAs($this->pelanggan->fresh())
            ->get(route('orders.create', $this->slotBaru(13)))
            ->assertOk()
            ->assertSee('-6.9175', false)
            ->assertSee('107.6191', false);
    }

    public function test_pencarian_jadwal_memilih_wilayah_tersimpan(): void
    {
        $this->pelanggan->update(['saved_service_area_id' => $this->wilayah->id]);

        $this->actingAs($this->pelanggan)
            ->get(route('therapists.availability'))
            ->assertOk()
            ->assertSee('value="'.$this->wilayah->id.'" selected', false);
    }

    private function profilData(array $override = []): array
    {
        return array_merge([
            'name' => $this->pelanggan->name,
            'email' => $this->pelanggan->email,
            'phone' => '081234567890',
        ], $override);
    }

    public function test_pelanggan_menyimpan_lokasi_dari_halaman_profil(): void
    {
        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData([
                'saved_service_area_id' => $this->wilayah->id,
                'saved_address' => 'Jl. Dipatiukur No. 35, Bandung',
            ]))
            ->assertSessionHasNoErrors();

        $this->pelanggan->refresh();
        $this->assertSame($this->wilayah->id, $this->pelanggan->saved_service_area_id);
        $this->assertSame('Jl. Dipatiukur No. 35, Bandung', $this->pelanggan->saved_address);

        $this->actingAs($this->pelanggan)
            ->get(route('orders.create', $this->slotBaru()))
            ->assertSee('Jl. Dipatiukur No. 35, Bandung');
    }

    public function test_pelanggan_menyimpan_koordinat_dari_halaman_profil(): void
    {
        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData([
                'saved_latitude' => -6.8915,
                'saved_longitude' => 107.6107,
            ]))
            ->assertSessionHasNoErrors();

        $this->pelanggan->refresh();
        $this->assertEqualsWithDelta(-6.8915, (float) $this->pelanggan->saved_latitude, 0.00001);
        $this->assertEqualsWithDelta(107.6107, (float) $this->pelanggan->saved_longitude, 0.00001);
    }

    public function test_koordinat_profil_di_luar_rentang_ditolak(): void
    {
        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData([
                'saved_latitude' => 95,
                'saved_longitude' => 200,
            ]))
            ->assertSessionHasErrors(['saved_latitude', 'saved_longitude']);

        $this->assertNull($this->pelanggan->fresh()->saved_latitude);
    }

    public function test_koordinat_profil_harus_diisi_berpasangan(): void
    {
        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData([
                'saved_latitude' => -6.8915,
            ]))
            ->assertSessionHasErrors('saved_longitude');

        $this->assertNull($this->pelanggan->fresh()->saved_latitude);
    }

    public function test_halaman_profil_menampilkan_peta_lokasi_tersimpan(): void
    {
        $this->actingAs($this->pelanggan)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('name="saved_latitude"', false)
            ->assertSee('name="saved_longitude"', false)
            ->assertSee('Gunakan lokasi saya');
    }

    public function test_halaman_profil_menampilkan_lokasi_tersimpan_berlabel(): void
    {
        $this->pelanggan->update(['saved_service_area_id' => $this->wilayah->id, 'saved_address' => 'Jl. Dago No. 10, Bandung']);

        $this->actingAs($this->pelanggan)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<label for="saved_service_area_id"', false)
            ->assertSee('<label for="saved_address"', false)
            ->assertSee('Jl. Dago No. 10, Bandung');
    }

    public function test_lokasi_tersimpan_bisa_dikosongkan(): void
    {
        $this->pelanggan->update(['saved_service_area_id' => $this->wilayah->id, 'saved_address' => 'Jl. Dago No. 10, Bandung']);

        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData(['saved_service_area_id' => '', 'saved_address' => '']))
            ->assertSessionHasNoErrors();

        $this->pelanggan->refresh();
        $this->assertNull($this->pelanggan->saved_service_area_id);
        $this->assertNull($this->pelanggan->saved_address);
    }

    public function test_wilayah_nonaktif_atau_alamat_terlalu_singkat_ditolak(): void
    {
        $this->wilayah->forceFill(['is_active' => false])->save();

        $this->actingAs($this->pelanggan)
            ->put(route('profile.update'), $this->profilData([
                'saved_service_area_id' => $this->wilayah->id,
                'saved_address' => 'Jl. A',
            ]))
            ->assertSessionHasErrors(['saved_service_area_id', 'saved_address']);

        $this->assertNull($this->pelanggan->fresh()->saved_service_area_id);
    }

    public function test_terapis_tidak_melihat_dan_tidak_bisa_mengubah_lokasi_tersimpan(): void
    {
        $terapis = $this->terapis->user;

        $this->actingAs($terapis)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('saved_service_area_id');

        $this->actingAs($terapis)
            ->put(route('profile.update'), [
                'name' => $terapis->name,
                'email' => $terapis->email,
                'phone' => '081234567890',
                'saved_address' => 'Jl. Dago No. 10, Bandung',
                'saved_latitude' => -6.8915,
                'saved_longitude' => 107.6107,
            ])
            ->assertSessionHasNoErrors();

        $terapis->refresh();
        $this->assertNull($terapis->saved_address);
        $this->assertNull($terapis->saved_latitude);
        $this->assertNull($terapis->saved_longitude);
    }
}
