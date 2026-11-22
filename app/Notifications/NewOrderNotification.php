<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/**
 * PBI 22 — Pesanan baru masuk ke terapis.
 */
class NewOrderNotification extends Notification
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
            'message' => 'Pesanan baru '.$this->order->order_number.' untuk '.$this->order->booking_date->format('d/m/Y').' pukul '.substr($this->order->booking_time, 0, 5).' menunggu persetujuan Anda.',
        ];
    }
}
