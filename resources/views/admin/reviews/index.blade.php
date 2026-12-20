@extends('layouts.admin')

@section('title', 'Moderasi Ulasan')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Moderasi Ulasan</h1>
            <p class="page-sub">Sembunyikan ulasan yang tidak pantas atau tampilkan kembali. Alasan wajib diisi dan tercatat di log audit.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong> periksa isian.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="form-card">
        <div class="form-group">
            <label for="tampil" class="form-label">Tampilan ulasan</label>
            <select id="tampil" name="tampil" class="form-control">
                <option value="">Semua</option>
                <option value="visible" @selected(request('tampil') === 'visible')>Tampil</option>
                <option value="hidden" @selected(request('tampil') === 'hidden')>Disembunyikan</option>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
        </div>
    </form>

    <div class="table-card admin-spaced">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Daftar ulasan</caption>
                <thead>
                    <tr>
                        <th scope="col">Pesanan</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Terapis</th>
                        <th scope="col">Rating</th>
                        <th scope="col">Ulasan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <th scope="row">{{ $review->order?->order_number ?? '-' }}</th>
                            <td>{{ $review->customer?->name ?? '-' }}</td>
                            <td>{{ $review->therapistProfile?->user?->name ?? '-' }}</td>
                            <td><x-star-rating :value="$review->rating" /></td>
                            <td>{{ $review->comment ?? '-' }}</td>
                            <td>
                                @if ($review->is_visible)
                                    <span class="badge badge-success">Tampil</span>
                                @else
                                    <span class="badge badge-neutral">Disembunyikan</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route($review->is_visible ? 'admin.reviews.hide' : 'admin.reviews.show', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label for="alasan-{{ $review->id }}" class="form-label">Alasan</label>
                                    <input type="text" id="alasan-{{ $review->id }}" name="reason" class="form-control" required minlength="5" maxlength="500">
                                    <button type="submit" class="btn {{ $review->is_visible ? 'btn-danger' : 'btn-primary' }} btn-sm" aria-label="{{ $review->is_visible ? 'Sembunyikan' : 'Tampilkan' }} ulasan pesanan {{ $review->order?->order_number }}">
                                        {{ $review->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada ulasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pager">
        @if ($reviews->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $reviews->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($reviews->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $reviews->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </div>
@endsection
