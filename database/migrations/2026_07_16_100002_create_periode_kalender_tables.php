<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 5)->unique()->comment('Kode periode format Feeder, mis. 20251');
            $table->string('tahun_ajaran', 9)->comment('Contoh: 2025/2026');
            $table->enum('semester', ['ganjil', 'genap', 'antara']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_aktif')->default(false)->comment('Hanya satu periode aktif pada satu waktu');
            $table->timestamps();
        });

        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode')->cascadeOnDelete();
            $table->enum('kegiatan', [
                'herregistrasi',
                'krs',
                'perubahan_krs',
                'perkuliahan',
                'uts',
                'uas',
                'input_nilai',
                'yudisium',
                'wisuda',
                'libur',
                'lainnya',
            ]);
            $table->string('keterangan')->nullable();
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->timestamps();

            $table->index(['periode_id', 'kegiatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kalender_akademik');
        Schema::dropIfExists('periode');
    }
};
