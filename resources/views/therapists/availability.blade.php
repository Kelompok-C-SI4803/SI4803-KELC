@extends('layouts.app')

@section('title', 'Cari Terapis Tersedia')

@section('styles')
<style>
    .search-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr) auto;
        gap: 1rem;
        align-items: end;
    }
    .search-grid .form-group { margin-bottom: 0; }
    .result-section { margin-top: 2rem; }
    .result-section h2 {
        font-size: 1.25rem;
        font-weight: 800;
        margin-bottom: 1rem;
    }
    .result-list {
        list-style: none;
        display: grid;
        gap: 0.75rem;
    }
    .result-card {
        background: var(--color-white);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 1.1rem 1.25rem;
        box-shadow: var(--shadow-sm);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .result-name { font-weight: 700; font-size: 1.05rem; }
    .result-meta { color: var(--color-text-muted); font-size: 0.875rem; }
    .slot-chip {
        display: inline-block;
        background: var(--color-blue-ice);
        color: var(--color-blue-dark);
        border: 1px solid var(--color-blue-subtle);
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 700;
    }
    a.slot-chip { margin: 0.2rem; padding: 0.5rem 0.9rem; }
    a.slot-chip:hover { background: var(--color-blue-subtle); }
    a.slot-chip:focus-visible { outline: 3px solid var(--color-black); outline-offset: 2px; }
    @media (max-width: 768px) {
        .search-grid { grid-template-columns: 1fr; }
    }
</style>
@endsection

@section('content')
<div class="auth-header">
    <h1>Cari Terapis Tersedia</h1>
    <p>Pilih tanggal, jam, dan wilayah untuk melihat terapis yang siap melayani.</p>
    <p><a href="{{ route('therapists.search') }}">&larr; Cari terapis berdasarkan nama, layanan, harga, dan rating</a></p>
</div>

<div class="auth-card">
    <form method="GET" action="{{ route('therapists.availability') }}" class="search-grid">
        <div class="form-group">
            <label class="form-label" for="date">Tanggal</label>
            <input type="date" id="date" name="date"
                   class="form-control @error('date') is-invalid @enderror"
                   value="{{ request('date') }}" min="{{ today()->toDateString() }}" required>
            @error('date') <p class="invalid-feedback">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="time">Jam</label>
            <input type="time" id="time" name="time"
                   class="form-control @error('time') is-invalid @enderror"
                   value="{{ request('time') }}" required>
            @error('time') <p class="invalid-feedback">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="service_area_id">Wilayah</label>
            <select id="service_area_id" name="service_area_id"
                    class="form-control @error('service_area_id') is-invalid @enderror" required>
                <option value="">Pilih wilayah</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected(request('service_area_id', auth()->user()?->saved_service_area_id) == $area->id)>
                        {{ $area->subdistrict }}, {{ $area->district }}, {{ $area->city }}
                    </option>
                @endforeach
            </select>
            @error('service_area_id') <p class="invalid-feedback">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-primary">Cari</button>
    </form>
</div>

@if ($searched)
    <div class="result-section" aria-live="polite">
        @if ($therapists->isNotEmpty())
            <h2>Terapis tersedia</h2>
            <ul class="result-list">
                @foreach ($therapists as $therapist)
                    <li class="result-card">
                        <div>
                            <div class="result-name">{{ $therapist->user->name }}</div>
                            <div class="result-meta">
                                Rating {{ $therapist->average_rating }} · {{ $therapist->total_reviews }} ulasan
                            </div>
                        </div>
                        <div>
                            @foreach ($therapist->timeSlots as $slot)
                                <a class="slot-chip" href="{{ route('orders.create', $slot) }}"
                                   aria-label="Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}, {{ $slot->slot_date->locale('id')->translatedFormat('d M Y') }}, dengan {{ $therapist->user->name }}">
                                    Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}
                                </a>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="alert alert-status" role="status">
                <div>Tidak ada terapis tersedia pada waktu tersebut.</div>
            </div>

            @if ($recommendations->isNotEmpty())
                <h2>Rekomendasi slot terdekat</h2>
                <ul class="result-list">
                    @foreach ($recommendations as $slot)
                        <li class="result-card">
                            <div>
                                <div class="result-name">{{ $slot->therapistProfile->user->name }}</div>
                                <div class="result-meta">{{ $slot->slot_date->locale('id')->translatedFormat('d M Y') }}</div>
                            </div>
                                <a class="slot-chip" href="{{ route('orders.create', $slot) }}"
                                aria-label="Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}, {{ $slot->slot_date->locale('id')->translatedFormat('d M Y') }}, dengan {{ $slot->therapistProfile->user->name }}">
                                Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="result-meta">Belum ada slot lain di wilayah ini.</p>
            @endif
        @endif
    </div>
@endif
@endsection
