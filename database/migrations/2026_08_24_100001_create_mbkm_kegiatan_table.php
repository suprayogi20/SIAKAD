<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MBKM (Permendikbudristek 53/2023) — satu kegiatan dikonversi ke SATU
     * mata kuliah bermetode lulus_gagal. Setelah difinalisasi, konversi
     * dituangkan sebagai kelas_kuliah individual + krs_detail seperti MK
     * biasa, supaya otomatis ikut alur nilai/AKM/transkrip/Feeder yang
     * sudah ada — tidak perlu pipa pelaporan baru.
     */
    public function up(): void
    {
        Schema::create('mbkm_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->enum('jenis', [
                'pertukaran_pelajar', 'magang', 'asistensi_mengajar', 'penelitian',
                'proyek_kemanusiaan', 'wirausaha', 'studi_independen', 'membangun_desa', 'lainnya',
            ]);
            $table->string('judul');
            $table->string('mitra')->comment('Institusi/perusahaan/desa mitra');
            $table->string('lokasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->foreignId('dosen_pembimbing_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedTinyInteger('sks_diajukan');
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'])->default('diajukan');
            $table->text('catatan_pembimbing')->nullable();

            // Diisi saat difinalisasi BAAK
            $table->foreignId('mata_kuliah_konversi_id')->nullable()->constrained('mata_kuliah')->nullOnDelete();
            $table->enum('nilai_status', ['lulus', 'tidak_lulus'])->nullable();
            $table->foreignId('krs_detail_id')->nullable()->unique()->constrained('krs_detail')->nullOnDelete();

            $table->timestamps();

            $table->index(['mahasiswa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mbkm_kegiatan');
    }
};
