@extends('layouts.app')
@section('title', 'Pesanan '.$order->order_number.' | PijatNetra')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush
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
<div class="page-narrow">
    <div class="page-head">
        <h1>Pesanan {{ $order->order_number }}</h1>
        <span @class(['badge', match ($order->status) {
            'completed' => 'badge-success',
            'pending_approval' => 'badge-warning',
            'cancelled_by_customer', 'cancelled_by_therapist', 'customer_no_show' => 'badge-danger',
            default => 'badge-info',
        }])>{{ $labelStatus[$order->status] ?? $order->status }}</span>
    </div>

    <section class="card" aria-labelledby="detail">
        <div class="card-head"><h2 class="card-title" id="detail">Detail Pesanan</h2></div>
        <dl class="kv">
            <dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd>
            <dt>Layanan</dt><dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
            <dt>Tanggal</dt><dd>{{ $order->booking_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
            <dt>Jam</dt><dd>{{ substr($order->booking_time, 0, 5) }}</dd>
            <dt>Alamat</dt><dd>{{ $order->service_address }}</dd>
            @if ($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
        </dl>
    </section>

    <section class="card" aria-labelledby="biaya">
        <div class="card-head"><h2 class="card-title" id="biaya">Rincian Biaya</h2></div>
        <dl class="kv">
            <dt>Total</dt><dd>{{ $rp($order->total_amount) }}</dd>
            <dt>Uang muka (DP)</dt><dd>{{ $rp($order->down_payment_amount) }}</dd>
            <dt>Status DP</dt><dd>{{ $order->hasPaidDownPayment() ? 'Sudah dibayar' : ($order->hasPendingDownPayment() ? 'Menunggu konfirmasi pembayaran' : 'Belum dibayar') }}</dd>
            <dt>Sisa setelah sesi</dt><dd>{{ $rp($order->remaining_amount) }}</dd>
        </dl>

        @if ($order->status === 'pending_approval' && ! $order->hasPaidDownPayment())
            @if ($order->isDownPaymentExpired())
                <p class="order-note" role="alert"><strong>Batas waktu pembayaran DP sudah lewat.</strong> Pesanan ini akan dibatalkan otomatis.</p>
            @else
                <p class="order-note">Bayar sebelum <strong>{{ $order->dpPaymentDeadline()->format('d/m/Y H:i') }} WIB</strong>, atau pesanan dibatalkan otomatis.</p>
                <p class="card-actions">
                    <a class="btn btn-primary" href="{{ route('orders.down-payment.show', $order) }}">Bayar DP {{ $rp($order->down_payment_amount) }}</a>
                </p>
            @endif
        @endif
    </section>

    @if ($order->status === 'completed')
        <p class="card-actions">
            <a class="btn btn-primary" href="{{ route('reviews.create', $order) }}">
                {{ $order->review()->exists() ? 'Lihat ulasan' : 'Beri ulasan' }}
            </a>
        </p>
    @endif

    <p class="card-actions"><a href="{{ route('orders.mine') }}">Lihat semua pesanan saya</a></p>
</div>
@endsection