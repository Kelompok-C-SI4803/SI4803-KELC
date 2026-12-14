@extends('layouts.app')

@section('title', 'Cari Terapis')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/search.css') }}">
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Cari terapis pijat tunanetra</h1>
            <p class="page-sub"><a href="{{ route('therapists.availability') }}">Cari berdasarkan tanggal, jam, dan wilayah &rarr;</a></p>
        </div>
        <div class="text-tools" role="group" aria-label="Ukuran teks">
            <span aria-hidden="true">Ukuran teks:</span>
            <button type="button" class="btn btn-secondary btn-sm" data-font="down" aria-label="Perkecil teks">A−</button>
            <button type="button" class="btn btn-secondary btn-sm" data-font="reset" aria-label="Ukuran teks normal">A</button>
            <button type="button" class="btn btn-secondary btn-sm" data-font="up" aria-label="Perbesar teks">A+</button>
        </div>
    </div>

    <div class="search-layout">
        <x-therapist-filter :services="$services" :districts="$districts" :sorts="$sorts" />

        <section class="results" aria-labelledby="hasil">
            <h2 class="section-title results-title" id="hasil" tabindex="-1">Hasil pencarian</h2>
            <p role="status" aria-live="polite">
                @if ($therapists->total() > 0)
                    Ditemukan {{ $therapists->total() }} terapis. Menampilkan {{ $therapists->firstItem() }}–{{ $therapists->lastItem() }}.
                @else
                    Tidak ada terapis yang cocok.
                @endif
            </p>

            @if ($therapists->isEmpty())
                <div class="empty-state">
                    <p><strong>Belum ada terapis yang sesuai dengan filter Anda.</strong></p>
                    <p>Coba perluas rentang harga, turunkan rating minimum, atau kurangi pilihan layanan.</p>
                    <a class="btn btn-primary" href="{{ route('therapists.search') }}">Atur ulang filter</a>
                </div>
            @else
                <ul class="therapist-grid">
                    @foreach ($therapists as $therapist)
                        <li><x-therapist-card :therapist="$therapist" /></li>
                    @endforeach
                </ul>

                @if ($therapists->hasPages())
                    <nav class="pager" aria-label="Navigasi halaman hasil pencarian">
                        @if ($therapists->previousPageUrl())
                            <a class="btn btn-secondary btn-sm" href="{{ $therapists->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                        @else
                            <span class="pager-disabled" aria-disabled="true">Sebelumnya</span>
                        @endif

                        <span>Halaman {{ $therapists->currentPage() }} dari {{ $therapists->lastPage() }}</span>

                        @if ($therapists->nextPageUrl())
                            <a class="btn btn-secondary btn-sm" href="{{ $therapists->nextPageUrl() }}" rel="next">Berikutnya</a>
                        @else
                            <span class="pager-disabled" aria-disabled="true">Berikutnya</span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            var KEY = 'pijatnetra-font', root = document.documentElement, size = 100;
            try { size = parseInt(localStorage.getItem(KEY) || '100', 10) || 100; } catch (e) {}
            function apply(v) {
                size = Math.min(150, Math.max(90, v));
                root.style.fontSize = size + '%';
                try { localStorage.setItem(KEY, String(size)); } catch (e) {}
            }
            apply(size);
            document.querySelectorAll('[data-font]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var a = b.getAttribute('data-font');
                    apply(a === 'up' ? size + 10 : a === 'down' ? size - 10 : 100);
                });
            });
        })();
    </script>
@endsection