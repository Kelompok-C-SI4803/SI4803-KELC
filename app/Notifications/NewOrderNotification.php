<?php

namespace App\Notifications;

/**
 * PBI 22 — Pesanan baru masuk ke terapis.
 */
class NewOrderNotification extends BaseOrderNotification
{
    protected function message(): string
    {
        return 'Pesanan baru '.$this->order->order_number.' untuk '.$this->order->booking_date->format('d/m/Y').' pukul '.substr($this->order->booking_time, 0, 5).' menunggu persetujuan Anda.';
    }
}
