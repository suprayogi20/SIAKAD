<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\ProgramStudi;
use Illuminate\Database\Seeder;

/**
 * Fakultas & program studi Universitas Islam Tazkia.
 *
 * Sumber: tazkia.ac.id (struktur fakultas & akreditasi) dan Wikipedia.
 * PERHATIAN: kode_pddikti diisi kode nomenklatur umum sebagai penampung —
 * WAJIB diverifikasi operator PDDIKTI terhadap data Neo Feeder sebelum
 * pelaporan (mudah diubah dari halaman Program Studi).
 */
class TazkiaSeeder extends Seeder
{
    public function run(): void
    {
        $struktur = [
            ['FEBS', 'Fakultas Ekonomi dan Bisnis Syariah', [
                ['60202', 'Ekonomi Syariah', 'S1', 'S.E.'],
                ['61217', 'Manajemen Bisnis Syariah', 'S1', 'S.E.', 'Unggul'],
                ['60218', 'Akuntansi Syariah', 'S1', 'S.Akun.'],
                ['61302', 'Bisnis Digital', 'S1', 'S.Bns.'],
            ]],
            ['FST', 'Fakultas Sains dan Teknologi', [
                ['57201', 'Sistem Informasi', 'S1', 'S.Kom.'],
                ['55201', 'Teknik Informatika', 'S1', 'S.Kom.'],
            ]],
            ['FH', 'Fakultas Hukum', [
                ['74234', 'Hukum Ekonomi Syariah', 'S1', 'S.H.'],
            ]],
            ['FKOM', 'Fakultas Komunikasi', [
                ['70201', 'Ilmu Komunikasi', 'S1', 'S.I.Kom.'],
            ]],
            ['FPEND', 'Fakultas Pendidikan', [
                ['87203', 'Tadris Ilmu Pengetahuan Sosial', 'S1', 'S.Pd.'],
            ]],
            ['PASCA', 'Sekolah Pascasarjana', [
                ['60102', 'Magister Ekonomi Syariah', 'S2', 'M.E.'],
                ['60118', 'Magister Akuntansi Syariah', 'S2', 'M.Ak.'],
                ['60001', 'Doktor Ekonomi Syariah', 'S3', 'Dr.'],
            ]],
        ];

        foreach ($struktur as [$kodeFakultas, $namaFakultas, $daftarProdi]) {
            $fakultas = Fakultas::updateOrCreate(
                ['kode' => $kodeFakultas],
                ['nama' => $namaFakultas, 'is_aktif' => true]
            );

            foreach ($daftarProdi as $prodi) {
                ProgramStudi::updateOrCreate(
                    ['kode_pddikti' => $prodi[0]],
                    [
                        'fakultas_id' => $fakultas->id,
                        'nama' => $prodi[1],
                        'jenjang' => $prodi[2],
                        'gelar_lulusan' => $prodi[3],
                        'akreditasi' => $prodi[4] ?? null,
                        'is_aktif' => true,
                    ]
                );
            }
        }
    }
}
