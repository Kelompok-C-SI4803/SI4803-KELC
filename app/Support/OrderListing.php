<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * PPLKELC-34: satu aturan urutan daftar pesanan untuk pelanggan, terapis, dan admin.
 *
 * Pesanan aktif di atas (jadwal terdekat dulu); pesanan selesai atau batal di bawah
 * (terbaru dulu). Id menjadi penentu terakhir supaya pagination stabil.
 */
class OrderListing
{
    public const ACTIVE_STATUSES = [
        'pending_approval',
        'confirmed',
        'therapist_arrived',
        'in_progress',
    ];

    public static function applyDefaultOrder(Builder $query): Builder
    {
        $marks = implode(', ', array_fill(0, count(self::ACTIVE_STATUSES), '?'));
        $isActive = "orders.status IN ({$marks})";
        $bindings = self::ACTIVE_STATUSES;

        return $query
            ->orderByRaw("CASE WHEN {$isActive} THEN 0 ELSE 1 END ASC", $bindings)
            ->orderByRaw("CASE WHEN {$isActive} THEN orders.booking_date END ASC", $bindings)
            ->orderByRaw("CASE WHEN {$isActive} THEN orders.booking_time END ASC", $bindings)
            ->orderByRaw("CASE WHEN {$isActive} THEN NULL ELSE orders.booking_date END DESC", $bindings)
            ->orderByRaw("CASE WHEN {$isActive} THEN NULL ELSE orders.booking_time END DESC", $bindings)
            ->orderByDesc('orders.id');
    }
}
