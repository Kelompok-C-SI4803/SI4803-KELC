@extends('layouts.app')

@section('title', 'Ulasan Pelanggan')

@section('content')
    <h1>Ulasan pelanggan</h1>

    @if ($total > 0)
        <p>Rata-rata {{ number_format($average, 1, ',', '.') }} dari 5, berdasarkan {{ $total }} ulasan.</p>

        <ul style="list-style: none;">
            @foreach ($reviews as $review)
                <li class="auth-card" style="margin-top: 1rem;">
                    <h2>Rating {{ $review->rating }} dari 5</h2>
                    <p>{{ $review->comment ?: 'Tanpa komentar.' }}</p>
                    <p class="form-hint">{{ $review->created_at->format('d/m/Y') }}</p>
                </li>
            @endforeach
        </ul>

        <nav aria-label="Halaman ulasan" style="margin-top: 1rem;">
            @if ($reviews->previousPageUrl())
                <a class="btn btn-secondary" href="{{ $reviews->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($reviews->nextPageUrl())
                <a class="btn btn-secondary" href="{{ $reviews->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @else
        <p role="status">Belum ada ulasan.</p>
    @endif
@endsection
