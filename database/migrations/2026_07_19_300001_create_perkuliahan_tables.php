<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Berita Acara Perkuliahan — satu baris per pertemuan
        Schema::create('pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->text('materi')->comment('Materi/bahasan yang diajarkan (BAP)');
            $table->enum('metode', ['offline', 'online'])->default('offline');
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete()
                ->comment('Pengajar aktual — bisa dosen pengganti');
            $table->timestamps();

            $table->unique(['kelas_kuliah_id', 'pertemuan_ke']);
        });

        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('pertemuan')->cascadeOnDelete();
            $table->foreignId('krs_detail_id')->constrained('krs_detail')->cascadeOnDelete();
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa'])->default('hadir');
            $table->timestamps();

            $table->unique(['pertemuan_id', 'krs_detail_id']);
        });

        Schema::create('jadwal_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->cascadeOnDelete();
            $table->enum('jenis', ['uts', 'uas']);
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('ruang_id')->nullable()->constrained('ruang')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kelas_kuliah_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_ujian');
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('pertemuan');
    }
};
