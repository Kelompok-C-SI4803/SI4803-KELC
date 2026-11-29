<?php

namespace App\Notifications;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;

/**
 * PBI 15 — Terapis diberi tahu saat pelanggan memindahkan jadwal pesanan.
 */
class OrderRescheduledNotification extends Notification
{
    public function __construct(
        public Order $order,
        public string $oldDate,
        public string $oldTime,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $lama = Carbon::parse($this->oldDate)->format('d/m/Y').' pukul '.substr($this->oldTime, 0, 5);
        $baru = $this->order->booking_date->format('d/m/Y').' pukul '.substr($this->order->booking_time, 0, 5);

        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'message' => "Pesanan {$this->order->order_number} dijadwalkan ulang oleh pelanggan dari {$lama} WIB ke {$baru} WIB.",
            'old_date' => $this->oldDate,
            'old_time' => $this->oldTime,
        ];
    }
}
