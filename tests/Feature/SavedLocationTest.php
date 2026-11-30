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

    public function test_lokasi_tidak_tersimpan_bila_tidak_dicentang(): void
    {
        $this->pesan(['save_location' => '0']);

        $this->pelanggan->refresh();
        $this->assertNull($this->pelanggan->saved_service_area_id);
        $this->assertNull($this->pelanggan->saved_address);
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

    public function test_pencarian_jadwal_memilih_wilayah_tersimpan(): void
    {
        $this->pelanggan->update(['saved_service_area_id' => $this->wilayah->id]);

        $this->actingAs($this->pelanggan)
            ->get(route('therapists.availability'))
            ->assertOk()
            ->assertSee('value="'.$this->wilayah->id.'" selected', false);
    }
}
