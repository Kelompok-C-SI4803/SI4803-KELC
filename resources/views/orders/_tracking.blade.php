{{-- PBI 25 AC3: pelanggan melacak perjalanan terapis --}}
@if ($order->driver_tracking_url && in_array($order->status, ['confirmed', 'therapist_arrived'], true))
    <p>
        <a class="btn btn-primary" href="{{ $order->driver_tracking_url }}" target="_blank" rel="noopener noreferrer">Lacak perjalanan terapis</a>
    </p>
@endif