@extends('layouts.app')
@section('title', $therapist->user->name.' | PijatNetra')
@section('content')
<article aria-labelledby="nama-terapis">
    <h1 id="nama-terapis" class="text-3xl font-bold">{{ $therapist->user->name }}</h1>

    <dl class="mt-4 grid gap-3 sm:grid-cols-3">
        <div class="border-2 border-gray-900 bg-white p-3">
            <dt class="text-sm">Rating rata-rata</dt>
            <dd class="text-xl font-bold">{{ number_format($therapist->average_rating, 1) }} / 5
                <span class="text-sm font-normal">({{ $therapist->total_reviews }} ulasan)</span></dd>
        </div>
        <div class="border-2 border-gray-900 bg-white p-3">
            <dt class="text-sm">Total jam terapi</dt>
            <dd class="text-xl font-bold">{{ round(((int) $therapist->completed_minutes) / 60) }} jam</dd>
        </div>
        <div class="border-2 border-gray-900 bg-white p-3">
            <dt class="text-sm">Pengalaman</dt>
            <dd class="text-xl font-bold">{{ $therapist->years_of_experience }} tahun</dd>
        </div>
    </dl>

    <section aria-labelledby="tentang" class="mt-6">
        <h2 id="tentang" class="text-xl font-semibold">Tentang Terapis</h2>
        <p class="mt-2">{{ $therapist->bio ?: 'Terapis belum menambahkan bio.' }}</p>
    </section>

    <section aria-labelledby="sertifikasi" class="mt-6">
        <h2 id="sertifikasi" class="text-xl font-semibold">Sertifikasi</h2>
        <ul class="mt-2 list-disc pl-5">
            @forelse ($therapist->documents as $doc)
                <li>{{ $doc->document_name }}</li>
            @empty
                <li class="list-none">Belum ada sertifikasi yang ditampilkan.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="layanan" class="mt-6">
        <h2 id="layanan" class="text-xl font-semibold">Layanan dan Tarif</h2>
        <table class="mt-2 w-full border-2 border-gray-900 bg-white text-left">
            <caption class="sr-only">Daftar layanan, durasi, dan tarif</caption>
            <thead class="bg-gray-900 text-white">
                <tr><th scope="col" class="p-2">Layanan</th><th scope="col" class="p-2">Durasi</th><th scope="col" class="p-2">Tarif</th></tr>
            </thead>
            <tbody>
                @forelse ($therapist->services as $service)
                    <tr class="border-t-2 border-gray-900">
                        <th scope="row" class="p-2 font-medium">{{ $service->name }}</th>
                        <td class="p-2">{{ $service->pivot->duration_minutes }} menit</td>
                        <td class="p-2">Rp {{ number_format($service->pivot->price, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-2">Belum ada layanan yang ditawarkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section aria-labelledby="wilayah" class="mt-6">
        <h2 id="wilayah" class="text-xl font-semibold">Wilayah Jangkauan</h2>
        <ul class="mt-2 list-disc pl-5">
            @forelse ($therapist->serviceAreas as $area)
                <li>{{ $area->district }}, {{ $area->city }}
                    @if ($area->pivot->transport_fee > 0)
                        (biaya transport Rp {{ number_format($area->pivot->transport_fee, 0, ',', '.') }})
                    @endif
                </li>
            @empty
                <li class="list-none">Belum ada wilayah yang diatur.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="ulasan" class="mt-6">
        <h2 id="ulasan" class="text-xl font-semibold">Ulasan Pelanggan</h2>
        @forelse ($therapist->reviews as $review)
            <blockquote class="mt-3 border-2 border-gray-900 bg-white p-3">
                <p class="font-semibold">{{ \Illuminate\Support\Str::before($review->customer->name, ' ') }} memberi {{ $review->rating }} dari 5 bintang</p>
                <p class="mt-1">{{ $review->comment }}</p>
            </blockquote>
        @empty
            <p class="mt-2">Belum ada ulasan.</p>
        @endforelse
    </section>

    {{-- TODO: ganti href ke route pemilihan slot jadwal setelah PBI 8/10 selesai --}}
    <a href="#jadwal" class="mt-8 inline-block border-2 border-blue-900 bg-blue-700 px-6 py-3 font-semibold text-white focus-visible:outline-4 focus-visible:outline-offset-2 focus-visible:outline-gray-900">Pesan Sekarang</a>
</article>
@endsection
