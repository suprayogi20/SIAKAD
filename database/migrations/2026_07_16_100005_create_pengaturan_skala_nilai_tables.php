<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('Contoh: format_nim, sks_maks_default, syarat_kehadiran_ujian');
            $table->jsonb('value');
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('skala_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studi')->cascadeOnDelete()
                ->comment('NULL berarti berlaku global institusi');
            $table->decimal('nilai_min', 5, 2);
            $table->decimal('nilai_maks', 5, 2);
            $table->string('huruf', 3)->comment('A, A-, B+, dst.');
            $table->decimal('mutu', 3, 2)->comment('Bobot mutu, mis. 4.00');
            $table->boolean('is_lulus')->default(true);
            $table->timestamps();

            $table->unique(['program_studi_id', 'huruf']);
        });

        // Aturan SKS maksimum berdasarkan rentang IPS semester sebelumnya
        Schema::create('aturan_sks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studi')->cascadeOnDelete()
                ->comment('NULL berarti berlaku global institusi');
            $table->decimal('ips_min', 4, 2);
            $table->decimal('ips_maks', 4, 2);
            $table->unsignedTinyInteger('sks_maks');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_sks');
        Schema::dropIfExists('skala_nilai');
        Schema::dropIfExists('pengaturan');
    }
};
