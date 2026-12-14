<?php

namespace App\Notifications;

/**
 * PBI 22 — Pengingat H-1 untuk pesanan yang sudah dikonfirmasi.
 */
class OrderReminderNotification extends BaseOrderNotification
{
    protected function message(): string
    {
        return 'Pengingat: besok '.$this->order->booking_date->format('d/m/Y').' pukul '.substr($this->order->booking_time, 0, 5).' Anda melayani pesanan '.$this->order->order_number.'.';
    }
}
