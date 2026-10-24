<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('therapist_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_profile_id')->constrained('therapist_profiles')->onDelete('cascade');
            $table->unsignedTinyInteger('day_of_week')->comment('0=Minggu, 1=Senin, ..., 6=Sabtu');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_day_off')->default(false);
            $table->timestamps();

            $table->unique(['therapist_profile_id', 'day_of_week'], 'therapist_day_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('therapist_schedules');
    }
};
