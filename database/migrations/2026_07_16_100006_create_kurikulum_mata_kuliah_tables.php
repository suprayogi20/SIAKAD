<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kurikulum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->constrained('program_studi')->restrictOnDelete();
            $table->string('kode', 20);
            $table->string('nama')->comment('Contoh: Kurikulum OBE 2024');
            $table->unsignedSmallInteger('tahun_mulai')->comment('Tahun angkatan pertama yang memakai');
            $table->unsignedSmallInteger('sks_lulus')->comment('Total SKS syarat lulus');
            $table->uuid('id_feeder')->nullable()->unique()->comment('id_kurikulum di Neo Feeder');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['program_studi_id', 'kode']);
        });

        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->restrictOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->string('nama_en')->nullable();
            $table->unsignedTinyInteger('sks_total');
            $table->unsignedTinyInteger('sks_tatap_muka')->default(0);
            $table->unsignedTinyInteger('sks_praktikum')->default(0);
            $table->unsignedTinyInteger('sks_praktik_lapangan')->default(0);
            $table->unsignedTinyInteger('sks_simulasi')->default(0);
            $table->unsignedTinyInteger('semester_paket')->nullable()->comment('Semester ideal MK diambil (1-14)');
            $table->enum('jenis', ['wajib', 'pilihan', 'wajib_peminatan', 'tugas_akhir'])->default('wajib');
            $table->enum('metode_penilaian', ['huruf', 'lulus_gagal'])->default('huruf')
                ->comment('lulus_gagal untuk MK MBKM/uji kompetensi per Permendikbudristek 53/2023');
            $table->uuid('id_feeder')->nullable()->unique()->comment('id_matkul di Neo Feeder');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kurikulum_id', 'kode']);
        });

        Schema::create('mata_kuliah_prasyarat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('prasyarat_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->enum('jenis', ['lulus', 'pernah_ambil', 'bersamaan'])->default('lulus');
            $table->string('nilai_minimal', 3)->nullable()->comment('Huruf minimal jika jenis=lulus, mis. C');
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'prasyarat_id']);
        });

        Schema::create('mata_kuliah_ekuivalensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete()
                ->comment('MK pada kurikulum baru');
            $table->foreignId('ekuivalen_id')->constrained('mata_kuliah')->cascadeOnDelete()
                ->comment('MK pada kurikulum lama yang diakui setara');
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'ekuivalen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah_ekuivalensi');
        Schema::dropIfExists('mata_kuliah_prasyarat');
        Schema::dropIfExists('mata_kuliah');
        Schema::dropIfExists('kurikulum');
    }
};
