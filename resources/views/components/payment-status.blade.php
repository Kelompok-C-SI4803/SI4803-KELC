{{-- Status pembayaran DP atau pelunasan. Tombol Bayar hanya muncul pada status "unpaid". --}}
@php
    $rp = fn ($angka) => 'Rp '.number_format($angka, 0, ',', '.');
    $isFinal = $payment->type === 'final_payment';
    $label = $isFinal ? 'Pelunasan' : 'DP';
    $payUrl = $isFinal ? route('orders.settlement.show', $order) : route('orders.down-payment.show', $order);
@endphp

@if ($payment->state === 'paid')
    <p class="order-note" role="status">
        <strong>{{ $label }}: Sudah dibayar</strong>
        ({{ $rp($payment->amount) }}@if ($payment->paidAt()), {{ $payment->paidAt()->format('d/m/Y H:i') }} WIB @endif)
        <a href="{{ $payUrl }}">Lihat rincian</a>
    </p>
@elseif ($payment->state === 'refunded')
    <p class="order-note" role="status">
        <strong>{{ $label }} dikembalikan.</strong> {{ $rp($payment->amount) }} dikembalikan ke pelanggan.
    </p>
@elseif ($payment->state === 'pending')
    <p class="order-note" role="status">
        <strong>{{ $label }}: Menunggu konfirmasi pembayaran.</strong>
        Status berubah setelah pembayaran Anda diterima.
    </p>
    <p class="card-actions">
        <a href="{{ url()->current() }}">Perbarui status</a>
        <a href="{{ $payUrl }}">Buat pembayaran baru</a>
    </p>
@elseif ($payment->state === 'expired')
    <p class="order-note" role="alert">
        <strong>Batas waktu pembayaran DP sudah lewat.</strong> Pesanan ini akan dibatalkan otomatis.
    </p>
@elseif ($payment->state === 'unpaid')
    @unless ($isFinal)
        <p class="order-note">Bayar sebelum <strong>{{ $payment->deadline->format('d/m/Y H:i') }} WIB</strong>, atau pesanan dibatalkan otomatis.</p>
    @endunless
    <p class="card-actions">
        <a class="btn btn-primary" href="{{ $payUrl }}">{{ $isFinal ? 'Bayar pelunasan' : 'Bayar DP' }} {{ $rp($payment->amount) }}</a>
    </p>
@endif