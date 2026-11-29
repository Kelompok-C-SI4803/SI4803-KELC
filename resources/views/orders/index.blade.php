@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('styles')
<style>
    .order-card { background: var(--color-white); border: 2px solid var(--color-black); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem; }
    .order-card h2 { font-size: 1.15rem; font-weight: 800; color: var(--color-blue-dark); }
    .order-meta { display: grid; grid-template-columns: max-content 1fr; gap: 0.25rem 1rem; margin: 0.75rem 0; }
    .order-meta dt { font-weight: 700; }
    .timeline { list-style: none; display: flex; flex-wrap: wrap; gap: 0.5rem; padding: 0; margin: 0.75rem 0; }
    .timeline li { border: 2px solid var(--color-black); border-radius: 999px; padding: 0.25rem 0.75rem; background: var(--color-white); }
    .timeline li.done { background: var(--color-blue-primary); border-color: var(--color-blue-dark); color: var(--color-white); }
    .timeline li[aria-current="step"] { outline: 3px solid var(--color-black); outline-offset: 2px; font-weight: 800; }
    .timeline li.ended { border-style: dashed; font-weight: 800; }
    .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; }
</style>
@endsection

@section('content')
    <h1>Pesanan Saya</h1>
    <p class="form-hint">Status pesanan Anda, dari menunggu persetujuan sampai selesai.</p>

    @forelse ($orders as $order)
        @php($stepKeys = array_keys($steps))
        @php($ended = $endedLabels[$order->status] ?? null)
        @php($currentIndex = $ended ? -1 : array_search($order->status, $stepKeys, true))

        <article class="order-card" aria-labelledby="pesanan-{{ $order->id }}">
            <h2 id="pesanan-{{ $order->id }}">Pesanan {{ $order->order_number }}</h2>

            <p>
                <strong>Status saat ini:</strong>
                {{ $ended ?? $steps[$order->status] ?? $order->status }}
            </p>

            <ol class="timeline" aria-label="Tahapan pesanan {{ $order->order_number }}">
                @if ($ended)
                    <li class="ended" aria-current="step">{{ $ended }}</li>
                @else
                    @foreach ($steps as $key => $label)
                        @php($index = $loop->index)
                        <li class="{{ $index <= $currentIndex ? 'done' : '' }}" @if ($index === $currentIndex) aria-current="step" @endif>
                            {{ $label }}
                            <span class="sr-only">{{ $index < $currentIndex ? '(sudah)' : ($index === $currentIndex ? '(saat ini)' : '(belum)') }}</span>
                        </li>
                    @endforeach
                @endif
            </ol>

            <dl class="order-meta">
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

            @include('orders._cancel', ['order' => $order])
            @include('orders._session', ['order' => $order])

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
                <p>
                    <a class="btn btn-primary" href="{{ route('orders.settlement.show', $order) }}">Pembayaran &amp; pelunasan</a>
                    <a class="btn btn-secondary" href="{{ route('reviews.create', $order) }}">
                        {{ $order->review()->exists() ? 'Lihat ulasan' : 'Beri ulasan' }} pesanan {{ $order->order_number }}
                    </a>
                </p>
            @endif
        </article>
    @empty
        <p>Anda belum memiliki pesanan. <a href="{{ route('therapists.search') }}">Cari terapis</a> untuk mulai memesan.</p>
    @endforelse
    {{-- PBI 20: batal darurat --}}
    <h2>Pesanan terkonfirmasi</h2>
    @forelse ($confirmedOrders as $order)
        <article class="order-card" aria-labelledby="terkonfirmasi-{{ $order->id }}">
            <h3 id="terkonfirmasi-{{ $order->id }}">Pesanan {{ $order->order_number }}</h3>

            <dl class="order-meta">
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
                <label for="darurat-{{ $order->id }}" class="form-label">Alasan pembatalan darurat</label>
                <textarea id="darurat-{{ $order->id }}" name="reason" class="form-control" required minlength="5" maxlength="500" aria-describedby="darurat-hint-{{ $order->id }}"></textarea>
                <p id="darurat-hint-{{ $order->id }}" class="form-hint">DP pelanggan dikembalikan penuh dan slot dilepas kembali.</p>
                <button type="submit" class="btn btn-danger" aria-label="Batalkan darurat pesanan {{ $order->order_number }}">Batalkan (darurat)</button>
            </form>
        </article>
    @empty
        <p>Belum ada pesanan terkonfirmasi.</p>
    @endforelse
@endsection
