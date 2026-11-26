{{-- PBI 23 & 24: pelanggan mengonfirmasi mulai / selesai sesi --}}
@if ($order->status === 'therapist_arrived')
    @if ($order->start_requested_at)
        <div class="alert alert-status" role="alert">
            <div>
                <strong>Terapis meminta memulai sesi.</strong>
                Konfirmasi bila terapis sudah ada di lokasi dan siap memulai.
            </div>
        </div>
        <form method="POST" action="{{ route('orders.confirm-start', $order) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-primary" aria-label="Konfirmasi mulai sesi pesanan {{ $order->order_number }}">Konfirmasi mulai sesi</button>
        </form>
    @else
        <p class="form-hint" role="status">Terapis sudah tiba. Menunggu terapis memulai sesi.</p>
    @endif
@elseif ($order->status === 'in_progress')
    @if ($order->end_requested_at)
        <div class="alert alert-status" role="alert">
            <div>
                <strong>Terapis menyatakan sesi sudah selesai.</strong>
                Bila tidak dikonfirmasi dalam sekitar {{ \App\Services\OrderSessionService::autoConfirmMinutes() }} menit, sesi dianggap selesai otomatis.
            </div>
        </div>
        <form method="POST" action="{{ route('orders.confirm-end', $order) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-primary" aria-label="Konfirmasi sesi selesai pesanan {{ $order->order_number }}">Konfirmasi sesi selesai</button>
        </form>
    @else
        <p class="form-hint" role="status">
            Sesi sedang berlangsung{{ $order->started_at ? ' sejak '.$order->started_at->setTimezone(\App\Models\Order::TIMEZONE)->format('H:i').' WIB' : '' }}.
        </p>
    @endif
@endif