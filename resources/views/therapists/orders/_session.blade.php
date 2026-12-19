{{-- PBI 23 & 24: tombol terapis untuk memulai / menyelesaikan sesi --}}
@php($idp = isset($prefix) ? $prefix.'-' : '')
@if ($order->status === 'therapist_arrived')
    @if ($order->start_requested_at)
        <p role="status"><strong>Permintaan mulai sudah dikirim.</strong> Menunggu pelanggan mengonfirmasi mulai sesi.</p>
    @elseif ($order->hasPendingNoShowReport())
        {{-- PBI 17 & 18: laporan terkirim, menunggu bantahan pelanggan --}}
        <p role="status">
            <strong>Laporan pelanggan tidak ada di lokasi sudah dikirim.</strong>
            Pelanggan bisa membantah sampai {{ \App\Services\OrderNoShowService::disputeDeadline($order)->setTimezone(\App\Models\Order::TIMEZONE)->format('H:i') }} WIB.
            Tanpa bantahan, DP menjadi kompensasi Anda (dipotong komisi platform).
        </p>
    @else
        <p>Anda sudah menandai tiba.</p>
        @if ($order->no_show_disputed_at)
            <p role="alert"><strong>Pelanggan membantah dan menyatakan ada di lokasi.</strong> Silakan mulai sesi.</p>
        @endif
        <form method="POST" action="{{ route('therapist.orders.start', $order) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-primary" aria-label="Mulai sesi untuk pesanan {{ $order->order_number }}">Mulai sesi</button>
        </form>

        {{-- PBI 18: lapor pelanggan tidak ada di lokasi --}}
        @if ($order->no_show_disputed_at === null)
            @if ($order->canReportNoShow())
                <form method="POST" action="{{ route('therapist.orders.no-show', $order) }}">
                    @csrf
                    @method('PATCH')
                    <label for="{{ $idp }}keterangan-{{ $order->id }}" class="form-label">Keterangan pelanggan tidak ada di lokasi</label>
                    <textarea id="{{ $idp }}keterangan-{{ $order->id }}" name="keterangan" class="form-control" required minlength="10" maxlength="500"></textarea>
                    <button type="submit" class="btn btn-danger" aria-label="Laporkan pelanggan tidak ada di lokasi untuk pesanan {{ $order->order_number }}">Pelanggan tidak ada di lokasi</button>
                </form>
            @else
                <p class="form-hint" role="note">
                    Tombol "Pelanggan tidak ada di lokasi" aktif mulai {{ $order->noShowReportOpensAt()->format('H:i') }} WIB,
                    yaitu {{ \App\Models\Order::NO_SHOW_MINIMUM_WAIT_MINUTES }} menit setelah jadwal mulai.
                </p>
            @endif
        @endif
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