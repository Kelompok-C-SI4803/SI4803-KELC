<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('time_slots')
            ->select('therapist_profile_id', 'slot_date', 'start_time', DB::raw('MIN(id) as keep_id'))
            ->groupBy('therapist_profile_id', 'slot_date', 'start_time')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $row) {
            DB::table('time_slots')
                ->where('therapist_profile_id', $row->therapist_profile_id)
                ->where('slot_date', $row->slot_date)
                ->where('start_time', $row->start_time)
                ->where('id', '!=', $row->keep_id)
                ->delete();
        }

        Schema::table('time_slots', function (Blueprint $table) {
            $table->unique(['therapist_profile_id', 'slot_date', 'start_time'], 'time_slots_unique_slot');
        });
    }

    public function down(): void
    {
        Schema::table('time_slots', function (Blueprint $table) {
            $table->dropUnique('time_slots_unique_slot');
        });
    }
};
