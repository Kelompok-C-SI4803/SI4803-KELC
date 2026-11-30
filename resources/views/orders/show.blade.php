@extends('layouts.app')
@section('title', 'Pesanan '.$order->order_number.' | PijatNetra')
@section('content')
@php
    $labelStatus = [
        'pending_approval' => 'Menunggu persetujuan terapis',
        'confirmed' => 'Dikonfirmasi',
        'therapist_arrived' => 'Terapis tiba di lokasi',
        'in_progress' => 'Sesi berlangsung',
        'completed' => 'Selesai',
        'cancelled_by_customer' => 'Dibatalkan pelanggan',
        'cancelled_by_therapist' => 'Dibatalkan terapis',
        'customer_no_show' => 'Pelanggan tidak hadir',
    ];
    $rp = fn ($angka) => 'Rp '.number_format($angka, 0, ',', '.');
@endphp
<style>
    .od { max-width:720px; margin:0 auto; padding:2rem 0 4rem; color:#090d16; }
    .od h1 { font-size:1.8rem; font-weight:800; }
    .od-card { margin-top:1.25rem; background:#fff; border:2px solid #e2e8f0; border-radius:12px; padding:1.5rem; }
    .od-card h2 { font-size:1.15rem; font-weight:800; padding-bottom:.6rem; margin-bottom:.9rem; border-bottom:2px solid #e2e8f0; }
    .od-dl { display:grid; grid-template-columns:max-content 1fr; gap:.4rem 1rem; }
    .od-dl dt { font-weight:700; color:#475569; }
    .od-ok { margin-top:1.25rem; padding:1rem 1.1rem; border:2px solid #15803d; border-radius:8px; background:#f0fdf4; color:#14532d; font-weight:700; }
    .od-badge { display:inline-block; padding:.2rem .7rem; border-radius:999px; border:1px solid #dbeafe; background:#eff6ff; color:#1e3a8a; font-weight:700; }
    @media (max-width:640px) { .od-dl { grid-template-columns:1fr; } }
</style>

<div class="od">
    @if (session('success'))
        <div class="od-ok" role="status">{{ session('success') }}</div>
    @endif

    <h1>Pesanan {{ $order->order_number }}</h1>
    <p style="margin-top:.5rem;"><span class="od-badge">{{ $labelStatus[$order->status] ?? $order->status }}</span></p>

    <section class="od-card" aria-labelledby="detail">
        <h2 id="detail">Detail Pesanan</h2>
        <dl class="od-dl">
            <dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd>
            <dt>Layanan</dt><dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
            <dt>Tanggal</dt><dd>{{ $order->booking_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
            <dt>Jam</dt><dd>{{ substr($order->booking_time, 0, 5) }}</dd>
            <dt>Alamat</dt><dd>{{ $order->service_address }}</dd>
            @if ($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
        </dl>
    </section>

        <section class="od-card" aria-labelledby="biaya">
        <h2 id="biaya">Rincian Biaya</h2>
        <dl class="od-dl">
            <dt>Total</dt><dd>{{ $rp($order->total_amount) }}</dd>
            <dt>Uang muka (DP)</dt><dd>{{ $rp($order->down_payment_amount) }}</dd>
            <dt>Status DP</dt><dd>{{ $order->hasPaidDownPayment() ? 'Sudah dibayar' : ($order->hasPendingDownPayment() ? 'Menunggu konfirmasi pembayaran' : 'Belum dibayar') }}</dd>
            <dt>Sisa setelah sesi</dt><dd>{{ $rp($order->remaining_amount) }}</dd>
        </dl>

        @if ($order->status === 'pending_approval' && ! $order->hasPaidDownPayment())
            @if ($order->isDownPaymentExpired())
                <p role="alert" style="margin-top:1rem;"><strong>Batas waktu pembayaran DP sudah lewat.</strong> Pesanan ini akan dibatalkan otomatis.</p>
            @else
                <p style="margin-top:1rem;">Bayar sebelum <strong>{{ $order->dpPaymentDeadline()->format('d/m/Y H:i') }} WIB</strong>, atau pesanan dibatalkan otomatis.</p>
                <p style="margin-top:0.75rem;">
                    <a class="btn btn-primary" href="{{ route('orders.down-payment.show', $order) }}">Bayar DP {{ $rp($order->down_payment_amount) }}</a>
                </p>
            @endif
        @endif
    </section>

        @if ($order->status === 'completed')
        <p style="margin-top:1.25rem;">
            <a class="btn btn-primary" href="{{ route('reviews.create', $order) }}">
                {{ $order->review()->exists() ? 'Lihat ulasan' : 'Beri ulasan' }}
            </a>
        </p>
    @endif

    <p style="margin-top:1.25rem;"><a href="{{ route('orders.mine') }}">Lihat semua pesanan saya</a></p>
</div>
@endsection
