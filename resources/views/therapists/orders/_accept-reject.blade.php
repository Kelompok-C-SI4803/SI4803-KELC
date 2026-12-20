{{-- Terima / tolak pesanan yang menunggu persetujuan. $prefix (opsional) menjaga id HTML tetap unik. --}}
@php($idp = isset($prefix) ? $prefix.'-' : '')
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
            <label for="{{ $idp }}alasan-{{ $order->id }}" class="form-label">Alasan penolakan</label>
            <textarea id="{{ $idp }}alasan-{{ $order->id }}" name="reason" class="form-control" required minlength="5" maxlength="500"></textarea>
        </div>
        <button type="submit" class="btn btn-danger" aria-label="Tolak pesanan {{ $order->order_number }}">Tolak pesanan</button>
    </form>
</div>
