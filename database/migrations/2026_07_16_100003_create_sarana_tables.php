<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->string('lokasi')->nullable();
            $table->timestamps();
        });

        Schema::create('ruang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')->constrained('gedung')->restrictOnDelete();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('kapasitas')->default(0);
            $table->enum('jenis', ['kelas', 'laboratorium', 'aula', 'lainnya'])->default('kelas');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruang');
        Schema::dropIfExists('gedung');
    }
};
