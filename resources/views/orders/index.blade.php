@extends('layouts.app')

@section('title', 'Pesanan Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Pesanan Saya</h1>
            <p class="page-sub">Status pesanan Anda, dari menunggu persetujuan sampai selesai.</p>
        </div>
    </div>

    @forelse ($orders as $order)
        @php($stepKeys = array_keys($steps))
        @php($ended = $endedLabels[$order->status] ?? null)
        @php($currentIndex = $ended ? -1 : array_search($order->status, $stepKeys, true))

        @php($badge = match (true) {
            $order->status === 'completed' => 'badge-success',
            $order->status === 'pending_approval' => 'badge-warning',
            (bool) $ended => 'badge-danger',
            default => 'badge-info',
        })

        <article class="card" aria-labelledby="pesanan-{{ $order->id }}">
            <div class="card-head">
                <h2 class="card-title" id="pesanan-{{ $order->id }}">Pesanan {{ $order->order_number }}</h2>
                <span class="badge {{ $badge }}"><span class="sr-only">Status saat ini: </span>{{ $ended ?? $steps[$order->status] ?? $order->status }}</span>
            </div>

            <ol class="steps" aria-label="Tahapan pesanan {{ $order->order_number }}">
                @if ($ended)
                    <li class="ended" aria-current="step">{{ $ended }}</li>
                @else
                    @foreach ($steps as $key => $label)
                        @php($index = $loop->index)
                        <li class="{{ $index < $currentIndex ? 'done' : '' }}" @if ($index === $currentIndex) aria-current="step" @endif>
                            {{ $label }}
                            <span class="sr-only">{{ $index < $currentIndex ? '(sudah)' : ($index === $currentIndex ? '(saat ini)' : '(belum)') }}</span>
                        </li>
                    @endforeach
                @endif
            </ol>

            <dl class="kv">
                <dt>Terapis</dt>
                <dd>{{ $order->therapistProfile?->user?->name ?? '-' }}</dd>
                <dt>Layanan</dt>
                <dd>{{ $order->service?->name }} ({{ $order->duration_minutes }} menit)</dd>
                <dt>Jadwal</dt>
                <dd>{{ $order->booking_date->format('d/m/Y') }}, {{ substr($order->booking_time, 0, 5) }} WIB</dd>
                <dt>Alamat</dt>
                <dd>{{ $order->service_address }}</dd>
                <dt>Total</dt>
                <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                @if ($order->cancellation_reason)
                    <dt>Alasan batal</dt>
                    <dd>{{ $order->cancellation_reason }}</dd>
                @endif
            </dl>

            <div class="order-actions">
                @include('orders._cancel', ['order' => $order])
                @include('orders._reschedule', ['order' => $order])
                @include('orders._session', ['order' => $order])
                @include('orders._tracking', ['order' => $order])

                @if ($order->status === 'pending_approval')
                    @if ($order->dp_paid)
                        <p role="status"><strong>DP sudah dibayar.</strong> Menunggu persetujuan terapis.</p>
                    @elseif ($order->isDownPaymentExpired())
                        <p role="alert"><strong>Batas waktu pembayaran DP sudah lewat.</strong> Pesanan ini akan dibatalkan otomatis.</p>
                    @else
                        <p>Bayar DP sebelum <strong>{{ $order->dpPaymentDeadline()->format('d/m/Y H:i') }} WIB</strong>.</p>
                        <p>
                            <a class="btn btn-primary" href="{{ route('orders.down-payment.show', $order) }}">Bayar DP Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</a>
                        </p>
                    @endif
                @endif

                <p>
                    <a href="{{ route('orders.show', $order) }}" aria-label="Lihat detail pesanan {{ $order->order_number }}">Lihat detail pesanan</a>
                </p>

                @if ($order->status === 'completed')
                    <p class="card-actions">
                        <a class="btn btn-primary" href="{{ route('orders.settlement.show', $order) }}">Pembayaran &amp; pelunasan</a>
                        <a class="btn btn-secondary" href="{{ route('reviews.create', $order) }}">
                            {{ $order->review()->exists() ? 'Lihat ulasan' : 'Beri ulasan' }} pesanan {{ $order->order_number }}
                        </a>
                    </p>
                @endif
            </div>
        </article>
    @empty
        <div class="empty-state">
            <p>Anda belum memiliki pesanan.</p>
            <a class="btn btn-primary" href="{{ route('therapists.search') }}">Cari terapis</a>
        </div>
    @endforelse
@endsection