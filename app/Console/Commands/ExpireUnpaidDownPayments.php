<?php

namespace App\Console\Commands;

use App\Models\Order;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * PBI 12 — Batalkan pesanan yang DP-nya tidak dibayar dalam batas waktu, lalu lepas slotnya.
 */
class ExpireUnpaidDownPayments extends Command
{
    protected $signature = 'orders:expire-unpaid-dp';

    protected $description = 'Batalkan otomatis pesanan pending_approval yang DP-nya belum dibayar melewati batas waktu';

    public function handle(): int
    {
        $batas = now()->subMinutes(Order::DP_PAYMENT_WINDOW_MINUTES);

        $kandidat = Order::query()
            ->where('status', 'pending_approval')
            ->where('created_at', '<=', $batas)
            ->whereDoesntHave('transactions', fn ($query) => $query
                ->where('type', 'down_payment')
                ->where('status', 'settled'))
            ->get();

        $dibatalkan = 0;

        foreach ($kandidat as $order) {
            try {
                DB::transaction(function () use ($order, &$dibatalkan) {
                    // Cek ulang dengan kunci baris: DP bisa saja baru masuk beberapa detik lalu.
                    $terkunci = Order::query()->lockForUpdate()->find($order->id);

                    if (! $terkunci || $terkunci->status !== 'pending_approval' || $terkunci->hasPaidDownPayment()) {
                        return;
                    }

                    $terkunci->cancel('customer', 'Dibatalkan otomatis: DP tidak dibayar dalam '.Order::DP_PAYMENT_WINDOW_MINUTES.' menit.');
                    $dibatalkan++;
                });
            } catch (DomainException) {
                // Status sudah berubah oleh proses lain; lewati.
            }
        }

        $this->info("Pesanan dibatalkan karena DP tidak dibayar: {$dibatalkan}.");

        return self::SUCCESS;
    }
}
