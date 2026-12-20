<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\TherapistDocument;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTherapist;
use Tests\TestCase;

class TherapistProfilePageTest extends TestCase
{
    use CreatesTherapist, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_profil_terapis_approved_menampilkan_detail(): void
    {
        $profile = $this->createTherapist('approved');
        $service = Service::create([
            'name' => 'Pijat Tradisional', 'slug' => 'pijat-tradisional',
            'default_duration_minutes' => 60, 'base_price' => 100000, 'is_active' => true,
        ]);
        $profile->services()->attach($service->id, ['price' => 120000, 'duration_minutes' => 90, 'is_offered' => true]);

        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'order_number' => 'T-0001', 'customer_id' => $customer->id,
            'therapist_profile_id' => $profile->id, 'service_id' => $service->id,
            'booking_date' => '2026-10-01', 'booking_time' => '10:00:00', 'duration_minutes' => 90,
            'service_address' => 'Bandung', 'total_amount' => 120000, 'status' => 'completed',
        ]);
        Review::create([
            'order_id' => $order->id, 'customer_id' => $customer->id,
            'therapist_profile_id' => $profile->id, 'rating' => 5,
            'comment' => 'Terapisnya ramah sekali', 'is_visible' => true,
        ]);

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee($profile->user->name)
            ->assertSee('Terapis pijat tunanetra bersertifikat.')
            ->assertSee('90 menit')
            ->assertSee('Rp 120.000')
            ->assertSee('Terapisnya ramah sekali');
    }

    public function test_profil_terapis_belum_approved_menghasilkan_404(): void
    {
        $profile = $this->createTherapist('pending');

        $this->get(route('therapists.show', $profile))->assertNotFound();
    }

    public function test_profil_menampilkan_sertifikasi_rating_dan_jam_terapi(): void
    {
        $profile = $this->createTherapist('approved');
        $profile->update(['average_rating' => 4.5, 'total_reviews' => 2]);

        $service = Service::create([
            'name' => 'Pijat Kebugaran', 'slug' => 'pijat-kebugaran',
            'default_duration_minutes' => 60, 'base_price' => 100000, 'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        Order::create([
            'order_number' => 'T-0002', 'customer_id' => $customer->id,
            'therapist_profile_id' => $profile->id, 'service_id' => $service->id,
            'booking_date' => '2026-10-02', 'booking_time' => '10:00:00', 'duration_minutes' => 120,
            'service_address' => 'Bandung', 'total_amount' => 150000, 'status' => 'completed',
        ]);

        TherapistDocument::create([
            'therapist_profile_id' => $profile->id,
            'document_type' => 'certificate',
            'document_name' => 'Sertifikat Pijat Tunanetra',
            'file_path' => 'docs/sertifikat.pdf',
        ]);
        TherapistDocument::create([
            'therapist_profile_id' => $profile->id,
            'document_type' => 'ktp',
            'document_name' => 'KTP Rahasia',
            'file_path' => 'docs/ktp.jpg',
        ]);

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee('Sertifikat Pijat Tunanetra')
            ->assertDontSee('KTP Rahasia')
            ->assertSee('Rating 4,5 dari 5 bintang, 2 ulasan')
            ->assertSee('2 jam');
    }

    public function test_profil_menampilkan_slot_tersedia_dan_tombol_pesan_terhubung_ke_jadwal(): void
    {
        $profile = $this->createTherapist('approved');

        TimeSlot::create([
            'therapist_profile_id' => $profile->id,
            'slot_date' => today()->addDays(2)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => 'available',
        ]);

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee('id="jadwal"', false)
            ->assertSee('href="#jadwal"', false)
            ->assertSee('Jadwal Tersedia')
            ->assertSee('09:00 - 10:00');
    }

    public function test_profil_tidak_menampilkan_slot_blocked_booked_atau_di_luar_7_hari(): void
    {
        $profile = $this->createTherapist('approved');

        $slots = [
            ['status' => 'blocked', 'date' => today()->addDay(), 'start' => '11:00:00', 'end' => '12:00:00'],
            ['status' => 'booked', 'date' => today()->addDay(), 'start' => '13:00:00', 'end' => '14:00:00'],
            ['status' => 'available', 'date' => today()->addDays(10), 'start' => '15:00:00', 'end' => '16:00:00'],
            ['status' => 'available', 'date' => today()->subDay(), 'start' => '17:00:00', 'end' => '18:00:00'],
        ];

        foreach ($slots as $slot) {
            TimeSlot::create([
                'therapist_profile_id' => $profile->id,
                'slot_date' => $slot['date']->toDateString(),
                'start_time' => $slot['start'],
                'end_time' => $slot['end'],
                'status' => $slot['status'],
            ]);
        }

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee('Belum ada slot yang tersedia')
            ->assertDontSee('11:00 - 12:00')
            ->assertDontSee('13:00 - 14:00')
            ->assertDontSee('15:00 - 16:00')
            ->assertDontSee('17:00 - 18:00');
    }

    public function test_profil_menampilkan_slot_hari_ini_yang_belum_lewat(): void
    {
        $this->travelTo(today()->setTime(8, 0));
        $profile = $this->createTherapist('approved');

        // Sama seperti TimeSlotGenerator: insert massal, tanggal disimpan sebagai Y-m-d.
        TimeSlot::insert([
            [
                'therapist_profile_id' => $profile->id,
                'slot_date' => today()->toDateString(),
                'start_time' => '07:00:00',
                'end_time' => '08:00:00',
                'status' => 'available',
            ],
            [
                'therapist_profile_id' => $profile->id,
                'slot_date' => today()->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'status' => 'available',
            ],
        ]);

        $this->get(route('therapists.show', $profile))
            ->assertOk()
            ->assertSee('10:00 - 11:00')
            ->assertDontSee('07:00 - 08:00');
    }
}
