<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fakultas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->string('nama_en')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('program_studi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fakultas_id')->constrained('fakultas')->restrictOnDelete();
            $table->string('kode_pddikti', 10)->unique()->comment('Kode prodi sesuai PDDIKTI');
            $table->string('nama');
            $table->string('nama_en')->nullable();
            $table->enum('jenjang', ['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi', 'Sp-1']);
            $table->string('akreditasi', 30)->nullable()->comment('Peringkat akreditasi terakhir');
            $table->date('akreditasi_berlaku_sampai')->nullable();
            $table->string('gelar_lulusan', 50)->nullable()->comment('Contoh: S.E., S.Kom.');
            $table->uuid('id_feeder')->nullable()->unique()->comment('id_prodi di Neo Feeder');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_studi');
        Schema::dropIfExists('fakultas');
    }
};
