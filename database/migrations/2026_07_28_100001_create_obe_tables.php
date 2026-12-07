<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CPL — Capaian Pembelajaran Lulusan, didefinisikan per kurikulum (versi prodi)
        Schema::create('cpl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->cascadeOnDelete();
            $table->string('kode', 10)->comment('Mis. S1, P2, KU3, KK4 sesuai SN-Dikti');
            $table->enum('domain', ['sikap', 'pengetahuan', 'keterampilan_umum', 'keterampilan_khusus']);
            $table->text('deskripsi');
            $table->timestamps();

            $table->unique(['kurikulum_id', 'kode']);
        });

        // CPMK — Capaian Pembelajaran Mata Kuliah, turunan CPL yang dibebankan ke satu MK
        Schema::create('cpmk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('kode', 10)->comment('Mis. CPMK1, CPMK2');
            $table->text('deskripsi');
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'kode']);
        });

        // Matriks pembobotan CPMK terhadap CPL — satu CPMK bisa menyumbang ke beberapa CPL
        Schema::create('cpmk_cpl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpmk_id')->constrained('cpmk')->cascadeOnDelete();
            $table->foreignId('cpl_id')->constrained('cpl')->cascadeOnDelete();
            $table->decimal('bobot', 5, 2)->comment('Persen kontribusi CPMK ini terhadap CPL tsb');
            $table->timestamps();

            $table->unique(['cpmk_id', 'cpl_id']);
        });

        // Komponen nilai mengukur CPMK tertentu — dasar hitung ketercapaian
        Schema::table('komponen_nilai', function (Blueprint $table) {
            $table->foreignId('cpmk_id')->nullable()->after('kelas_kuliah_id')->constrained('cpmk')->nullOnDelete();
        });

        // RPS — Rencana Pembelajaran Semester, rencana per pertemuan pada satu MK
        Schema::create('rps_pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('pertemuan_ke');
            $table->foreignId('cpmk_id')->nullable()->constrained('cpmk')->nullOnDelete();
            $table->text('bahan_kajian');
            $table->string('metode_pembelajaran', 150)->nullable();
            $table->text('pengalaman_belajar')->nullable();
            $table->text('indikator_penilaian')->nullable();
            $table->decimal('bobot_penilaian', 5, 2)->nullable()->comment('Persen kontribusi pertemuan ini ke nilai akhir');
            $table->string('referensi')->nullable();
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'pertemuan_ke']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rps_pertemuan');
        Schema::table('komponen_nilai', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cpmk_id');
        });
        Schema::dropIfExists('cpmk_cpl');
        Schema::dropIfExists('cpmk');
        Schema::dropIfExists('cpl');
    }
};
