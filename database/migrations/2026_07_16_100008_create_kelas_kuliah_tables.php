<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->foreignId('program_studi_id')->constrained('program_studi')->restrictOnDelete()
                ->comment('Prodi penyelenggara kelas');
            $table->string('nama', 20)->comment('Nama kelas paralel: A, B, Karyawan-1, dst.');
            $table->unsignedSmallInteger('kuota');
            $table->unsignedSmallInteger('jumlah_peserta')->default(0)
                ->comment('Counter peserta aktif; diubah hanya dalam transaksi ber-lock saat KRS');
            $table->unsignedTinyInteger('jumlah_pertemuan_rencana')->default(16);
            $table->enum('mode_kuliah', ['offline', 'online', 'campuran'])->default('offline');
            $table->uuid('id_feeder')->nullable()->unique()->comment('id_kelas_kuliah di Neo Feeder');
            $table->boolean('is_terkunci')->default(false)->comment('Terkunci setelah periode KRS berakhir');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['periode_id', 'mata_kuliah_id', 'nama']);
        });

        // Dosen pengampu kelas (ajar dosen di Feeder); mendukung team teaching
        Schema::create('kelas_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->decimal('sks_diampu', 3, 1)->comment('Porsi SKS yang diampu (team teaching)');
            $table->unsignedTinyInteger('rencana_pertemuan')->default(16);
            $table->unsignedTinyInteger('realisasi_pertemuan')->default(0);
            $table->boolean('is_koordinator')->default(false);
            $table->uuid('id_feeder')->nullable()->unique()->comment('id aktivitas mengajar di Neo Feeder');
            $table->timestamps();

            $table->unique(['kelas_kuliah_id', 'dosen_id']);
        });

        Schema::create('kelas_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari')->comment('1=Senin ... 7=Minggu');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('ruang_id')->nullable()->constrained('ruang')->nullOnDelete()
                ->comment('NULL untuk kelas online');
            $table->timestamps();

            $table->index(['hari', 'jam_mulai']);
            $table->index('ruang_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_jadwal');
        Schema::dropIfExists('kelas_dosen');
        Schema::dropIfExists('kelas_kuliah');
    }
};
