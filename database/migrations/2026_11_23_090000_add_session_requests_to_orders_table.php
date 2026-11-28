<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PBI 23 & 24 — Permintaan mulai/selesai dari terapis yang menunggu konfirmasi pelanggan.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('start_requested_at')->nullable()->after('started_at');
            $table->timestamp('end_requested_at')->nullable()->after('start_requested_at');
            $table->boolean('completed_automatically')->default(false)->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['start_requested_at', 'end_requested_at', 'completed_automatically']);
        });
    }
};
