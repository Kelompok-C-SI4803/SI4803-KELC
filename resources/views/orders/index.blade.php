@extends('layouts.app')

@section('title', 'Pesanan Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/order-summary.css') }}">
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

        <article class="card" aria-labelledby="pesanan-{{ $order->id }}">
            <x-order-summary :order="$order" viewer="customer" heading-id="pesanan-{{ $order->id }}">
                @if ($order->cancellation_reason)
                    <dt>Alasan batal</dt>
                    <dd>{{ $order->cancellation_reason }}</dd>
                @endif
            </x-order-summary>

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

            <div class="order-actions">
                @include('orders._cancel', ['order' => $order])
                @include('orders._reschedule', ['order' => $order])
                @include('orders._session', ['order' => $order])
                @include('orders._tracking', ['order' => $order])

                <x-payment-status :order="$order" type="down_payment" />

                <p>
                    <a href="{{ route('orders.show', $order) }}" aria-label="Lihat detail pesanan {{ $order->order_number }}">Lihat detail pesanan</a>
                </p>

                @if ($order->status === 'completed')
                    <x-payment-status :order="$order" type="final_payment" />

                    <p class="card-actions">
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