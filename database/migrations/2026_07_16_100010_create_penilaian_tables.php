<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Komponen penilaian per kelas (Tugas, UTS, UAS, Praktikum, ...) + bobot persen
        Schema::create('komponen_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->cascadeOnDelete();
            $table->string('nama', 50);
            $table->decimal('bobot', 5, 2)->comment('Persen; total per kelas harus 100');
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['kelas_kuliah_id', 'nama']);
        });

        // Nilai mentah per mahasiswa per komponen
        Schema::create('nilai_komponen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_detail_id')->constrained('krs_detail')->cascadeOnDelete();
            $table->foreignId('komponen_nilai_id')->constrained('komponen_nilai')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2)->comment('Skala 0-100');
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['krs_detail_id', 'komponen_nilai_id']);
        });

        // Berita acara perubahan nilai setelah dikunci (wajib teraudit)
        Schema::create('perubahan_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_detail_id')->constrained('krs_detail')->cascadeOnDelete();
            $table->string('nilai_huruf_lama', 3)->nullable();
            $table->string('nilai_huruf_baru', 3);
            $table->text('alasan');
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_nilai');
        Schema::dropIfExists('nilai_komponen');
        Schema::dropIfExists('komponen_nilai');
    }
};
