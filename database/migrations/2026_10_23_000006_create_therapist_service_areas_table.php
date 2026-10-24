<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('therapist_service_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_profile_id')->constrained('therapist_profiles')->onDelete('cascade');
            $table->foreignId('service_area_id')->constrained('service_areas')->onDelete('cascade');
            $table->decimal('transport_fee', 10, 2)->default(0.00)->comment('Biaya tambahan transportasi jika ada');
            $table->timestamps();

            $table->unique(['therapist_profile_id', 'service_area_id'], 'therapist_area_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('therapist_service_areas');
    }
};
