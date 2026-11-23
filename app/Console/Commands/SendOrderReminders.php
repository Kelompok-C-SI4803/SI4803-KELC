<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Notifications\OrderReminderNotification;
use Illuminate\Console\Command;

/**
 * PBI 22 AC3 — Pengingat H-1 untuk terapis, dijalankan scheduler harian.
 */
class SendOrderReminders extends Command
{
    protected $signature = 'orders:remind';

    protected $description = 'Kirim notifikasi pengingat H-1 ke terapis untuk pesanan yang sudah dikonfirmasi';

    public function handle(): int
    {
        $besok = now(Order::TIMEZONE)->addDay()->toDateString();

        $orders = Order::query()
            ->with('therapistProfile.user')
            ->where('status', 'confirmed')
            ->whereDate('booking_date', $besok)
            ->get();

        foreach ($orders as $order) {
            $order->therapistProfile->user?->notify(new OrderReminderNotification($order));
        }

        $this->info("Pengingat terkirim: {$orders->count()} pesanan.");

        return self::SUCCESS;
    }
}
