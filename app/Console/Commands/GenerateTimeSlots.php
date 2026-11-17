<?php

namespace App\Console\Commands;

use App\Models\TherapistProfile;
use App\Services\TimeSlotGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('slots:generate')]
#[Description('Buat slot waktu 14 hari ke depan untuk semua terapis approved')]
class GenerateTimeSlots extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(TimeSlotGenerator $generator): int
    {
        $count = 0;

        TherapistProfile::query()
            ->where('status', 'approved')
            ->whereHas('schedules')
            ->each(function (TherapistProfile $profile) use ($generator, &$count) {
                $generator->generate($profile);
                $count++;
            });

        $this->info("Slot diperbarui untuk {$count} terapis.");

        return self::SUCCESS;
    }
}
