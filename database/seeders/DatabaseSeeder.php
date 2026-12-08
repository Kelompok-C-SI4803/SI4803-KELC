<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\User;
use App\Services\TimeSlotGenerator;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Pengguna Contoh (Placeholder & Test Users)
        // 1a. Akun Admin Default
        User::firstOrCreate(
            ['email' => 'admin@pijatnetra.id'],
            [
                'name' => 'Administrator PijatNetra',
                'phone' => '081234567890',
                'role' => 'admin',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        // 1b. Akun Terapis Terverifikasi (Siap Melayani)
        $therapistAhmad = User::firstOrCreate(
            ['email' => 'terapis.ahmad@pijatnetra.id'],
            [
                'name' => 'Terapis Ahmad Hidayat',
                'phone' => '081234567891',
                'role' => 'therapist',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );
        TherapistProfile::firstOrCreate(
            ['user_id' => $therapistAhmad->id],
            [
                'status' => 'approved',
                'bio' => 'Terapis pijat tunanetra bersertifikasi nasional dengan pengalaman 8 tahun di bidang pijat tradisional kebugaran dan akupresur.',
                'years_of_experience' => 8,
                'average_rating' => 4.95,
                'total_reviews' => 48,
                'balance' => 2500000.00,
            ]
        );

        // 1c. Akun Terapis Baru Menunggu Verifikasi Admin (PBI 3)
        $therapistBudi = User::firstOrCreate(
            ['email' => 'budi.therapist@gmail.com'],
            [
                'name' => 'Terapis Budi Santoso',
                'phone' => '088765432109',
                'role' => 'therapist',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );
        TherapistProfile::firstOrCreate(
            ['user_id' => $therapistBudi->id],
            [
                'status' => 'pending',
                'bio' => 'Calon mitra terapis baru pendaftar program pemberdayaan tunanetra.',
                'years_of_experience' => 3,
                'average_rating' => 0.00,
                'total_reviews' => 0,
                'balance' => 0.00,
            ]
        );

        // 1d. Akun Pelanggan (Customer) Aktif
        User::firstOrCreate(
            ['email' => 'pelanggan.siti@pijatnetra.id'],
            [
                'name' => 'Siti Rahmawati',
                'phone' => '081234567892',
                'role' => 'customer',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        // 1e. Akun Nonaktif (Uji Coba Proteksi Keamanan)
        User::firstOrCreate(
            ['email' => 'nonaktif@pijatnetra.id'],
            [
                'name' => 'Akun Dinonaktifkan',
                'phone' => '081234567893',
                'role' => 'customer',
                'password' => Hash::make('password123'),
                'is_active' => false,
            ]
        );

        // 2. Pengaturan Master Platform (PBI 5, 12, 24)
        $settings = [
            ['key' => 'platform_commission_percent', 'value' => '10', 'description' => 'Persentase komisi bagi hasil platform (%)'],
            ['key' => 'min_down_payment_percent', 'value' => '30', 'description' => 'Persentase uang muka (DP) minimum reservasi (%)'],
            ['key' => 'cancellation_grace_days', 'value' => '2', 'description' => 'Batas maksimal hari pembatalan bebas pinalti (H-2)'],
            ['key' => 'cancellation_cutoff_hours', 'value' => '24', 'description' => 'Batas tutup pembatalan pelanggan (jam sebelum sesi); di bawahnya tidak bisa batal (PBI 16)'],
            ['key' => 'cancellation_compensation_percent', 'value' => '50', 'description' => 'Persentase DP yang menjadi kompensasi terapis saat pelanggan batal mendadak (%) (PBI 16)'],
            ['key' => 'auto_close_session_hours', 'value' => '3', 'description' => 'Waktu penutupan otomatis sesi jika tidak dikonfirmasi (jam)'],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 3. Katalog Layanan Terapi Dasar (PBI 5 & 7)
        $services = [
            [
                'name' => 'Pijat Tradisional Kebugaran',
                'slug' => 'pijat-tradisional-kebugaran',
                'description' => 'Terapi pemijatan seluruh tubuh untuk melancarkan peredaran darah, meredakan pegal, dan mengembalikan stamina.',
                'default_duration_minutes' => 60,
                'base_price' => 100000.00,
                'icon' => 'activity',
                'is_active' => true,
            ],
            [
                'name' => 'Pijat Refleksi Kaki & Relaksasi',
                'slug' => 'pijat-refleksi-kaki-relaksasi',
                'description' => 'Stimulasi titik saraf pada telapak kaki untuk menstimulasi fungsi organ dan meredakan stres kelelahan.',
                'default_duration_minutes' => 60,
                'base_price' => 90000.00,
                'icon' => 'footprints',
                'is_active' => true,
            ],
            [
                'name' => 'Terapi Pijat Cedera & Otot Sendi',
                'slug' => 'terapi-pijat-cedera-otot-sendi',
                'description' => 'Penanganan khusus terapis berpengalaman untuk keluhan salah urat, otot kaku, atau pasca aktivitas fisik berat.',
                'default_duration_minutes' => 90,
                'base_price' => 150000.00,
                'icon' => 'zap',
                'is_active' => true,
            ],
            [
                'name' => 'Terapi Akupresur & Titik Sakit',
                'slug' => 'terapi-akupresur-titik-sakit',
                'description' => 'Teknik penekanan titik meridian akupuntur tanpa jarum untuk melancarkan energi tubuh dan meredakan migrain.',
                'default_duration_minutes' => 60,
                'base_price' => 120000.00,
                'icon' => 'target',
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(['slug' => $service['slug']], $service);
        }

        // 4. Master Wilayah Layanan (Bandung Raya / Sekitar Kampus) (PBI 9 & 10)
        $areas = [
            ['city' => 'Bandung', 'district' => 'Dayeuhkolot', 'subdistrict' => 'Citeureup', 'postal_code' => '40257'],
            ['city' => 'Bandung', 'district' => 'Bojongsoang', 'subdistrict' => 'Lengkong', 'postal_code' => '40287'],
            ['city' => 'Bandung', 'district' => 'Buahbatu', 'subdistrict' => 'Margasari', 'postal_code' => '40286'],
            ['city' => 'Bandung', 'district' => 'Lengkong', 'subdistrict' => 'Malabar', 'postal_code' => '40262'],
            ['city' => 'Bandung', 'district' => 'Coblong', 'subdistrict' => 'Dago', 'postal_code' => '40135'],
            ['city' => 'Bandung', 'district' => 'Sukajadi', 'subdistrict' => 'Pasteur', 'postal_code' => '40161'],
        ];

        foreach ($areas as $area) {
            ServiceArea::updateOrCreate(
                ['city' => $area['city'], 'district' => $area['district']],
                $area
            );
        }

        // 5. [TAMBAHAN UNTUK PBI 3] Data Dummy Terapis Pending
        $therapistUser = User::firstOrCreate(
            ['email' => 'budi.therapist@gmail.com'],
            [
                'name' => 'Terapis Budi Santoso',
                'phone' => '088765432109',
                'role' => 'therapist',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        TherapistProfile::updateOrCreate(
            ['user_id' => $therapistUser->id],
            [
                'status' => 'pending', // Status pending agar muncul di halaman verifikasi
            ]
        );

        // 6. Terapis Ahmad siap dicari pelanggan: tarif layanan, wilayah, dan jadwal kerja (PBI 6, 8, 9, 10)
        $this->seedReadyTherapist($therapistAhmad->therapistProfile);

        // 7. Satu pesanan per status untuk Terapis Ahmad (kontrak hari 1 Sprint 2)
        $this->seedSampleOrders($therapistAhmad->therapistProfile);
    }

    /**
     * Lengkapi tarif, wilayah layanan, dan jam kerja terapis agar langsung tampil di pencarian.
     */
    private function seedReadyTherapist(TherapistProfile $profile): void
    {
        $services = Service::whereIn('slug', ['pijat-tradisional-kebugaran', 'pijat-refleksi-kaki-relaksasi'])->get();
        $profile->services()->sync($services->mapWithKeys(fn (Service $service) => [
            $service->id => [
                'price' => $service->base_price + 25000,
                'duration_minutes' => $service->default_duration_minutes,
                'is_offered' => true,
            ],
        ])->all());

        $areaFees = ['Coblong' => 10000, 'Dayeuhkolot' => 15000, 'Bojongsoang' => 15000];
        $areas = ServiceArea::whereIn('district', array_keys($areaFees))->get();
        $profile->serviceAreas()->sync($areas->mapWithKeys(fn (ServiceArea $area) => [
            $area->id => ['transport_fee' => $areaFees[$area->district]],
        ])->all());

        foreach (range(0, 6) as $dayOfWeek) {
            $profile->schedules()->updateOrCreate(
                ['day_of_week' => $dayOfWeek],
                ['start_time' => '08:00', 'end_time' => '17:00', 'is_day_off' => false],
            );
        }

        app(TimeSlotGenerator::class)->generate($profile, replaceAvailable: true);
    }

    /**
     * Satu pesanan per status untuk Terapis Ahmad, agar bisa didemokan.
     */
    private function seedSampleOrders(TherapistProfile $profile): void
    {
        $pelanggan = User::where('email', 'pelanggan.siti@pijatnetra.id')->firstOrFail();

        $layanan = $profile->services()->firstOrFail();
        $tarif = (int) $layanan->pivot->price;

        $area = $profile->serviceAreas()->firstOrFail();
        $transport = (int) $area->pivot->transport_fee;

        $states = ['pending', 'confirmed', 'arrived', 'inProgress', 'completed', 'cancelled'];

        // pakai slot yang sudah dibuat TimeSlotGenerator, satu slot per pesanan
        $slots = $profile->timeSlots()
            ->where('status', 'available')
            ->orderBy('slot_date')->orderBy('start_time')
            ->take(count($states))
            ->get();

        if ($slots->count() < count($states)) {
            throw new \RuntimeException('Slot tersedia kurang dari jumlah status pesanan contoh.');
        }

        foreach ($states as $i => $state) {
            $slot = $slots[$i];

            $factory = Order::factory()->{$state}()->denganTarif($tarif, $transport);

            if ($state !== 'cancelled') {
                $factory = $factory->dpPaid();
            }

            $atribut = [
                'customer_id' => $pelanggan->id,
                'therapist_profile_id' => $profile->id,
                'service_id' => $layanan->id,
                'time_slot_id' => $slot->id,
                'duration_minutes' => $layanan->pivot->duration_minutes,
                'service_address' => 'Jl. Contoh No. 1, '.$area->district.', '.$area->city,
            ];

            // PBI 24: tombol "Selesai" baru aktif setelah durasi pesanan habis, jadi sesi contoh dibuat sudah melewatinya.
            if ($state === 'inProgress') {
                $atribut['started_at'] = now()->subMinutes((int) $layanan->pivot->duration_minutes + 5);
            }

            // PBI 25: tombol "Lacak perjalanan terapis" langsung muncul di demo
            if ($state === 'confirmed') {
                $atribut['driver_tracking_url'] = 'https://maps.google.com/?q=-6.9175,107.6191';
            }

            $factory->create($atribut);

            // slot pesanan yang dibatalkan dibiarkan tersedia
            if ($state !== 'cancelled') {
                $slot->update(['status' => 'booked']);
            }
        }
    }
}
