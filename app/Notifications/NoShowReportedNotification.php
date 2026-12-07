<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\OrderNoShowService;
use Illuminate\Notifications\Notification;

class NoShowReportedNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'message' => 'Terapis melaporkan Anda tidak ada di lokasi untuk pesanan '.$this->order->order_number
                .'. Bila Anda ada di lokasi, tekan "Saya ada di lokasi" di Pesanan Saya dalam '
                .OrderNoShowService::disputeMinutes().' menit.',
        ];
    }
}
