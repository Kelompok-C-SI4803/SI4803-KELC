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
            <div class="card-head">
                <h3 id="hari-ini-{{ $order->id }}" class="card-title">Pesanan {{ $order->order_number }}, {{ $order->booking_date->format('d/m/Y') }} pukul {{ substr($order->booking_time, 0, 5) }}</h3>
            </div>
            <dl class="kv">
                <dt>Pelanggan</dt>
                <dd>{{ $order->customer->name }}</dd>
                <dt>Alamat</dt>
                <dd>{{ $order->service_address }}</dd>
            </dl>

            @if ($order->status === 'confirmed')
                <div class="card-actions">
                    <form method="POST" action="{{ route('therapist.orders.arrive', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-primary" aria-label="Saya sudah tiba untuk pesanan {{ $order->order_number }}">Saya sudah tiba</button>
                    </form>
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
                @if ($order->notes)
                    <dt>Catatan</dt>
                    <dd>{{ $order->notes }}</dd>
                @endif
                <dt>Total</dt>
                <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
            </dl>

            <div class="card-actions">
                @if ($order->dp_paid)
                    <form method="POST" action="{{ route('therapist.orders.accept', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-primary" aria-label="Terima pesanan {{ $order->order_number }}">Terima pesanan</button>
                    </form>
                @else
                    <p role="note"><strong>Menunggu DP dari pelanggan.</strong> Pesanan baru bisa diterima setelah DP dibayar.</p>
                @endif

                <form method="POST" action="{{ route('therapist.orders.reject', $order) }}">
                    @csrf
                    @method('PATCH')
                    <div class="form-group">
                        <label for="alasan-{{ $order->id }}" class="form-label">Alasan penolakan</label>
                        <textarea id="alasan-{{ $order->id }}" name="reason" class="form-control" required minlength="5" maxlength="500"></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger" aria-label="Tolak pesanan {{ $order->order_number }}">Tolak pesanan</button>
                </form>
            </div>
        </article>
    @empty
        <p>Belum ada pesanan yang menunggu persetujuan.</p>
    @endforelse

    {{-- PBI 20: batal darurat --}}
    <h2 class="section-title">Pesanan terkonfirmasi</h2>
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
                <dt>DP</dt>
                <dd>Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</dd>
            </dl>

            <form method="POST" action="{{ route('therapist.orders.emergency-cancel', $order) }}">
                @csrf
                @method('PATCH')
                <div class="form-group">
                    <label for="darurat-{{ $order->id }}" class="form-label">Alasan pembatalan darurat</label>
                    <textarea id="darurat-{{ $order->id }}" name="reason" class="form-control" required minlength="5" maxlength="500" aria-describedby="darurat-hint-{{ $order->id }}"></textarea>
                    <p id="darurat-hint-{{ $order->id }}" class="form-hint">DP pelanggan dikembalikan penuh dan slot dilepas kembali.</p>
                </div>
                <button type="submit" class="btn btn-danger" aria-label="Batalkan darurat pesanan {{ $order->order_number }}">Batalkan (darurat)</button>
            </form>

            @include('therapists.orders._tracking', ['order' => $order])
        </article>
    @empty
        <p>Belum ada pesanan terkonfirmasi.</p>
    @endforelse
@endsection