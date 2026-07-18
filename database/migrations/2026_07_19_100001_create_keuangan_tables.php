<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_biaya', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama')->comment('SPP/UKT, praktikum, ujian, wisuda, dll.');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // Tarif per jenis biaya; NULL prodi/angkatan = berlaku umum.
        // Saat generate dipilih tarif paling spesifik.
        Schema::create('tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_biaya_id')->constrained('jenis_biaya')->cascadeOnDelete();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studi')->cascadeOnDelete();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->unsignedBigInteger('nominal')->comment('Rupiah penuh, tanpa sen');
            $table->timestamps();

            $table->unique(['jenis_biaya_id', 'program_studi_id', 'angkatan']);
        });

        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique()->comment('Format TGH-{periode}-{nim}');
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->unsignedBigInteger('total');
            $table->enum('status', ['belum_bayar', 'sebagian', 'lunas', 'dibatalkan'])->default('belum_bayar');
            $table->date('jatuh_tempo');
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'periode_id']);
            $table->index(['periode_id', 'status']);
        });

        Schema::create('tagihan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->foreignId('jenis_biaya_id')->nullable()->constrained('jenis_biaya')->nullOnDelete();
            $table->string('nama')->comment('Salinan nama biaya saat tagihan dibuat');
            $table->bigInteger('nominal')->comment('Negatif untuk potongan/beasiswa');
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->enum('metode', ['tunai', 'transfer', 'virtual_account', 'lainnya'])->default('transfer');
            $table->date('tanggal');
            $table->string('referensi')->nullable()->comment('No. bukti transfer / referensi VA');
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('tagihan_detail');
        Schema::dropIfExists('tagihan');
        Schema::dropIfExists('tarif');
        Schema::dropIfExists('jenis_biaya');
    }
};
