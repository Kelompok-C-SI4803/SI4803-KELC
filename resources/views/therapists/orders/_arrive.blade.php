{{-- PBI 19: tombol "Saya sudah tiba". --}}
<form method="POST" action="{{ route('therapist.orders.arrive', $order) }}">
    @csrf
    @method('PATCH')
    <button type="submit" class="btn btn-primary" aria-label="Saya sudah tiba untuk pesanan {{ $order->order_number }}">Saya sudah tiba</button>
</form>
