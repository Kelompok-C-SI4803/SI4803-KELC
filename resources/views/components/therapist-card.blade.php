@props(['therapist'])

@php
    $name = $therapist->user->name;
    $rating = number_format((float) $therapist->average_rating, 1, ',', '.');
    $districts = $therapist->serviceAreas->pluck('district')->unique()->implode(', ');
    $profileUrl = \Illuminate\Support\Facades\Route::has('therapists.show')
        ? route('therapists.show', $therapist->id)
        : null;
@endphp

<article class="card therapist-card" aria-labelledby="terapis-{{ $therapist->id }}">
    <header class="card-head">
        <h3 class="card-title" id="terapis-{{ $therapist->id }}">{{ $name }}</h3>
        <span class="badge {{ $therapist->is_available ? 'badge-success' : 'badge-neutral' }}">
            {{ $therapist->is_available ? 'Menerima pesanan' : 'Sedang penuh' }}
        </span>
    </header>

    <dl class="kv">
        <dt>Rating</dt>
        <dd>
            @if ($therapist->total_reviews > 0)
                <span aria-hidden="true">★</span> {{ $rating }} dari 5 ({{ $therapist->total_reviews }} ulasan)
            @else
                Belum ada ulasan
            @endif
        </dd>
        <dt>Pengalaman</dt>
        <dd>{{ $therapist->years_of_experience }} tahun</dd>
        <dt>Wilayah</dt>
        <dd>{{ $districts !== '' ? $districts : 'Belum diatur' }}</dd>
        <dt>Mulai dari</dt>
        <dd class="therapist-price">Rp {{ number_format((float) $therapist->min_price, 0, ',', '.') }}</dd>
    </dl>

    <p class="therapist-services-label" id="layanan-{{ $therapist->id }}">Layanan</p>
    <ul class="therapist-services" aria-labelledby="layanan-{{ $therapist->id }}">
        @foreach ($therapist->services as $service)
            <li>{{ $service->name }} — Rp {{ number_format((float) $service->pivot->price, 0, ',', '.') }}</li>
        @endforeach
    </ul>

    @if ($profileUrl)
        <div class="card-actions">
            <a class="btn btn-primary btn-sm" href="{{ $profileUrl }}" aria-label="Lihat profil lengkap {{ $name }}">Lihat profil</a>
        </div>
    @endif
</article>