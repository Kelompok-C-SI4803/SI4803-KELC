<?php

namespace App\Notifications;

use App\Services\OrderNoShowService;

class NoShowReportedNotification extends BaseOrderNotification
{
    protected function message(): string
    {
        return 'Terapis melaporkan Anda tidak ada di lokasi untuk pesanan '.$this->order->order_number
            .'. Bila Anda ada di lokasi, tekan "Saya ada di lokasi" di Pesanan Saya dalam '
            .OrderNoShowService::disputeMinutes().' menit.';
    }
}
