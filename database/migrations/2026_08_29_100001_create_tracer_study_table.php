<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tracer study alumni — set inti pertanyaan yang umum dipakai perguruan
     * tinggi Indonesia (status bekerja, masa tunggu, kesesuaian bidang, gaji
     * pertama). BUKAN klaim identik dengan instrumen resmi F1-F21
     * Kemendikbud — dokumen resminya tidak tersedia untuk dirujuk persis.
     * Satu baris per alumnus per tahun survei (ditelusuri dari tahun lulus,
     * biasa disurvei di tahun ke-1 dan ke-2 setelah lulus).
     */
    public function up(): void
    {
        Schema::create('tracer_study', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun_survei');
            $table->enum('status_kerja', [
                'bekerja_penuh_waktu', 'bekerja_paruh_waktu', 'wiraswasta',
                'melanjutkan_studi', 'belum_bekerja_mencari', 'belum_bekerja_tidak_mencari',
            ]);
            $table->string('nama_instansi')->nullable();
            $table->string('bidang_instansi')->nullable();
            $table->string('jabatan')->nullable();
            $table->enum('kesesuaian_bidang', [
                'sangat_sesuai', 'sesuai', 'cukup_sesuai', 'kurang_sesuai', 'tidak_sesuai',
            ])->nullable();
            $table->unsignedSmallInteger('waktu_tunggu_bulan')->nullable()->comment('Bulan sejak yudisium sampai kerja pertama');
            $table->unsignedBigInteger('gaji_pertama')->nullable()->comment('Rupiah/bulan, opsional');
            $table->date('tanggal_mulai_kerja')->nullable();
            $table->string('email_kontak')->nullable();
            $table->string('hp_kontak', 20)->nullable();
            $table->text('saran_almamater')->nullable();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'tahun_survei']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_study');
    }
};
