<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 36)->unique();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('type', [
                'down_payment',
                'final_payment',
                'cancellation_compensation',
                'refund',
                'withdrawal',
            ])->index();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 32)->comment('qris, bank_transfer, e_wallet');
            $table->enum('status', ['pending', 'settled', 'failed', 'refunded'])->default('pending')->index();
            $table->string('payment_reference')->nullable()->comment('ID referensi gateway');
            $table->timestamp('settled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
