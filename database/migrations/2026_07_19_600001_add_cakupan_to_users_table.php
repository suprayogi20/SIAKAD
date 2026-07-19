<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Cakupan wewenang: kaprodi terikat ke satu prodi, dekan ke satu fakultas.
            // NULL untuk peran lintas-unit (admin, BAAK, dll.)
            $table->foreignId('program_studi_id')->nullable()->after('is_aktif')
                ->constrained('program_studi')->nullOnDelete();
            $table->foreignId('fakultas_id')->nullable()->after('program_studi_id')
                ->constrained('fakultas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_studi_id');
            $table->dropConstrainedForeignId('fakultas_id');
        });
    }
};
