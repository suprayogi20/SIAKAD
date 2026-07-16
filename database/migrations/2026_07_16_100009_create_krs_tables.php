<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('krs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->enum('status', ['draft', 'diajukan', 'disetujui', 'revisi'])->default('draft');
            $table->unsignedTinyInteger('sks_maks')->comment('Batas SKS hasil hitung dari IPS semester sebelumnya, dibekukan saat KRS dibuat');
            $table->text('catatan_pa')->nullable()->comment('Catatan dosen PA saat menyetujui/meminta revisi');
            $table->timestamp('diajukan_pada')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('dosen')->nullOnDelete();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'periode_id']);
        });

        // Peserta kelas — satu baris per MK yang diambil; nilai akhir juga hidup di sini
        // (padanan "nilai perkuliahan" dan "peserta kelas kuliah" di Feeder)
        Schema::create('krs_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_id')->constrained('krs')->cascadeOnDelete();
            $table->foreignId('kelas_kuliah_id')->constrained('kelas_kuliah')->restrictOnDelete();
            $table->enum('status', ['aktif', 'batal'])->default('aktif');

            // Nilai akhir (diisi modul penilaian; JANGAN diubah langsung)
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->string('nilai_huruf', 3)->nullable();
            $table->decimal('nilai_mutu', 3, 2)->nullable();
            $table->enum('nilai_status', ['lulus', 'tidak_lulus'])->nullable()
                ->comment('Untuk MK bermetode lulus_gagal');
            $table->boolean('nilai_terkunci')->default(false);
            $table->timestamp('nilai_dikunci_pada')->nullable();

            $table->uuid('id_feeder')->nullable()->unique()->comment('id peserta/nilai di Neo Feeder');
            $table->timestamps();

            $table->unique(['krs_id', 'kelas_kuliah_id']);
            $table->index('kelas_kuliah_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('krs_detail');
        Schema::dropIfExists('krs');
    }
};
