<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('therapist_profile_id')->constrained('therapist_profiles')->onDelete('cascade');
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->date('booking_date')->index();
            $table->time('booking_time');
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->text('service_address');
            $table->text('notes')->nullable();
            
            // Financial details
            $table->decimal('total_amount', 10, 2);
            $table->decimal('down_payment_amount', 10, 2)->default(0.00);
            $table->decimal('remaining_amount', 10, 2)->default(0.00);
            $table->decimal('platform_commission', 10, 2)->default(0.00);
            $table->decimal('therapist_earning', 10, 2)->default(0.00);

            // Lifecycle statuses (PBI 11 - 24)
            $table->enum('status', [
                'pending_approval',       // Menunggu persetujuan terapis
                'confirmed',              // Disetujui terapis & DP terbayar
                'therapist_arrived',      // Terapis tiba di lokasi
                'in_progress',            // Start argo dimulai
                'completed',              // Sesi selesai & lunas
                'cancelled_by_customer',  // Dibatalkan pelanggan
                'cancelled_by_therapist', // Dibatalkan terapis darurat
                'customer_no_show'        // Pelanggan tidak hadir di lokasi
            ])->default('pending_approval')->index();

            $table->timestamp('started_at')->nullable()->comment('Waktu mulai sesi pijat (Start argo)');
            $table->timestamp('completed_at')->nullable()->comment('Waktu selesai sesi');
            $table->text('cancellation_reason')->nullable();
            $table->string('driver_tracking_url')->nullable()->comment('Integrasi pengantar pihak ketiga (Grab/Gojek)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
