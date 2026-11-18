@if (in_array($order->status, \App\Models\Order::CUSTOMER_CANCELLABLE_STATUSES, true))
    @if ($order->canBeCancelledByCustomer())
        <form method="POST" action="{{ route('orders.cancel', $order) }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="reason-{{ $order->id }}">Alasan pembatalan (opsional)</label>
                <textarea
                    class="form-control"
                    id="reason-{{ $order->id }}"
                    name="reason"
                    rows="2"
                    maxlength="500"
                    aria-describedby="batal-info-{{ $order->id }}"
                ></textarea>
                <p class="form-hint" id="batal-info-{{ $order->id }}">
                    Pembatalan bisa dilakukan sampai
                    {{ $order->cancellationDeadline()->translatedFormat('d F Y, H:i') }} WIB.
                    Uang muka (DP) dikembalikan penuh.
                </p>
            </div>

            <button type="submit" class="btn btn-danger">Batalkan pesanan</button>
        </form>
    @else
        <p class="form-hint" role="note">
            Pesanan ini tidak dapat dibatalkan lagi. Kebijakan pembatalan: pesanan hanya dapat
            dibatalkan paling lambat 2 hari (48 jam) sebelum jadwal. Jadwal Anda kurang dari 2 hari lagi.
        </p>
    @endif
@endif