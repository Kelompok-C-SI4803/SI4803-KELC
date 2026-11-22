@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <h1>Notifikasi</h1>
    <p class="form-hint">Pesanan baru, pembatalan, dan pengingat H-1. Notifikasi ditandai terbaca saat halaman ini dibuka.</p>

    @if ($notifications->isEmpty())
        <p>Belum ada notifikasi.</p>
    @else
        <ul style="list-style:none; padding:0;">
            @foreach ($notifications as $notification)
                @php($isNew = in_array($notification->id, $unreadIds, true))
                <li style="border:2px solid var(--color-black); border-radius:12px; padding:1rem; margin-bottom:0.75rem; @if ($isNew) border-width:4px; @endif">
                    @if ($isNew)
                        <strong>Baru: </strong>
                    @endif
                    {{ $notification->data['message'] ?? '' }}
                    <br>
                    <small><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></small>
                </li>
            @endforeach
        </ul>
    @endif

    <p><a class="btn btn-secondary" href="{{ route('therapist.orders.index') }}">Ke Pesanan Masuk</a></p>
@endsection
