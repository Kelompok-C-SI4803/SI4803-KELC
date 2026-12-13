@php
    $zona = $order->cancellationZone();
    $kompensasi = $order->compensationIfCancelledNow();
@endphp

@if ($zona === 'free' || $zona === 'compensation')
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
                @if ($zona === 'free')
                    Pembatalan bisa dilakukan sampai
                    {{ $order->cancellationDeadline()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
                    Uang muka (DP) dikembalikan penuh.
                @else
                    Batas pembatalan tanpa potongan sudah lewat
                    ({{ $order->cancellationDeadline()->locale('id')->translatedFormat('d F Y, H:i') }} WIB).
                    Pesanan masih bisa dibatalkan sampai
                    {{ $order->cancellationCutoff()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
                @endif
            </p>
        </div>

        @if ($zona === 'compensation')
            <div class="alert alert-warning" role="note">
                <div>
                @if ($kompensasi > 0)
                    <p>
                        <strong>Peringatan:</strong> karena jadwal kurang dari {{ \App\Models\Order::CANCELLATION_DEADLINE_HOURS }} jam lagi,
                        {{ $order->cancellationCompensationPercentLabel() }}% dari DP
                        (Rp {{ number_format($kompensasi, 0, ',', '.') }}) menjadi kompensasi untuk terapis.
                        Sisanya Rp {{ number_format($order->paidDownPaymentAmount() - $kompensasi, 0, ',', '.') }}
                        dikembalikan kepada Anda.
                    </p>
                    <label class="check-row">
                        <input type="checkbox" name="acknowledge_compensation" value="1" required>
                        Saya mengerti dan setuju sebagian DP menjadi kompensasi terapis.
                    </label>
                @else
                    <p>DP belum dibayar, jadi tidak ada kompensasi untuk terapis.</p>
                @endif
                </div>
            </div>
        @endif

        <button type="submit" class="btn btn-danger">{{ $kompensasi > 0 ? 'Batalkan dengan kompensasi' : 'Batalkan pesanan' }}</button>
    </form>
@elseif ($zona === 'closed')
    <p class="form-hint" role="note">
        Pesanan ini tidak dapat dibatalkan lagi. Kebijakan pembatalan: tanpa potongan sampai
        {{ \App\Models\Order::CANCELLATION_DEADLINE_HOURS }} jam sebelum jadwal; setelahnya sampai
        {{ $order->cancellationCutoffHours() }} jam sebelum jadwal sebagian DP menjadi kompensasi terapis.
        Jadwal Anda kurang dari {{ $order->cancellationCutoffHours() }} jam lagi.
    </p>
@endif