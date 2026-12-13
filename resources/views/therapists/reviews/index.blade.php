@extends('layouts.app')

@section('title', 'Ulasan Pelanggan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ulasan pelanggan</h1>
            @if ($total > 0)
                <p class="page-sub">Rata-rata {{ number_format($average, 1, ',', '.') }} dari 5, berdasarkan {{ $total }} ulasan.</p>
            @endif
        </div>
    </div>

    @if ($total > 0)
        @foreach ($reviews as $review)
            <article class="card">
                <div class="card-head">
                    <h2 class="card-title">Rating {{ $review->rating }} dari 5</h2>
                    <span class="card-sub">{{ $review->created_at->format('d/m/Y') }}</span>
                </div>
                <p>{{ $review->comment ?: 'Tanpa komentar.' }}</p>
            </article>
        @endforeach

        <nav class="pager" aria-label="Halaman ulasan">
            @if ($reviews->previousPageUrl())
                <a class="btn btn-secondary" href="{{ $reviews->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($reviews->nextPageUrl())
                <a class="btn btn-secondary" href="{{ $reviews->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @else
        <div class="empty-state">
            <p role="status">Belum ada ulasan.</p>
        </div>
    @endif
@endsection