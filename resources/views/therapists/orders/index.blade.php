@extends('layouts.app')

@section('title', 'Pesanan Masuk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/components/order-summary.css') }}">
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Pesanan Masuk</h1>
            <p class="page-sub">Pesanan yang menunggu persetujuan Anda, diurutkan dari jadwal terdekat.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- R4: filter pesanan --}}
    <nav aria-label="Filter pesanan" class="tabs">
        <ul>
            @foreach ($filters as $key => $label)
                <li>
                    <a href="{{ route('therapist.orders.index', ['filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
                </li>
            @endforeach
            @if ($filter)
                <li><a href="{{ route('therapist.orders.index') }}">Hapus filter</a></li>
            @endif
        </ul>
    </nav>

    @if ($filter)
        <section aria-labelledby="hasil-filter">
            <h2 id="hasil-filter" class="section-title">Filter: {{ $filters[$filter] }}</h2>
            <p role="status">{{ $filteredOrders->count() }} pesanan ditemukan.</p>
            @forelse ($filteredOrders as $order)
                <article class="card" aria-labelledby="filter-{{ $order->id }}">
                    <x-order-summary :order="$order" viewer="therapist" :level="3" heading-id="filter-{{ $order->id }}">
                        @if ($order->cancellation_reason)
                            <dt>Alasan</dt>
                            <dd>{{ $order->cancellation_reason }}</dd>
                        @endif
                    </x-order-summary>
                    @if ($order->status === 'pending_approval')
                        @include('therapists.orders._accept-reject', ['order' => $order, 'prefix' => 'filter'])
                    @elseif ($order->status === 'confirmed')
                        @if ($order->canBeMarkedArrived())
                            <div class="card-actions">
                                @include('therapists.orders._arrive', ['order' => $order])
                            </div>
                        @endif
                        @include('therapists.orders._emergency-cancel', ['order' => $order, 'prefix' => 'filter'])
                        @include('therapists.orders._tracking', ['order' => $order, 'prefix' => 'filter'])
                    @elseif (in_array($order->status, ['therapist_arrived', 'in_progress'], true))
                        @include('therapists.orders._session', ['order' => $order, 'prefix' => 'filter'])
                    @endif
                </article>
            @empty
                <p>Tidak ada pesanan untuk filter ini.</p>
            @endforelse
        </section>
    @endif

    {{-- PBI 19: pesanan hari ini --}}
    <h2 class="section-title">Pesanan hari ini dan sesi berjalan</h2>
    @forelse ($todayOrders as $order)
        <article class="card" aria-labelledby="hari-ini-{{ $order->id }}">
            <x-order-summary :order="$order" viewer="therapist" :level="3" heading-id="hari-ini-{{ $order->id }}" />

            @if ($order->status === 'confirmed')
                <div class="card-actions">
                    @include('therapists.orders._arrive', ['order' => $order])
                </div>
            @else
                @include('therapists.orders._session', ['order' => $order])
            @endif
        </article>
    @empty
        <p>Tidak ada pesanan terkonfirmasi untuk hari ini.</p>
    @endforelse

    <h2 class="section-title">Menunggu persetujuan</h2>
    @forelse ($orders as $order)
        <article class="card" aria-labelledby="pesanan-{{ $order->id }}">
            <x-order-summary :order="$order" viewer="therapist" :level="3" heading-id="pesanan-{{ $order->id }}">
                @if ($order->notes)
                    <dt>Catatan</dt>
                    <dd>{{ $order->notes }}</dd>
                @endif
            </x-order-summary>

            @include('therapists.orders._accept-reject', ['order' => $order])
        </article>
    @empty
        <p>Belum ada pesanan yang menunggu persetujuan.</p>
    @endforelse

    {{-- PBI 20: batal darurat --}}
    <h2 class="section-title">Pesanan terkonfirmasi</h2>
    @forelse ($confirmedOrders as $order)
        <article class="card" aria-labelledby="terkonfirmasi-{{ $order->id }}">
            <x-order-summary :order="$order" viewer="therapist" :level="3" heading-id="terkonfirmasi-{{ $order->id }}">
                <dt>DP</dt>
                <dd>Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</dd>
            </x-order-summary>

            @include('therapists.orders._emergency-cancel', ['order' => $order])

            @include('therapists.orders._tracking', ['order' => $order])
        </article>
    @empty
        <p>Belum ada pesanan terkonfirmasi.</p>
    @endforelse
@endsection