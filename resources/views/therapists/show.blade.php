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

<article class="tp" aria-labelledby="nama-terapis">
    @if (session('error'))
        <div role="alert" class="tp-alert">{{ session('error') }}</div>
    @endif
    <header class="tp-hero">
        <div class="tp-avatar" aria-hidden="true">{{ $initials }}</div>
        <div>
            <h1 id="nama-terapis" class="tp-title">{{ $therapist->user->name }}</h1>
            <span class="tp-badge">Terapis Tunanetra Bersertifikasi</span>
        </div>
    </header>

    <dl class="tp-stats">
        <div class="tp-stat">
            <dt>Rating rata-rata</dt>
            <dd>{{ number_format($therapist->average_rating, 1) }} / 5
                <span>({{ $therapist->total_reviews }} ulasan)</span></dd>
        </div>
        <div class="tp-stat">
            <dt>Total jam terapi</dt>
            <dd>{{ round(((int) $therapist->completed_minutes) / 60) }} jam</dd>
        </div>
        <div class="tp-stat">
            <dt>Pengalaman</dt>
            <dd>{{ $therapist->years_of_experience }} tahun</dd>
        </div>
    </dl>

    <section aria-labelledby="tentang" class="tp-section">
        <h2 id="tentang">Tentang Terapis</h2>
        <p>{{ $therapist->bio ?: 'Terapis belum menambahkan bio.' }}</p>
    </section>

    <section aria-labelledby="sertifikasi" class="tp-section">
        <h2 id="sertifikasi">Sertifikasi</h2>
        <ul class="tp-list">
            @forelse ($therapist->documents as $doc)
                <li>{{ $doc->document_name }}</li>
            @empty
                <li class="tp-empty">Belum ada sertifikasi yang ditampilkan.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="layanan" class="tp-section">
        <h2 id="layanan">Layanan dan Tarif</h2>
        <div class="tp-table-wrap">
            <table class="tp-table">
                <caption class="sr-only">Daftar layanan, durasi, dan tarif</caption>
                <thead>
                    <tr><th scope="col">Layanan</th><th scope="col">Durasi</th><th scope="col">Tarif</th></tr>
                </thead>
                <tbody>
                    @forelse ($therapist->services as $service)
                        <tr>
                            <th scope="row">{{ $service->name }}</th>
                            <td>{{ $service->pivot->duration_minutes }} menit</td>
                            <td>Rp {{ number_format($service->pivot->price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Belum ada layanan yang ditawarkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="wilayah" class="tp-section">
        <h2 id="wilayah">Wilayah Jangkauan</h2>
        <ul class="tp-list">
            @forelse ($therapist->serviceAreas as $area)
                <li>{{ $area->district }}, {{ $area->city }}
                    @if ($area->pivot->transport_fee > 0)
                        (biaya transport Rp {{ number_format($area->pivot->transport_fee, 0, ',', '.') }})
                    @endif
                </li>
            @empty
                <li class="tp-empty">Belum ada wilayah yang diatur.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="ulasan" class="tp-section">
        <h2 id="ulasan">Ulasan Pelanggan</h2>
        @forelse ($therapist->reviews as $review)
            <blockquote class="tp-review">
                <p class="tp-review-head"><span class="tp-stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $review->rating)) }}</span>{{ \Illuminate\Support\Str::before($review->customer->name, ' ') }} memberi {{ $review->rating }} dari 5 bintang</p>
                <p class="tp-review-body">{{ $review->comment }}</p>
            </blockquote>
        @empty
            <p class="tp-empty">Belum ada ulasan.</p>
        @endforelse
    </section>

    <section id="jadwal" aria-labelledby="jadwal-judul" class="tp-section tp-schedule">
        <h2 id="jadwal-judul">Jadwal Tersedia</h2>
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
            <p class="tp-empty">Belum ada slot yang tersedia dalam 7 hari ke depan.</p>
        @endforelse
    </section>

    <a href="#jadwal" class="tp-cta">Pesan Sekarang</a>
</article>
@endsection
