@extends('layouts.app')

@section('title', 'Notifikasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/therapist-portal.css') }}">
@endpush

@section('content')
    <h1>Notifikasi</h1>
    <p class="form-hint">Pesanan baru, pembatalan, dan pengingat H-1. Notifikasi ditandai terbaca saat halaman ini dibuka.</p>

    @if ($notifications->isEmpty())
        <p>Belum ada notifikasi.</p>
    @else
        <ul class="notification-list">
            @foreach ($notifications as $notification)
                @php($isNew = in_array($notification->id, $unreadIds, true))
                <li class="notification-item @if ($isNew) is-new @endif">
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