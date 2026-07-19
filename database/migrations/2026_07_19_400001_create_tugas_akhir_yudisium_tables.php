<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_akhir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete()
                ->comment('Periode pengajuan');
            $table->enum('jenis', ['skripsi', 'tesis', 'disertasi'])->default('skripsi');
            $table->string('judul', 500);
            $table->string('judul_en', 500)->nullable();
            $table->enum('status', [
                'diajukan', 'bimbingan', 'sidang', 'revisi', 'selesai', 'dibatalkan',
            ])->default('diajukan');
            $table->foreignId('pembimbing1_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('pembimbing2_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('penguji1_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('penguji2_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->dateTime('jadwal_sidang')->nullable();
            $table->foreignId('ruang_sidang_id')->nullable()->constrained('ruang')->nullOnDelete();
            $table->decimal('nilai_sidang', 5, 2)->nullable();
            $table->string('nilai_huruf', 3)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'status']);
        });

        Schema::create('bimbingan_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_akhir_id')->constrained('tugas_akhir')->cascadeOnDelete();
            $table->date('tanggal');
            $table->text('topik')->comment('Bahasan/progress yang dikonsultasikan');
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete()
                ->comment('Pembimbing yang memvalidasi');
            $table->boolean('is_disetujui')->default(false);
            $table->timestamps();
        });

        Schema::create('yudisium', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->enum('status', ['diusulkan', 'ditetapkan'])->default('diusulkan');
            $table->decimal('ipk_final', 4, 2);
            $table->unsignedSmallInteger('total_sks');
            $table->string('predikat', 30)->nullable()->comment('Memuaskan / Sangat Memuaskan / Dengan Pujian');
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_yudisium')->nullable();
            $table->date('tanggal_wisuda')->nullable();
            $table->string('nomor_ijazah')->nullable()->comment('PIN — Penomoran Ijazah Nasional');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yudisium');
        Schema::dropIfExists('bimbingan_log');
        Schema::dropIfExists('tugas_akhir');
    }
};
