<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nidn', 10)->nullable()->unique();
            $table->string('nidk', 10)->nullable()->unique();
            $table->string('nuptk', 16)->nullable();
            $table->string('nip', 30)->nullable()->comment('Nomor induk pegawai internal');
            $table->string('nama');
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->foreignId('program_studi_id')->nullable()->constrained('program_studi')->nullOnDelete()->comment('Homebase');
            $table->enum('status_kepegawaian', ['tetap', 'tidak_tetap', 'kontrak'])->default('tetap');
            $table->string('jabatan_fungsional', 50)->nullable()->comment('Asisten Ahli/Lektor/Lektor Kepala/Guru Besar');
            $table->string('pendidikan_terakhir', 10)->nullable()->comment('S2/S3');
            $table->string('email')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->uuid('id_feeder')->nullable()->unique()->comment('id_dosen di Neo Feeder');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
