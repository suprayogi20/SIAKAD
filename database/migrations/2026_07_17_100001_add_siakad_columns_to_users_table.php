<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name')
                ->comment('NIM untuk mahasiswa, NIDN/NIP untuk dosen & pegawai');
            $table->boolean('is_aktif')->default(true)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('is_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'is_aktif', 'last_login_at']);
        });
    }
};
