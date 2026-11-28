@extends('layouts.app')
@section('title', $therapist->user->name.' | PijatNetra')
@section('content')
@php
    $initials = \Illuminate\Support\Str::of($therapist->user->name)
        ->explode(' ')->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<style>
    .tp {
        --tp-black: #090d16;
        --tp-ink: #334155;
        --tp-muted: #475569;
        --tp-blue: #1d4ed8;
        --tp-blue-dark: #1e3a8a;
        --tp-blue-ice: #eff6ff;
        --tp-blue-subtle: #dbeafe;
        --tp-border: #e2e8f0;
        --tp-white: #ffffff;
        max-width: 960px;
        margin: 0 auto;
        padding: 2rem 0 4rem;
        color: var(--tp-black);
    }
    .tp * { box-sizing: border-box; }

    /* Hero */
    .tp-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.25rem;
        background: var(--tp-white);
        border: 2px solid var(--tp-black);
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 6px 6px 0 var(--tp-black);
    }
    .tp-avatar {
        width: 72px;
        height: 72px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--tp-blue);
        color: var(--tp-white);
        border: 2px solid var(--tp-black);
        font-size: 1.5rem;
        font-weight: 800;
    }
    .tp-title {
        font-size: 2rem;
        line-height: 1.2;
        font-weight: 800;
        letter-spacing: -0.02em;
    }
    .tp-badge {
        display: inline-block;
        margin-top: 0.4rem;
        padding: 0.2rem 0.7rem;
        border-radius: 999px;
        border: 1px solid var(--tp-blue-subtle);
        background: var(--tp-blue-ice);
        color: var(--tp-blue-dark);
        font-size: 0.8rem;
        font-weight: 700;
    }

    /* Statistik */
    .tp-stats {
        display: grid;
        gap: 0.75rem;
        grid-template-columns: repeat(3, 1fr);
        margin-top: 1.25rem;
    }
    .tp-stat {
        background: var(--tp-white);
        border: 2px solid var(--tp-border);
        border-radius: 10px;
        padding: 0.9rem 1rem;
    }
    .tp-stat dt {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--tp-muted);
    }
    .tp-stat dd {
        margin-top: 0.15rem;
        font-size: 1.4rem;
        font-weight: 800;
    }
    .tp-stat dd span {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--tp-muted);
    }

    /* Kartu bagian */
    .tp-section {
        margin-top: 1.25rem;
        background: var(--tp-white);
        border: 2px solid var(--tp-border);
        border-radius: 12px;
        padding: 1.5rem;
    }
    .tp-section h2 {
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        padding-bottom: 0.6rem;
        margin-bottom: 0.9rem;
        border-bottom: 2px solid var(--tp-border);
    }
    .tp-section p { color: var(--tp-ink); line-height: 1.7; }
    .tp-list { list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
    .tp-list li {
        padding: 0.6rem 0.9rem;
        background: #f8fafc;
        border: 1px solid var(--tp-border);
        border-left: 4px solid var(--tp-blue);
        border-radius: 6px;
        color: var(--tp-ink);
    }
    .tp-empty {
        padding: 0.9rem 1rem;
        border: 2px dashed var(--tp-border);
        border-radius: 8px;
        color: var(--tp-muted);
    }
    .tp-list li.tp-empty { border-left: 2px dashed var(--tp-border); background: transparent; }

    /* Tabel layanan */
    .tp-table-wrap { overflow-x: auto; border: 2px solid var(--tp-black); border-radius: 8px; }
    .tp-table { width: 100%; border-collapse: collapse; text-align: left; }
    .tp-table thead { background: var(--tp-black); color: var(--tp-white); }
    .tp-table th, .tp-table td { padding: 0.75rem 1rem; }
    .tp-table tbody tr + tr { border-top: 1px solid var(--tp-border); }
    .tp-table tbody tr:nth-child(even) { background: #f8fafc; }

    /* Ulasan */
    .tp-review {
        margin-top: 0.75rem;
        padding: 1rem 1.1rem;
        background: #f8fafc;
        border: 1px solid var(--tp-border);
        border-left: 4px solid var(--tp-blue);
        border-radius: 8px;
    }
    .tp-review:first-of-type { margin-top: 0; }
    .tp-review-head { font-weight: 700; }
    .tp-stars { color: var(--tp-blue); letter-spacing: 0.1em; margin-right: 0.35rem; }

    /* Jadwal */
    .tp-schedule {
        scroll-margin-top: 6rem;
        border-color: var(--tp-blue);
        background: var(--tp-blue-ice);
    }
    .tp-schedule h2 { border-bottom-color: var(--tp-blue-subtle); }
    .tp-day {
        margin-top: 0.75rem;
        background: var(--tp-white);
        border: 2px solid var(--tp-blue-subtle);
        border-radius: 10px;
        padding: 1rem 1.1rem;
    }
    .tp-day:first-of-type { margin-top: 0; }
    .tp-day h3 { font-size: 1.05rem; font-weight: 800; }
    .tp-slots { list-style: none; display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 0.7rem; }
    .tp-slot {
        padding: 0.45rem 0.95rem;
        background: var(--tp-white);
        border: 2px solid var(--tp-blue);
        border-radius: 999px;
        color: var(--tp-blue-dark);
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .tp-slot a { display: block; margin: -0.45rem -0.95rem; padding: 0.45rem 0.95rem; border-radius: 999px; color: inherit; text-decoration: none; }
    .tp-slot:hover { background: var(--tp-blue-subtle); }
    .tp-slot a:focus-visible { outline: 4px solid var(--tp-black); outline-offset: 4px; }

    /* Tombol */
    .tp-cta {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-top: 1.75rem;
        padding: 0.9rem 2rem;
        background: var(--tp-blue);
        color: var(--tp-white);
        border: 2px solid var(--tp-black);
        border-radius: 8px;
        box-shadow: 4px 4px 0 var(--tp-black);
        font-size: 1.05rem;
        font-weight: 800;
        text-decoration: none;
        transition: background 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .tp-cta:hover { background: var(--tp-blue-dark); transform: translate(2px, 2px); box-shadow: 2px 2px 0 var(--tp-black); }
    .tp-cta:focus-visible { outline: 4px solid var(--tp-black); outline-offset: 3px; }

    @media (max-width: 640px) {
        .tp-stats { grid-template-columns: 1fr; }
        .tp-title { font-size: 1.6rem; }
        .tp-cta { width: 100%; }
    }
</style>

<article class="tp" aria-labelledby="nama-terapis">
        @if (session('error'))
        <div role="alert" style="margin-bottom:1rem;padding:1rem 1.1rem;border:2px solid #b91c1c;border-radius:8px;background:#fef2f2;color:#7f1d1d;font-weight:700;">{{ session('error') }}</div>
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
                <caption class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;">Daftar layanan, durasi, dan tarif</caption>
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
                <p style="margin-top:0.3rem;">{{ $review->comment }}</p>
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
