<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Nilai awal konfigurasi institusi. Angka-angka di sini adalah default umum
 * perguruan tinggi Indonesia — WAJIB dikonfirmasi BAAK sebelum produksi
 * (lihat docs/KONFIGURASI-AKADEMIK.md).
 */
class KonfigurasiSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('skala_nilai')->insert([
            ['program_studi_id' => null, 'nilai_min' => 85, 'nilai_maks' => 100, 'huruf' => 'A',  'mutu' => 4.00, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 80, 'nilai_maks' => 84.99, 'huruf' => 'A-', 'mutu' => 3.70, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 75, 'nilai_maks' => 79.99, 'huruf' => 'B+', 'mutu' => 3.30, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 70, 'nilai_maks' => 74.99, 'huruf' => 'B',  'mutu' => 3.00, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 65, 'nilai_maks' => 69.99, 'huruf' => 'B-', 'mutu' => 2.70, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 60, 'nilai_maks' => 64.99, 'huruf' => 'C+', 'mutu' => 2.30, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 55, 'nilai_maks' => 59.99, 'huruf' => 'C',  'mutu' => 2.00, 'is_lulus' => true,  'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 40, 'nilai_maks' => 54.99, 'huruf' => 'D',  'mutu' => 1.00, 'is_lulus' => false, 'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'nilai_min' => 0,  'nilai_maks' => 39.99, 'huruf' => 'E',  'mutu' => 0.00, 'is_lulus' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('aturan_sks')->insert([
            ['program_studi_id' => null, 'ips_min' => 3.00, 'ips_maks' => 4.00, 'sks_maks' => 24, 'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'ips_min' => 2.50, 'ips_maks' => 2.99, 'sks_maks' => 21, 'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'ips_min' => 2.00, 'ips_maks' => 2.49, 'sks_maks' => 18, 'created_at' => $now, 'updated_at' => $now],
            ['program_studi_id' => null, 'ips_min' => 0.00, 'ips_maks' => 1.99, 'sks_maks' => 15, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $pengaturan = [
            ['key' => 'nama_institusi', 'value' => json_encode('Nama Perguruan Tinggi'), 'deskripsi' => 'Dipakai di kop dokumen'],
            ['key' => 'kode_pt', 'value' => json_encode(''), 'deskripsi' => 'Kode perguruan tinggi di PDDIKTI'],
            ['key' => 'format_nim', 'value' => json_encode('{tahun2}{kode_prodi}{urut4}'), 'deskripsi' => 'Pola generate NIM, mis. 26 + 61201 + 0001'],
            ['key' => 'sks_baru_default', 'value' => json_encode(20), 'deskripsi' => 'Batas SKS mahasiswa semester 1-2 (paket)'],
            ['key' => 'syarat_kehadiran_ujian', 'value' => json_encode(75), 'deskripsi' => 'Persentase kehadiran minimal untuk ikut UAS'],
            ['key' => 'ipk_minimal_lulus', 'value' => json_encode(['S1' => 2.00, 'D3' => 2.00, 'D4' => 2.00, 'S2' => 3.00, 'S3' => 3.00]), 'deskripsi' => 'Sesuai Permendikbudristek 53/2023'],
            ['key' => 'krs_wajib_persetujuan_pa', 'value' => json_encode(true), 'deskripsi' => 'KRS harus disetujui dosen PA sebelum final'],
            ['key' => 'krs_blokir_jika_belum_lunas', 'value' => json_encode(true), 'deskripsi' => 'Aktif setelah modul keuangan (Fase 2)'],
            ['key' => 'target_ketercapaian_cpl', 'value' => json_encode(70), 'deskripsi' => 'Ambang skor ketercapaian CPL (%) untuk dashboard OBE'],
        ];
        foreach ($pengaturan as $p) {
            DB::table('pengaturan')->insert($p + ['created_at' => $now, 'updated_at' => $now]);
        }
    }
}
