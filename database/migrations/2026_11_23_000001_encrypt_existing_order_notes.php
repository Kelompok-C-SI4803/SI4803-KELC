<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')->whereNotNull('notes')->orderBy('id')->each(function ($row) {
            try {
                Crypt::decryptString($row->notes);
            } catch (DecryptException) {
                DB::table('orders')->where('id', $row->id)->update([
                    'notes' => Crypt::encryptString($row->notes),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('orders')->whereNotNull('notes')->orderBy('id')->each(function ($row) {
            try {
                DB::table('orders')->where('id', $row->id)->update([
                    'notes' => Crypt::decryptString($row->notes),
                ]);
            } catch (DecryptException) {
                // sudah plaintext
            }
        });
    }
};
