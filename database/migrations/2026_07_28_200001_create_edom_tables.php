<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bank pertanyaan EDOM — dikelola BAAK/admin, skala jawaban 1-5 tetap (Likert)
        Schema::create('edom_pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->text('teks');
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // Satu pengisian = satu mahasiswa mengevaluasi satu kelas yang diambilnya (anonim ke dosen —
        // identitas mahasiswa hanya bisa ditelusuri lewat krs_detail, tidak ditampilkan di sisi dosen)
        Schema::create('edom_pengisian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_detail_id')->unique()->constrained('krs_detail')->cascadeOnDelete();
            $table->text('komentar')->nullable();
            $table->timestamps();
        });

        Schema::create('edom_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edom_pengisian_id')->constrained('edom_pengisian')->cascadeOnDelete();
            $table->foreignId('edom_pertanyaan_id')->constrained('edom_pertanyaan')->restrictOnDelete();
            $table->unsignedTinyInteger('skor')->comment('Skala 1-5');
            $table->timestamps();

            $table->unique(['edom_pengisian_id', 'edom_pertanyaan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edom_jawaban');
        Schema::dropIfExists('edom_pengisian');
        Schema::dropIfExists('edom_pertanyaan');
    }
};
