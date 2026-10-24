<?php

namespace App\Http\Controllers;

use App\Http\Requests\TherapistSearchRequest;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TherapistProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

/**
 * PBI 6 — Pencarian & Penyaringan Terapis Multifaktor (pelanggan).
 */
class TherapistSearchController extends Controller
{
    private const PER_PAGE = 9;

    public function index(TherapistSearchRequest $request): View|RedirectResponse
    {
        // URL bersih: buang parameter kosong (mis. ?q=&min_price=) lewat redirect.
        $clean = $this->cleanQuery($request->query());
        if ($clean !== $request->query()) {
            return redirect()->route('therapists.search', $clean);
        }

        $filters = $request->validated();

        $therapists = $this->buildQuery($filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('therapists.search', [
            'therapists' => $therapists,
            'services' => Service::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'districts' => ServiceArea::where('is_active', true)->distinct()->orderBy('district')->pluck('district'),
            'sorts' => [
                '' => 'Rating tertinggi',
                'price_asc' => 'Harga terendah',
                'price_desc' => 'Harga tertinggi',
                'experience' => 'Pengalaman terlama',
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<TherapistProfile>
     */
    private function buildQuery(array $filters): Builder
    {
        $keyword = trim((string) ($filters['q'] ?? ''));
        $serviceIds = array_map('intval', $filters['services'] ?? []);
        $minPrice = $filters['min_price'] ?? null;
        $maxPrice = $filters['max_price'] ?? null;

        // Satu syarat layanan dipakai bersama oleh whereHas, withMin, dan eager load,
        // sehingga harga "mulai dari" di kartu selalu sesuai filter yang aktif.
        $serviceConstraint = function ($q) use ($serviceIds, $minPrice, $maxPrice) {
            $q->where('services.is_active', true)
                ->where('therapist_services.is_offered', true)
                ->when($serviceIds !== [], fn ($q) => $q->whereIn('services.id', $serviceIds))
                ->when($minPrice !== null, fn ($q) => $q->where('therapist_services.price', '>=', $minPrice))
                ->when($maxPrice !== null, fn ($q) => $q->where('therapist_services.price', '<=', $maxPrice));
        };

        $query = TherapistProfile::query()
            // Kriteria 3: hanya terapis yang sudah disetujui admin.
            ->where('therapist_profiles.status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->whereHas('services', $serviceConstraint)
            ->withMin(['services as min_price' => $serviceConstraint], 'therapist_services.price')
            ->with([
                'user:id,name,avatar',
                'services' => function ($q) use ($serviceConstraint) {
                    $serviceConstraint($q);
                    $q->orderBy('services.name');
                },
                'serviceAreas' => fn ($q) => $q->where('service_areas.is_active', true)->orderBy('service_areas.district'),
            ]);

        if ($keyword !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';

            $query->where(function (Builder $q) use ($like) {
                $q->whereHas('user', fn ($u) => $u->whereRaw("users.name like ? escape '!'", [$like]))
                    ->orWhereHas('services', fn ($s) => $s
                        ->where('therapist_services.is_offered', true)
                        ->whereRaw("services.name like ? escape '!'", [$like]));
            });
        }

        if (! empty($filters['district'])) {
            $query->whereHas('serviceAreas', fn ($q) => $q
                ->where('service_areas.is_active', true)
                ->where('service_areas.district', $filters['district']));
        }

        if (! empty($filters['min_rating'])) {
            $query->where('therapist_profiles.average_rating', '>=', (int) $filters['min_rating']);
        }

        if (! empty($filters['available_only'])) {
            $query->where('therapist_profiles.is_available', true);
        }

        match ($filters['sort'] ?? 'rating') {
            'price_asc' => $query->orderBy('min_price')->orderByDesc('therapist_profiles.average_rating'),
            'price_desc' => $query->orderByDesc('min_price')->orderByDesc('therapist_profiles.average_rating'),
            'experience' => $query->orderByDesc('therapist_profiles.years_of_experience'),
            default => $query->orderByDesc('therapist_profiles.average_rating')->orderByDesc('therapist_profiles.total_reviews'),
        };

        return $query->orderBy('therapist_profiles.id');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function cleanQuery(array $query): array
    {
        $clean = [];

        foreach ($query as $key => $value) {
            if (is_array($value)) {
                $value = array_values(array_filter($value, fn ($v) => $v !== null && $v !== ''));
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
