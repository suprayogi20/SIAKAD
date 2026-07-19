<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 60)->nullable()->unique()->comment('Nomor surat, terisi saat disetujui');
            $table->string('kode_verifikasi', 20)->unique()->comment('Kode untuk cek keaslian via QR');
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periode')->nullOnDelete();
            $table->enum('jenis', ['aktif_kuliah', 'cuti', 'keterangan_lulus', 'pengantar_penelitian', 'lainnya']);
            $table->string('keperluan')->nullable();
            $table->text('keterangan')->nullable()->comment('Detail dari mahasiswa');
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pengajuan');
    }
};
