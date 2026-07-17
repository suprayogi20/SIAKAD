<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            // NIK dienkripsi di level aplikasi (cast 'encrypted'), butuh ruang lebih dari 16 char
            $table->text('nik')->nullable()->comment('Terenkripsi (cast encrypted); wajib untuk Feeder')->change();
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->change();
        });
    }
};
