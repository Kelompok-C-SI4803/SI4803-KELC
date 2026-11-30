<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('saved_service_area_id')->nullable()->after('phone')
                ->constrained('service_areas')->nullOnDelete()
                ->comment('R1: wilayah layanan tersimpan pelanggan');
            $table->text('saved_address')->nullable()->after('saved_service_area_id')
                ->comment('R1: alamat lengkap tersimpan pelanggan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('saved_service_area_id');
            $table->dropColumn('saved_address');
        });
    }
};
