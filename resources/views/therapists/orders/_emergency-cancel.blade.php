{{-- PBI 20: batal darurat. $prefix (opsional) menjaga id HTML tetap unik. --}}
@php($idp = isset($prefix) ? $prefix.'-' : '')
<form method="POST" action="{{ route('therapist.orders.emergency-cancel', $order) }}">
    @csrf
    @method('PATCH')
    <div class="form-group">
        <label for="{{ $idp }}darurat-{{ $order->id }}" class="form-label">Alasan pembatalan darurat</label>
        <textarea id="{{ $idp }}darurat-{{ $order->id }}" name="reason" class="form-control" required minlength="5" maxlength="500" aria-describedby="{{ $idp }}darurat-hint-{{ $order->id }}"></textarea>
        <p id="{{ $idp }}darurat-hint-{{ $order->id }}" class="form-hint">DP pelanggan dikembalikan penuh dan slot dilepas kembali.</p>
    </div>
    <button type="submit" class="btn btn-danger" aria-label="Batalkan darurat pesanan {{ $order->order_number }}">Batalkan (darurat)</button>
</form>
