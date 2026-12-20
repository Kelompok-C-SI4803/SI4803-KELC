<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('service_latitude', 10, 7)->nullable()->after('service_address')
                ->comment('PPLKELC-30: titik lokasi layanan (peta OSM)');
            $table->decimal('service_longitude', 10, 7)->nullable()->after('service_latitude');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('saved_latitude', 10, 7)->nullable()->after('saved_address')
                ->comment('PPLKELC-30: titik lokasi tersimpan pelanggan');
            $table->decimal('saved_longitude', 10, 7)->nullable()->after('saved_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['saved_latitude', 'saved_longitude']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['service_latitude', 'service_longitude']);
        });
    }
};
