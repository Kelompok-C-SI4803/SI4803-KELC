<?php

namespace App\Console\Commands;

use App\Models\TherapistProfile;
use Illuminate\Console\Command;

class RecalculateTherapistRatings extends Command
{
    protected $signature = 'ratings:recalculate';

    protected $description = 'Hitung ulang average_rating dan total_reviews semua terapis dari ulasan yang tampil';

    public function handle(): int
    {
        $count = 0;

        TherapistProfile::query()->chunkById(100, function ($profiles) use (&$count) {
            foreach ($profiles as $profile) {
                $profile->recalculateRating();
                $count++;
            }
        });

        $this->info("Rating {$count} terapis sudah dihitung ulang.");

        return self::SUCCESS;
    }
}
