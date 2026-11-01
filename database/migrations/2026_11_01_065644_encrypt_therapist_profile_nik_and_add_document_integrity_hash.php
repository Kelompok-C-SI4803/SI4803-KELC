<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('therapist_profiles', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
        });

        DB::table('therapist_profiles')
            ->whereNotNull('nik')
            ->where('nik', '<>', '')
            ->orderBy('id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    DB::table('therapist_profiles')
                        ->where('id', $profile->id)
                        ->update(['nik' => Crypt::encryptString($profile->nik)]);
                }
            });

        Schema::table('therapist_documents', function (Blueprint $table) {
            $table->string('integrity_hash', 64)->nullable()->after('file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('therapist_profiles')
            ->whereNotNull('nik')
            ->where('nik', '<>', '')
            ->orderBy('id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    DB::table('therapist_profiles')
                        ->where('id', $profile->id)
                        ->update(['nik' => Crypt::decryptString($profile->nik)]);
                }
            });

        Schema::table('therapist_profiles', function (Blueprint $table) {
            $table->string('nik', 32)->nullable()->change();
        });

        Schema::table('therapist_documents', function (Blueprint $table) {
            $table->dropColumn('integrity_hash');
        });
    }
};
