@props(['status'])
@php
    $map = [
        'pending_approval' => ['Menunggu persetujuan', 'badge-warning'],
        'confirmed' => ['Dikonfirmasi', 'badge-info'],
        'therapist_arrived' => ['Terapis tiba', 'badge-info'],
        'in_progress' => ['Sesi berlangsung', 'badge-info'],
        'completed' => ['Selesai', 'badge-success'],
        'cancelled_by_customer' => ['Dibatalkan pelanggan', 'badge-danger'],
        'cancelled_by_therapist' => ['Dibatalkan terapis', 'badge-danger'],
        'customer_no_show' => ['Pelanggan tidak hadir', 'badge-danger'],
    ];
    [$label, $variant] = $map[$status] ?? [$status, 'badge-neutral'];
@endphp
<span {{ $attributes->class(['badge', 'order-badge', $variant]) }}><span class="sr-only">Status: </span>{{ $label }}</span>