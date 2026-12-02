@extends('layouts.app')

@section('title', 'Pelunasan Pesanan')

@section('styles')
<style>
    .pay-card { max-width: 640px; margin: 0 auto; }
    .pay-list { margin: 1rem 0 1.5rem; }
    .pay-row { display: flex; justify-content: space-between; gap: 1rem; padding: 0.6rem 0; border-bottom: 1px solid var(--color-border); }
    .pay-row dt { color: var(--color-text-secondary); }
    .pay-row dd { font-weight: 700; text-align: right; }
    .pay-row.total dd { color: var(--color-blue-primary); font-size: 1.15rem; }
    .pay-methods { border: 0; padding: 0; margin: 0 0 1.25rem; }
    .pay-methods legend { font-weight: 700; margin-bottom: 0.5rem; }
    .pay-option { display: flex; align-items: center; gap: 0.6rem; padding: 0.7rem 0.9rem; border: 1px solid var(--color-border); border-radius: 10px; margin-bottom: 0.5rem; font-weight: 600; cursor: pointer; }
    .pay-option input { width: 1.15rem; height: 1.15rem; accent-color: var(--color-blue-primary); }
</style>
@endsection

@section('content')
    <div class="auth-card pay-card">
        <h1 style="font-size: 1.5rem; font-weight: 800;">Pelunasan Pesanan</h1>
        <p class="form-hint">Pesanan {{ $order->order_number }}</p>

        <dl class="pay-list">
            <div class="pay-row"><dt>Layanan</dt><dd>{{ $order->service->name }}</dd></div>
            <div class="pay-row"><dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd></div>
            <div class="pay-row"><dt>Total pesanan</dt><dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd></div>
            <div class="pay-row"><dt>Uang muka (DP) terbayar</dt><dd>Rp {{ number_format($order->down_payment_amount, 0, ',', '.') }}</dd></div>
            <div class="pay-row total"><dt>Sisa pembayaran</dt><dd>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</dd></div>
        </dl>

        @if($payment)
            <div class="alert alert-success" role="status">
                Pesanan ini sudah lunas pada {{ $payment->settled_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                ({{ $methods[$payment->payment_method] ?? $payment->payment_method }}, ref. {{ $payment->payment_reference }}).
            </div>
        @elseif($order->status !== 'completed')
            <div class="alert alert-status" role="note">
                Pelunasan dibuka setelah sesi pijat selesai. Status pesanan saat ini: {{ $order->status }}.
            </div>
        @else
            @if($pendingPayment)
                <div class="alert alert-status" role="status">
                    Pembayaran sebelumnya belum selesai di Midtrans. Selesaikan pembayaran itu, atau tekan tombol di bawah untuk membuat pembayaran baru.
                </div>
            @endif
            
            <form method="POST" action="{{ route('orders.settlement.store', $order) }}" novalidate
                  onsubmit="const b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
                @csrf

                @if($gatewayEnabled)
                    <p class="form-hint">Anda akan diarahkan ke halaman pembayaran Midtrans (mode sandbox) untuk memilih metode pembayaran.</p>
                @else
                    <fieldset class="pay-methods">
                        <legend>Pilih metode pembayaran (simulasi)</legend>
                        @foreach($methods as $value => $label)
                            <label class="pay-option">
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
                    Bayar Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                </button>
            </form>
        @endif
    </div>
@endsection