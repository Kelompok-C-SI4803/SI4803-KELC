@props(['order', 'viewer' => 'customer', 'level' => 2, 'headingId' => null])
@php
    $person = $viewer === 'therapist'
        ? ['Pelanggan', $order->customer?->name]
        : ['Terapis', $order->therapistProfile?->user?->name];
@endphp
<header class="card-head order-head">
    <div>
        <h{{ $level }} class="card-title" @if ($headingId) id="{{ $headingId }}" @endif>{{ $order->service?->name ?? 'Layanan' }}</h{{ $level }}>
        <p class="card-sub">Pesanan {{ $order->order_number }} &middot; {{ $order->duration_minutes }} menit</p>
    </div>
    <x-order-status :status="$order->status" />
</header>

<dl class="kv order-kv">
    <dt>{{ $person[0] }}</dt>
    <dd>{{ $person[1] ?? '-' }}</dd>
    <dt>Jadwal</dt>
    <dd>{{ $order->booking_date->format('d/m/Y') }}, {{ substr($order->booking_time, 0, 5) }} WIB</dd>
    <dt>Lokasi</dt>
    <dd>{{ $order->service_address }}</dd>
    <dt>Total</dt>
    <dd class="order-total">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
    {{ $slot }}
</dl>