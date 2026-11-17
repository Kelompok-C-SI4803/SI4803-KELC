<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PBI 6 — Pencarian & Penyaringan Terapis Multifaktor.
 */
class TherapistSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan@example.test',
            'role' => 'customer',
            'password' => 'password123',
            'is_active' => true,
        ]);
    }

    private function service(string $name): Service
    {
        return Service::firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'base_price' => 50000, 'default_duration_minutes' => 60, 'is_active' => true],
        );
    }

    private function area(string $district): ServiceArea
    {
        return ServiceArea::firstOrCreate(
            ['city' => 'Bandung', 'district' => $district],
            ['is_active' => true],
        );
    }

    /**
     * @param  array<string, int>  $services  nama layanan => harga
     * @param  array<int, string>  $districts
     * @param  array<string, mixed>  $profile
     */
    private function therapist(string $name, array $services = ['Pijat Umum' => 100000], array $districts = ['Coblong'], array $profile = [], array $user = []): TherapistProfile
    {
        $account = User::create(array_merge([
            'name' => $name,
            'email' => Str::slug($name).'@example.test',
            'role' => 'therapist',
            'password' => 'password123',
            'is_active' => true,
        ], $user));

        $therapist = TherapistProfile::create(array_merge([
            'user_id' => $account->id,
            'status' => 'approved',
            'average_rating' => 4.0,
            'total_reviews' => 5,
            'years_of_experience' => 3,
            'is_available' => true,
        ], $profile));

        foreach ($services as $serviceName => $price) {
            $therapist->services()->attach($this->service($serviceName)->id, [
                'price' => $price,
                'duration_minutes' => 60,
                'is_offered' => true,
            ]);
        }

        foreach ($districts as $district) {
            $therapist->serviceAreas()->attach($this->area($district)->id, ['transport_fee' => 0]);
        }

        return $therapist;
    }

    private function search(array $query = [])
    {
        return $this->actingAs($this->customer)->get(route('therapists.search', $query));
    }

    // ---- Akses (33-B) -------------------------------------------------

    public function test_guest_cannot_open_search_page(): void
    {
        $response = $this->get(route('therapists.search'));

        if (Route::has('login')) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertStatus(401);
        }
    }

    public function test_admin_and_therapist_cannot_open_customer_search_page(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a@example.test', 'role' => 'admin', 'password' => 'password123', 'is_active' => true]);
        $therapist = User::create(['name' => 'Terapis', 'email' => 't@example.test', 'role' => 'therapist', 'password' => 'password123', 'is_active' => true]);

        $this->actingAs($admin)->get(route('therapists.search'))->assertForbidden();
        $this->actingAs($therapist)->get(route('therapists.search'))->assertForbidden();
    }

    public function test_customer_can_open_search_page(): void
    {
        $this->search()->assertOk()->assertSee('Cari terapis pijat tunanetra');
    }

    // ---- Kriteria 3: hanya approved ----------------------------------

    public function test_only_approved_therapists_are_listed(): void
    {
        $this->therapist('Terapis Disetujui');
        $this->therapist('Terapis Menunggu', profile: ['status' => 'pending']);
        $this->therapist('Terapis Ditolak', profile: ['status' => 'rejected']);

        $this->search()
            ->assertSee('Terapis Disetujui')
            ->assertDontSee('Terapis Menunggu')
            ->assertDontSee('Terapis Ditolak');
    }

    public function test_inactive_user_accounts_are_hidden(): void
    {
        $this->therapist('Terapis Aktif');
        $this->therapist('Terapis Nonaktif', user: ['is_active' => false]);

        $this->search()->assertSee('Terapis Aktif')->assertDontSee('Terapis Nonaktif');
    }

    public function test_therapist_without_offered_service_is_hidden(): void
    {
        $this->therapist('Terapis Tanpa Layanan', services: []);

        $this->search()->assertDontSee('Terapis Tanpa Layanan');
    }

    // ---- Kriteria 1: kata kunci --------------------------------------

    public function test_keyword_matches_therapist_name(): void
    {
        $this->therapist('Budi Santoso');
        $this->therapist('Citra Lestari');

        $this->search(['q' => 'budi'])->assertSee('Budi Santoso')->assertDontSee('Citra Lestari');
    }

    public function test_keyword_matches_service_specialization(): void
    {
        $this->therapist('Terapis Refleksi', services: ['Pijat Refleksi' => 90000]);
        $this->therapist('Terapis Akupresur', services: ['Akupresur' => 120000]);

        $this->search(['q' => 'refleksi'])->assertSee('Terapis Refleksi')->assertDontSee('Terapis Akupresur');
    }

    public function test_keyword_wildcards_are_treated_literally(): void
    {
        $this->therapist('Terapis Satu');

        $this->search(['q' => '%'])->assertDontSee('Terapis Satu');
    }

    // ---- Kriteria 2: filter ------------------------------------------

    public function test_filter_by_service_checkbox(): void
    {
        $this->therapist('Terapis Refleksi', services: ['Pijat Refleksi' => 90000]);
        $this->therapist('Terapis Cedera', services: ['Terapi Cedera' => 150000]);
        $refleksi = $this->service('Pijat Refleksi');

        $this->search(['services' => [$refleksi->id]])
            ->assertSee('Terapis Refleksi')
            ->assertDontSee('Terapis Cedera');
    }

    public function test_filter_by_district(): void
    {
        $this->therapist('Terapis Dago', districts: ['Coblong']);
        $this->therapist('Terapis Buahbatu', districts: ['Buahbatu']);

        $this->search(['district' => 'Coblong'])
            ->assertSee('Terapis Dago')
            ->assertDontSee('Terapis Buahbatu');
    }

    public function test_filter_by_price_range(): void
    {
        $this->therapist('Terapis Murah', services: ['Pijat Umum' => 80000]);
        $this->therapist('Terapis Sedang', services: ['Pijat Umum' => 120000]);
        $this->therapist('Terapis Mahal', services: ['Pijat Umum' => 250000]);

        $this->search(['min_price' => 100000, 'max_price' => 200000])
            ->assertSee('Terapis Sedang')
            ->assertDontSee('Terapis Murah')
            ->assertDontSee('Terapis Mahal');
    }

    public function test_price_range_only_considers_selected_services(): void
    {
        $this->therapist('Terapis Campuran', services: ['Pijat Refleksi' => 300000, 'Akupresur' => 90000]);
        $refleksi = $this->service('Pijat Refleksi');

        // Akupresur-nya murah, tetapi layanan yang dipilih (refleksi) di luar rentang harga.
        $this->search(['services' => [$refleksi->id], 'max_price' => 100000])
            ->assertDontSee('Terapis Campuran');
    }

    public function test_card_shows_lowest_price_inside_active_filter(): void
    {
        $this->therapist('Terapis Campuran', services: ['Pijat Refleksi' => 300000, 'Akupresur' => 90000]);

        $this->search(['min_price' => 200000])->assertSee('Rp 300.000')->assertDontSee('Rp 90.000');
    }

    public function test_filter_by_minimum_rating(): void
    {
        $this->therapist('Terapis Bintang Lima', profile: ['average_rating' => 4.8]);
        $this->therapist('Terapis Bintang Tiga', profile: ['average_rating' => 3.2]);

        $this->search(['min_rating' => 4])
            ->assertSee('Terapis Bintang Lima')
            ->assertDontSee('Terapis Bintang Tiga');
    }

    public function test_filter_by_availability(): void
    {
        $this->therapist('Terapis Tersedia', profile: ['is_available' => true]);
        $this->therapist('Terapis Penuh', profile: ['is_available' => false]);

        $this->search(['available_only' => 1])
            ->assertSee('Terapis Tersedia')
            ->assertDontSee('Terapis Penuh');
    }

    public function test_filters_combine_with_and_logic(): void
    {
        $this->therapist('Terapis Cocok', services: ['Pijat Refleksi' => 100000], districts: ['Coblong'], profile: ['average_rating' => 4.5]);
        $this->therapist('Terapis Beda Wilayah', services: ['Pijat Refleksi' => 100000], districts: ['Buahbatu'], profile: ['average_rating' => 4.5]);
        $this->therapist('Terapis Rating Rendah', services: ['Pijat Refleksi' => 100000], districts: ['Coblong'], profile: ['average_rating' => 2.0]);

        $this->search(['q' => 'refleksi', 'district' => 'Coblong', 'min_rating' => 4])
            ->assertSee('Terapis Cocok')
            ->assertDontSee('Terapis Beda Wilayah')
            ->assertDontSee('Terapis Rating Rendah');
    }

    // ---- Urutan -------------------------------------------------------

    public function test_default_sort_is_highest_rating_first(): void
    {
        $this->therapist('Terapis Rendah', profile: ['average_rating' => 3.0]);
        $this->therapist('Terapis Tinggi', profile: ['average_rating' => 4.9]);

        $this->search()->assertSeeInOrder(['Terapis Tinggi', 'Terapis Rendah']);
    }

    public function test_sort_by_lowest_price(): void
    {
        $this->therapist('Terapis Mahal', services: ['Pijat Umum' => 200000]);
        $this->therapist('Terapis Murah', services: ['Pijat Umum' => 70000]);

        $this->search(['sort' => 'price_asc'])->assertSeeInOrder(['Terapis Murah', 'Terapis Mahal']);
        $this->search(['sort' => 'price_desc'])->assertSeeInOrder(['Terapis Mahal', 'Terapis Murah']);
    }

    // ---- Validasi, URL bersih, paginasi, empty state -----------------

    public function test_invalid_input_is_rejected_with_errors(): void
    {
        $this->therapist('Terapis Satu');

        $this->actingAs($this->customer)
            ->from(route('therapists.search'))
            ->get(route('therapists.search', ['min_price' => 200000, 'max_price' => 100000, 'min_rating' => 9]))
            ->assertRedirect(route('therapists.search'))
            ->assertSessionHasErrors(['max_price', 'min_rating']);
    }

    public function test_empty_query_parameters_are_stripped_by_redirect(): void
    {
        $this->actingAs($this->customer)
            ->get('/terapis?q=&district=&min_price=&min_rating=4&sort=')
            ->assertRedirect(route('therapists.search', ['min_rating' => 4]));
    }

    public function test_results_are_paginated_and_keep_filters_in_links(): void
    {
        foreach (range(1, 10) as $i) {
            $this->therapist("Terapis Nomor {$i}", profile: ['average_rating' => 4.0]);
        }

        $response = $this->search(['min_rating' => 3])->assertOk();
        $paginator = $response->viewData('therapists');

        $this->assertSame(10, $paginator->total());
        $this->assertCount(9, $paginator->items());
        $this->assertStringContainsString('min_rating=3', $paginator->nextPageUrl());
        $this->assertStringContainsString('page=2', $paginator->nextPageUrl());

        $this->search(['min_rating' => 3, 'page' => 2])->assertOk();
    }

    public function test_empty_state_is_shown_when_nothing_matches(): void
    {
        $this->therapist('Terapis Satu');

        $this->search(['q' => 'tidak-ada-yang-cocok'])
            ->assertOk()
            ->assertSee('Belum ada terapis yang sesuai dengan filter Anda.');
    }
}
