<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_profile_id')->constrained('therapist_profiles')->onDelete('cascade');
            $table->date('slot_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['available', 'blocked', 'booked'])->default('available')->index();
            $table->timestamps();

            $table->index(['therapist_profile_id', 'slot_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
