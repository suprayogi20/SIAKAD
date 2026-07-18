<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feeder_sync_log', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch')->comment('Satu batch = satu kali klik sinkron');
            $table->string('entitas', 40)->comment('prodi/kurikulum/mata_kuliah/mahasiswa/kelas/peserta/nilai/akm');
            $table->string('aksi', 20)->comment('insert/update/map');
            $table->unsignedBigInteger('record_id')->nullable()->comment('ID record lokal');
            $table->string('label')->nullable()->comment('NIM/kode agar log terbaca manusia');
            $table->boolean('sukses');
            $table->text('pesan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entitas', 'sukses']);
            $table->index('batch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeder_sync_log');
    }
};
