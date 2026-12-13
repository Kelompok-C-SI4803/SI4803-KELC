@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Notifikasi</h1>
            <p class="page-sub">Pesanan baru, pembatalan, dan pengingat H-1. Notifikasi ditandai terbaca saat halaman ini dibuka.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('therapist.orders.index') }}">Ke Pesanan Masuk</a>
    </div>

    @if ($notifications->isEmpty())
        <div class="empty-state">
            <p>Belum ada notifikasi.</p>
        </div>
    @else
        @foreach ($notifications as $notification)
            @php($isNew = in_array($notification->id, $unreadIds, true))
            <article class="card">
                <div class="card-head">
                    <small class="card-sub"><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></small>
                    @if ($isNew)
                        <span class="badge badge-info">Baru</span>
                    @endif
                </div>
                <p>{{ $notification->data['message'] ?? '' }}</p>
            </article>
        @endforeach
    @endif
@endsection