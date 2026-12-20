@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Notifikasi</h1>
            <p class="page-sub">Pesanan baru, pembatalan, dan pengingat H-1. Klik notifikasi untuk membuka pesanannya; notifikasi ditandai terbaca saat diklik.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('therapist.orders.index') }}">Ke Pesanan Masuk</a>
    </div>

    @if ($notifications->isEmpty())
        <div class="empty-state">
            <p>Belum ada notifikasi.</p>
        </div>
    @else
        @if ($notifications->contains(fn ($notification) => $notification->unread()))
            <form method="POST" action="{{ route('therapist.notifications.read-all') }}" class="inline-form">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-secondary btn-sm">Tandai semua sudah dibaca</button>
            </form>
        @endif

        @foreach ($notifications as $notification)
            @php($isNew = $notification->unread())
            @php($hasTarget = ! empty($notification->data['order_id']))
            <article class="card">
                <div class="card-head">
                    <small class="card-sub"><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></small>
                    @if ($isNew)
                        <span class="badge badge-info">Baru</span>
                    @endif
                </div>
                <p>
                    @if ($hasTarget)
                        <a href="{{ route('notifications.open', $notification->id) }}">{{ $notification->data['message'] ?? 'Buka pesanan' }}</a>
                    @else
                        {{ $notification->data['message'] ?? '' }}
                    @endif
                </p>
            </article>
        @endforeach
    @endif
@endsection