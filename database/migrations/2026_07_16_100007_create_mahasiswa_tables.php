<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('nama');
            $table->string('nik', 16)->nullable()->comment('Wajib untuk pelaporan Feeder; dienkripsi di level aplikasi');
            $table->string('nisn', 10)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir');
            $table->string('agama', 20)->nullable();
            $table->string('nama_ibu')->comment('Wajib di Feeder (biodata)');
            $table->string('nama_ayah')->nullable();
            $table->text('alamat')->nullable();
            $table->string('kelurahan', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kota_kabupaten', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kode_pos', 5)->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('asal_sekolah')->nullable();

            $table->foreignId('program_studi_id')->constrained('program_studi')->restrictOnDelete();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->restrictOnDelete();
            $table->foreignId('dosen_pa_id')->nullable()->constrained('dosen')->nullOnDelete()
                ->comment('Dosen pembimbing akademik / wali');
            $table->unsignedSmallInteger('angkatan')->comment('Tahun masuk, mis. 2026');
            $table->string('jalur_masuk', 50)->nullable()->comment('Reguler/transfer/RPL/kerjasama');
            $table->enum('jenis_pendaftaran', ['baru', 'pindahan', 'alih_jenjang', 'rpl'])->default('baru');
            $table->date('tanggal_masuk');
            $table->unsignedTinyInteger('sks_diakui')->default(0)->comment('SKS transfer untuk mahasiswa pindahan');
            $table->string('pt_asal')->nullable();
            $table->enum('status', [
                'aktif', 'cuti', 'nonaktif', 'lulus', 'drop_out', 'undur_diri', 'pindah', 'meninggal',
            ])->default('aktif')->comment('Status terkini; riwayat per semester ada di mahasiswa_semester');

            $table->uuid('id_feeder')->nullable()->unique()->comment('id_mahasiswa (biodata) di Neo Feeder');
            $table->uuid('id_registrasi_feeder')->nullable()->unique()->comment('id_registrasi_mahasiswa (riwayat pendidikan) di Neo Feeder');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['program_studi_id', 'angkatan']);
            $table->index('status');
        });

        // AKM — Aktivitas Kuliah Mahasiswa per semester (dilaporkan ke Feeder)
        Schema::create('mahasiswa_semester', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $table->enum('status', [
                'aktif', 'cuti', 'nonaktif', 'kampus_merdeka', 'sedang_double_degree', 'lulus',
            ])->default('aktif');
            $table->unsignedTinyInteger('sks_semester')->default(0);
            $table->decimal('ips', 4, 2)->default(0);
            $table->unsignedSmallInteger('sks_total')->default(0)->comment('Kumulatif s.d. semester ini');
            $table->decimal('ipk', 4, 2)->default(0);
            $table->uuid('id_feeder')->nullable()->unique()->comment('id AKM di Neo Feeder');
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'periode_id']);
        });

        // Riwayat perubahan status (SK cuti, aktif kembali, DO, dsb.)
        Schema::create('mahasiswa_status_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periode')->nullOnDelete();
            $table->string('status_lama', 20);
            $table->string('status_baru', 20);
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_status_log');
        Schema::dropIfExists('mahasiswa_semester');
        Schema::dropIfExists('mahasiswa');
    }
};
