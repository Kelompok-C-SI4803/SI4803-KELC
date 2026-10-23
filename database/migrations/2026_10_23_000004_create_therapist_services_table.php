<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('therapist_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_profile_id')->constrained('therapist_profiles')->onDelete('cascade');
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->decimal('price', 10, 2)->comment('Tarif khusus yang ditentukan terapis');
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->boolean('is_offered')->default(true)->index();
            $table->timestamps();

            $table->unique(['therapist_profile_id', 'service_id'], 'therapist_service_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('therapist_services');
    }
};
