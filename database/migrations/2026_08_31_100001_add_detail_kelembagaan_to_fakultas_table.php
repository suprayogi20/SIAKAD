<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fakultas', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun_berdiri')->nullable()->after('nama_en');
            $table->string('email')->nullable()->after('tahun_berdiri');
            $table->string('gedung')->nullable()->after('email');
            $table->text('keterangan')->nullable()->after('gedung');
        });
    }

    public function down(): void
    {
        Schema::table('fakultas', function (Blueprint $table) {
            $table->dropColumn(['tahun_berdiri', 'email', 'gedung', 'keterangan']);
        });
    }
};
