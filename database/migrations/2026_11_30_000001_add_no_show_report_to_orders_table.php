<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('no_show_reported_at')->nullable()->after('end_requested_at');
            $table->text('no_show_note')->nullable()->after('no_show_reported_at');
            $table->timestamp('no_show_disputed_at')->nullable()->after('no_show_note');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['no_show_reported_at', 'no_show_note', 'no_show_disputed_at']);
        });
    }
};
