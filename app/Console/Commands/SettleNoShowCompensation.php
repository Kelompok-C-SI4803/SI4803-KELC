<?php

namespace App\Console\Commands;

use App\Services\OrderNoShowService;
use Illuminate\Console\Command;

class SettleNoShowCompensation extends Command
{
    protected $signature = 'orders:settle-no-show';

    protected $description = 'Selesaikan kompensasi pelanggan tidak ada di lokasi yang tidak dibantah dalam batas waktu';

    public function handle(OrderNoShowService $service): int
    {
        $jumlah = $service->settleOverdueReports();

        $this->info("Kompensasi no-show diselesaikan: {$jumlah} pesanan.");

        return self::SUCCESS;
    }
}
