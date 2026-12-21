@extends('layouts.app')

@section('title', 'Cari Terapis Tersedia')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>Cari Terapis Tersedia</h1>
        <p class="page-sub">Pilih tanggal, jam, dan wilayah untuk melihat terapis yang siap melayani.</p>
        <p class="page-sub"><a href="{{ route('therapists.search') }}">&larr; Cari terapis berdasarkan nama, layanan, harga, dan rating</a></p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('therapists.availability') }}" class="form-row">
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
    <div aria-live="polite">
        @if ($therapists->isNotEmpty())
            <h2 class="section-title">Terapis tersedia</h2>
            <ul class="result-list">
                @foreach ($therapists as $therapist)
                    <li class="card result-card">
                        <div>
                            <div class="card-title">{{ $therapist->user->name }}</div>
                            <div class="card-sub">
                                <x-star-rating :value="$therapist->average_rating" :count="$therapist->total_reviews" />
                            </div>
                        </div>
                        <div class="slot-options">
                            @foreach ($therapist->timeSlots as $slot)
                                <a class="btn btn-secondary btn-sm" href="{{ route('orders.create', $slot) }}"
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
                <h2 class="section-title">Rekomendasi slot terdekat</h2>
                <ul class="result-list">
                    @foreach ($recommendations as $slot)
                        <li class="card result-card">
                            <div>
                                <div class="card-title">{{ $slot->therapistProfile->user->name }}</div>
                                <div class="card-sub">{{ $slot->slot_date->locale('id')->translatedFormat('d M Y') }}</div>
                            </div>
                            <a class="btn btn-secondary btn-sm" href="{{ route('orders.create', $slot) }}"
                                aria-label="Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}, {{ $slot->slot_date->locale('id')->translatedFormat('d M Y') }}, dengan {{ $slot->therapistProfile->user->name }}">
                                Pilih {{ substr($slot->start_time, 0, 5) }} sampai {{ substr($slot->end_time, 0, 5) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="card-sub">Belum ada slot lain di wilayah ini.</p>
            @endif
        @endif
    </div>
@endif
@endsection
