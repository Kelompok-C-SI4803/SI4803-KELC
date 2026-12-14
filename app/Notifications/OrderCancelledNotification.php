<?php

namespace App\Notifications;

/**
 * PBI 22 — Pelanggan membatalkan pesanan.
 */
class OrderCancelledNotification extends BaseOrderNotification
{
    protected function message(): string
    {
        return 'Pesanan '.$this->order->order_number.' pada '.$this->order->booking_date->format('d/m/Y').' dibatalkan oleh pelanggan.';
    }
}
