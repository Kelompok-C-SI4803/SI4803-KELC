@extends('layouts.app')

@section('title', 'Pesanan Masuk')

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
            <p class="page-sub">Urutan: {{ $filter === 'ditolak' ? 'terbaru dulu' : 'jadwal terdekat dulu' }}.</p>
            <p role="status">{{ $filteredOrders->count() }} pesanan ditemukan.</p>
            @forelse ($filteredOrders as $order)
                <article class="card" aria-labelledby="filter-{{ $order->id }}">
                    <div class="card-head">
                        <h3 id="filter-{{ $order->id }}" class="card-title">Pesanan {{ $order->order_number }}, {{ $order->booking_date->format('d/m/Y') }} pukul {{ substr($order->booking_time, 0, 5) }}</h3>
                        <span class="badge badge-info">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                    </div>
                    <dl class="kv">
                        <dt>Status</dt>
                        <dd>{{ $statusLabels[$order->status] ?? $order->status }}</dd>
                        <dt>Pelanggan</dt>
                        <dd>{{ $order->customer->name }}</dd>
                        <dt>Layanan</dt>
                        <dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
                        @if ($order->cancellation_reason)
                            <dt>Alasan</dt>
                            <dd>{{ $order->cancellation_reason }}</dd>
                        @endif
                    </dl>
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
    <p class="page-sub">Urutan: jadwal terdekat dulu.</p>
    @forelse ($todayOrders as $order)
        <article class="card" aria-labelledby="hari-ini-{{ $order->id }}">
            <div class="card-head">
                <h3 id="hari-ini-{{ $order->id }}" class="card-title">Pesanan {{ $order->order_number }}, {{ $order->booking_date->format('d/m/Y') }} pukul {{ substr($order->booking_time, 0, 5) }}</h3>
            </div>
            <dl class="kv">
                <dt>Pelanggan</dt>
                <dd>{{ $order->customer->name }}</dd>
                <dt>Alamat</dt>
                <dd>{{ $order->service_address }}</dd>
                {{-- PPLKELC-30: lokasi pelanggan di peta --}}
                <dt>Lokasi di peta</dt>
                <dd><x-order-location-map :order="$order" /></dd>
            </dl>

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
    <p class="page-sub">Urutan: jadwal terdekat dulu.</p>
    @forelse ($orders as $order)
        <article class="card" aria-labelledby="pesanan-{{ $order->id }}">
            <div class="card-head">
                <h3 id="pesanan-{{ $order->id }}" class="card-title">Pesanan {{ $order->order_number }}</h3>
            </div>

            <dl class="kv">
                <dt>Pelanggan</dt>
                <dd>{{ $order->customer->name }}</dd>
                <dt>Layanan</dt>
                <dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
                <dt>Jadwal</dt>
                <dd>{{ $order->booking_date->format('d/m/Y') }}, {{ substr($order->booking_time, 0, 5) }}</dd>
                <dt>Alamat</dt>
                <dd>{{ $order->service_address }}</dd>
                {{-- PPLKELC-30: lokasi pelanggan di peta --}}
                <dt>Lokasi di peta</dt>
                <dd><x-order-location-map :order="$order" /></dd>
                @if ($order->notes)
                    <dt>Catatan</dt>
                    <dd>{{ $order->notes }}</dd>
                @endif
                <dt>Total</dt>
                <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
            </dl>

            @include('therapists.orders._accept-reject', ['order' => $order])
        </article>
    @empty
        <p>Belum ada pesanan yang menunggu persetujuan.</p>
    @endforelse

    {{-- PBI 20: batal darurat --}}
    <h2 class="section-title">Pesanan terkonfirmasi</h2>
    <p class="page-sub">Urutan: jadwal terdekat dulu.</p>
    @forelse ($confirmedOrders as $order)
        <article class="card" aria-labelledby="terkonfirmasi-{{ $order->id }}">
            <div class="card-head">
                <h3 id="terkonfirmasi-{{ $order->id }}" class="card-title">Pesanan {{ $order->order_number }}</h3>
            </div>

            <dl class="kv">
                <dt>Pelanggan</dt>
                <dd>{{ $order->customer->name }}</dd>
                <dt>Jadwal</dt>
                <dd>{{ $order->booking_date->format('d/m/Y') }}, {{ substr($order->booking_time, 0, 5) }}</dd>
                <dt>Alamat</dt>
                <dd>{{ $order->service_address }}</dd>
                {{-- PPLKELC-30: lokasi pelanggan di peta --}}
                <dt>Lokasi di peta</dt>
                <dd><x-order-location-map :order="$order" /></dd>
                <dt>DP</dt>
                <dd>Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</dd>
            </dl>

            @include('therapists.orders._emergency-cancel', ['order' => $order])

            @include('therapists.orders._tracking', ['order' => $order])
        </article>
    @empty
        <p>Belum ada pesanan terkonfirmasi.</p>
    @endforelse
@endsection
