@if ($order->canBeRescheduledByCustomer())
    <p>
        <a class="btn btn-secondary" href="{{ route('orders.reschedule.create', $order) }}" aria-label="Jadwal ulang pesanan {{ $order->order_number }}">Jadwal ulang</a>
    </p>
    <p class="form-hint">
        Jadwal ulang bisa dilakukan sampai
        {{ $order->cancellationDeadline()->locale('id')->translatedFormat('d F Y, H:i') }} WIB. DP tidak berubah.
    </p>
@elseif (in_array($order->status, \App\Models\Order::CUSTOMER_CANCELLABLE_STATUSES, true))
    <p class="form-hint" role="note">
        Jadwal ulang tidak tersedia lagi karena jadwal kurang dari 2 hari lagi.
    </p>
@endif