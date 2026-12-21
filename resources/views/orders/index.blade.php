@extends('layouts.app')

@section('title', 'Pesanan Saya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1>Pesanan Saya</h1>
            <p class="page-sub">Pesanan aktif di atas (jadwal terdekat dulu), lalu riwayat pesanan selesai atau dibatalkan (terbaru dulu).</p>
        </div>
    </div>

    @if ($orders->isEmpty())
        <div class="empty-state">
            <p>Anda belum memiliki pesanan.</p>
            <a class="btn btn-primary" href="{{ route('therapists.availability') }}">Cari jadwal terapis</a>
        </div>
    @else
        @php
            [$aktif, $riwayat] = $orders->partition(
                fn ($item) => in_array($item->status, \App\Support\OrderListing::ACTIVE_STATUSES, true)
            );

            $groups = [
                [
                    'key' => 'aktif',
                    'judul' => 'Pesanan aktif',
                    'items' => $aktif,
                    'kosong' => 'Tidak ada pesanan aktif.',
                ],
                [
                    'key' => 'riwayat',
                    'judul' => 'Riwayat pesanan',
                    'items' => $riwayat,
                    'kosong' => 'Belum ada riwayat pesanan.',
                ],
            ];
        @endphp

        @foreach ($groups as $group)
            <section aria-labelledby="bagian-{{ $group['key'] }}">
                <h2 class="section-title" id="bagian-{{ $group['key'] }}">{{ $group['judul'] }} ({{ $group['items']->count() }})</h2>

                @forelse ($group['items'] as $order)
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
                            <h3 class="card-title" id="pesanan-{{ $order->id }}">Pesanan {{ $order->order_number }}</h3>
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
                    <p>{{ $group['kosong'] }}</p>
                @endforelse
            </section>
        @endforeach
    @endif
@endsection
