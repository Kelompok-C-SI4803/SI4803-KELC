{{-- PBI 23 & 24: tombol terapis untuk memulai / menyelesaikan sesi --}}
@if ($order->status === 'therapist_arrived')
    @if ($order->start_requested_at)
        <p role="status"><strong>Permintaan mulai sudah dikirim.</strong> Menunggu pelanggan mengonfirmasi mulai sesi.</p>
    @else
        <p>Anda sudah menandai tiba.</p>
        <form method="POST" action="{{ route('therapist.orders.start', $order) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-primary" aria-label="Mulai sesi untuk pesanan {{ $order->order_number }}">Mulai sesi</button>
        </form>
    @endif
@elseif ($order->status === 'in_progress')
    @if ($order->end_requested_at)
        <p role="status">
            <strong>Permintaan selesai sudah dikirim.</strong> Menunggu pelanggan mengonfirmasi.
            Bila tidak dikonfirmasi dalam sekitar {{ \App\Services\OrderSessionService::autoConfirmMinutes() }} menit, sesi selesai otomatis.
        </p>
    @else
        <p role="status">
            <strong>Sesi berlangsung</strong>{{ $order->started_at ? ' sejak '.$order->started_at->setTimezone(\App\Models\Order::TIMEZONE)->format('H:i').' WIB' : '' }}.
        </p>
        @php($palingAwal = \App\Services\OrderSessionService::earliestEnd($order))
        @if ($palingAwal && now()->lessThan($palingAwal))
            <p class="form-hint" role="note">
                Tombol selesai aktif mulai {{ $palingAwal->setTimezone(\App\Models\Order::TIMEZONE)->format('H:i') }} WIB,
                sesuai durasi pesanan {{ $order->duration_minutes }} menit.
            </p>
        @else
            <form method="POST" action="{{ route('therapist.orders.end', $order) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-primary" aria-label="Selesaikan sesi untuk pesanan {{ $order->order_number }}">Selesaikan sesi</button>
            </form>
        @endif
    @endif
@endif