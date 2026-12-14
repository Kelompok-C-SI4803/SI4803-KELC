@extends('layouts.app')

@section('title', 'Pembayaran Uang Muka (DP)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush

@section('content')
    <div class="page-narrow">
        <div class="page-head">
            <div>
                <h1>Pembayaran Uang Muka (DP)</h1>
                <p class="page-sub">Pesanan {{ $order->order_number }}</p>
            </div>
        </div>

        <div class="card">
            <dl class="kv">
                <dt>Layanan</dt><dd>{{ $order->service->name }}</dd>
                <dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd>
                <dt>Total pesanan</dt><dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                <dt>Uang muka (DP {{ $dpPercent }}%)</dt><dd class="kv-total">Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</dd>
                <dt>Sisa pembayaran setelah sesi</dt><dd>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</dd>
            </dl>

            @if($payment)
                <div class="alert alert-success" role="status">
                    <div>
                        DP sudah dibayar pada {{ $payment->settled_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                        ({{ $methods[$payment->payment_method] ?? $payment->payment_method }}, ref. {{ $payment->payment_reference }}).
                    </div>
                </div>
            @elseif($order->status !== 'pending_approval')
                <div class="alert alert-status" role="note">
                    <div>
                        DP tidak dapat dibayar untuk pesanan dengan status saat ini: {{ $order->status }}.
                    </div>
                </div>
            @elseif($order->isDownPaymentExpired())
                <div class="alert alert-danger" role="alert">
                    <div>
                        Batas waktu pembayaran DP sudah lewat. Pesanan ini akan dibatalkan otomatis.
                    </div>
                </div>
            @else
                <div class="alert alert-status" role="note">
                    <div>
                        Bayar DP sebelum <strong>{{ $order->dpPaymentDeadline()->format('d/m/Y H:i') }} WIB</strong>.
                        Jika tidak, pesanan dibatalkan otomatis dan slot dilepas.
                    </div>
                </div>

                @if($pendingPayment)
                    <div class="alert alert-status" role="status">
                        <div>
                            Pembayaran sebelumnya belum selesai di Midtrans. Selesaikan pembayaran itu, atau tekan tombol di bawah untuk membuat pembayaran baru.
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('orders.down-payment.store', $order) }}" novalidate
                      onsubmit="const b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
                    @csrf

                    @if($gatewayEnabled)
                        <p class="form-hint">Anda akan diarahkan ke halaman pembayaran Midtrans (mode sandbox) untuk memilih metode pembayaran.</p>
                    @else
                        <fieldset class="form-fieldset">
                            <legend>Pilih metode pembayaran (simulasi)</legend>
                            @foreach($methods as $value => $label)
                                <label class="choice">
                                    <input type="radio" name="payment_method" value="{{ $value }}" required
                                           @checked(old('payment_method', 'qris') === $value)>
                                    {{ $label }}
                                </label>
                            @endforeach
                            @error('payment_method')
                                <p class="invalid-feedback" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    @endif

                    <button type="submit" class="btn btn-primary">
                        Bayar DP Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}
                    </button>
                </form>
            @endif
        </div>

        <p class="card-actions"><a href="{{ route('orders.show', $order) }}">Kembali ke detail pesanan</a></p>
    </div>
@endsection