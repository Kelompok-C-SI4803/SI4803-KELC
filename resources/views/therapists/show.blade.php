@extends('layouts.app')
@section('title', $therapist->user->name.' | PijatNetra')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/therapist-profile.css') }}">
@endpush

@section('content')
@php
    $initials = \Illuminate\Support\Str::of($therapist->user->name)
        ->explode(' ')->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp

<article aria-labelledby="nama-terapis">
    @if (session('error'))
        <div class="alert alert-danger" role="alert"><div>{{ session('error') }}</div></div>
    @endif

    <header class="page-head">
        <div class="tp-identity">
            <div class="tp-avatar" aria-hidden="true">{{ $initials }}</div>
            <div>
                <h1 id="nama-terapis">{{ $therapist->user->name }}</h1>
                <span class="badge badge-info">Terapis Tunanetra Bersertifikasi</span>
            </div>
        </div>
    </header>

    <dl class="stats-grid">
        <div class="stat-card">
            <dt>Rating rata-rata</dt>
            <dd>{{ number_format($therapist->average_rating, 1) }} / 5</dd>
            <span class="stat-note">({{ $therapist->total_reviews }} ulasan)</span>
        </div>
        <div class="stat-card">
            <dt>Total jam terapi</dt>
            <dd>{{ round(((int) $therapist->completed_minutes) / 60) }} jam</dd>
        </div>
        <div class="stat-card">
            <dt>Pengalaman</dt>
            <dd>{{ $therapist->years_of_experience }} tahun</dd>
        </div>
    </dl>

    <section aria-labelledby="tentang" class="card">
        <div class="card-head"><h2 class="card-title" id="tentang">Tentang Terapis</h2></div>
        <p class="tp-text">{{ $therapist->bio ?: 'Terapis belum menambahkan bio.' }}</p>
    </section>

    <section aria-labelledby="sertifikasi" class="card">
        <div class="card-head"><h2 class="card-title" id="sertifikasi">Sertifikasi</h2></div>
        @if ($therapist->documents->isNotEmpty())
            <ul class="tp-list">
                @foreach ($therapist->documents as $doc)
                    <li>{{ $doc->document_name }}</li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">Belum ada sertifikasi yang ditampilkan.</p>
        @endif
    </section>

    <section aria-labelledby="layanan" class="card">
        <div class="card-head"><h2 class="card-title" id="layanan">Layanan dan Tarif</h2></div>
        @if ($therapist->services->isNotEmpty())
            <div class="table-card">
                <div class="table-scroll">
                    <table class="data-table">
                        <caption class="sr-only">Daftar layanan, durasi, dan tarif</caption>
                        <thead>
                            <tr><th scope="col">Layanan</th><th scope="col">Durasi</th><th scope="col" class="num">Tarif</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($therapist->services as $service)
                                <tr>
                                    <th scope="row">{{ $service->name }}</th>
                                    <td>{{ $service->pivot->duration_minutes }} menit</td>
                                    <td class="num">Rp {{ number_format($service->pivot->price, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <p class="empty-state">Belum ada layanan yang ditawarkan.</p>
        @endif
    </section>

    <section aria-labelledby="wilayah" class="card">
        <div class="card-head"><h2 class="card-title" id="wilayah">Wilayah Jangkauan</h2></div>
        @if ($therapist->serviceAreas->isNotEmpty())
            <ul class="tp-list">
                @foreach ($therapist->serviceAreas as $area)
                    <li>{{ $area->district }}, {{ $area->city }}
                        @if ($area->pivot->transport_fee > 0)
                            (biaya transport Rp {{ number_format($area->pivot->transport_fee, 0, ',', '.') }})
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">Belum ada wilayah yang diatur.</p>
        @endif
    </section>

    <section aria-labelledby="ulasan" class="card">
        <div class="card-head"><h2 class="card-title" id="ulasan">Ulasan Pelanggan</h2></div>
        @forelse ($therapist->reviews as $review)
            <blockquote class="tp-review">
                <p class="tp-review-head"><span class="tp-stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $review->rating)) }}</span>{{ \Illuminate\Support\Str::before($review->customer->name, ' ') }} memberi {{ $review->rating }} dari 5 bintang</p>
                <p class="tp-review-body">{{ $review->comment }}</p>
            </blockquote>
        @empty
            <p class="empty-state">Belum ada ulasan.</p>
        @endforelse
    </section>

    <section id="jadwal" aria-labelledby="jadwal-judul" class="card tp-schedule">
        <div class="card-head"><h2 class="card-title" id="jadwal-judul">Jadwal Tersedia</h2></div>
        @php $bisaPesan = ! auth()->check() || auth()->user()->isCustomer(); @endphp
        @forelse ($availableSlotsByDate as $date => $slots)
            <div class="tp-day">
                <h3>{{ \Illuminate\Support\Carbon::parse($date)->locale('id')->isoFormat('dddd, D MMMM Y') }}</h3>
                <ul class="tp-slots">
                    @foreach ($slots as $slot)
                        <li class="tp-slot">
                            @if ($bisaPesan)
                                <a href="{{ route('orders.create', $slot) }}">{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</a>
                            @else
                                {{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="empty-state">Belum ada slot yang tersedia dalam 7 hari ke depan.</p>
        @endforelse
    </section>

    <div class="form-actions">
        <a href="#jadwal" class="btn btn-primary">Pesan Sekarang</a>
    </div>
</article>
@endsection
