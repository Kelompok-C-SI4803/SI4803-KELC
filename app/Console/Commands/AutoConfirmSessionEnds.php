<?php

namespace App\Console\Commands;

use App\Services\OrderSessionService;
use Illuminate\Console\Command;

/**
 * PBI 24 AC2 — Konfirmasi otomatis selesai sesi bila pelanggan tidak merespons.
 */
class AutoConfirmSessionEnds extends Command
{
    protected $signature = 'orders:auto-confirm-end';

    protected $description = 'Selesaikan otomatis sesi yang permintaan selesainya belum dikonfirmasi pelanggan dalam batas waktu';

    public function handle(OrderSessionService $service): int
    {
        $jumlah = $service->autoConfirmOverdueEnds();

        $this->info("Sesi diselesaikan otomatis: {$jumlah} pesanan.");

        return self::SUCCESS;
    }
}
