<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/**
 * PBI 22 — Pengingat H-1 untuk pesanan yang sudah dikonfirmasi.
 */
class OrderReminderNotification extends Notification
{
    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{order_id: int, order_number: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'message' => 'Pengingat: besok '.$this->order->booking_date->format('d/m/Y').' pukul '.substr($this->order->booking_time, 0, 5).' Anda melayani pesanan '.$this->order->order_number.'.',
        ];
    }
}
