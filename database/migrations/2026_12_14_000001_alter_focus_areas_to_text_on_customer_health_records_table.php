<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_health_records', function (Blueprint $table) {
            $table->text('focus_areas')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_health_records', function (Blueprint $table) {
            $table->string('focus_areas')->nullable()->change();
        });
    }
};
