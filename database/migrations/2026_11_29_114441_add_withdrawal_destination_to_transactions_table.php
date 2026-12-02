<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('destination_provider', 32)->nullable()->after('payment_reference')
                ->comment('Penyedia e-wallet tujuan penarikan (gopay, ovo, dana, shopeepay)');
            $table->text('destination_account')->nullable()->after('destination_provider')
                ->comment('Nomor e-wallet tujuan penarikan (terenkripsi)');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['destination_provider', 'destination_account']);
        });
    }
};
