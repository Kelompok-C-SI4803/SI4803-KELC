<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('users')->onDelete('cascade');
            $table->text('medical_notes')->nullable()->comment('Catatan kondisi fisik/medis (terenkripsi)');
            $table->string('focus_areas')->nullable()->comment('Bagian tubuh yang perlu penanganan (misal: punggung, bahu)');
            $table->text('contraindications')->nullable()->comment('Kontraindikasi (misal: patah tulang, riwayat operasi)');
            $table->boolean('allow_therapist_access')->default(true)->comment('Izin akses catatan untuk terapis yang dibooking');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_health_records');
    }
};
