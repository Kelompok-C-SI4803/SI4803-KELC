<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/**
 * PBI 22 — Pelanggan membatalkan pesanan.
 */
class OrderCancelledNotification extends Notification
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
            'message' => 'Pesanan '.$this->order->order_number.' pada '.$this->order->booking_date->format('d/m/Y').' dibatalkan oleh pelanggan.',
        ];
    }
}
