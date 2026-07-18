<?php

namespace App\Services\Feeder;

use App\Models\Dosen;
use App\Models\ProgramStudi;
use Illuminate\Support\Str;

/**
 * Simulasi Neo Feeder untuk pengembangan/uji tanpa kredensial:
 * - Insert* mengembalikan UUID baru (seolah kunci dari Feeder)
 * - Get* mengembalikan data kosong (mapping akan membuat UUID lokal)
 * Semua panggilan dicatat agar bisa diperiksa di test.
 */
class FeederClientMock implements FeederClientInterface
{
    /** @var array<int, array{aksi: string, data: array}> */
    public array $panggilan = [];

    public function tesKoneksi(): string
    {
        return 'MODE SIMULASI — belum terhubung ke Neo Feeder sungguhan.';
    }

    public function act(string $aksi, array $data = []): array
    {
        $this->panggilan[] = ['aksi' => $aksi, 'data' => $data];

        if (str_starts_with($aksi, 'Insert')) {
            // Feeder mengembalikan primary key baru untuk record yang diinsert
            return [$this->namaKunci($aksi) => (string) Str::uuid()];
        }

        if (str_starts_with($aksi, 'Update') || str_starts_with($aksi, 'Delete')) {
            return [];
        }

        // Get* referensi: kembalikan data lokal ber-UUID agar mapping
        // bisa diuji end-to-end tanpa Feeder sungguhan
        return match ($aksi) {
            'GetProdi' => ProgramStudi::all()
                ->map(fn ($p) => ['id_prodi' => (string) Str::uuid(), 'kode_program_studi' => $p->kode_pddikti])
                ->all(),
            'GetListDosen' => Dosen::whereNotNull('nidn')->get()
                ->map(fn ($d) => ['id_dosen' => (string) Str::uuid(), 'nidn' => $d->nidn])
                ->all(),
            default => [],
        };
    }

    private function namaKunci(string $aksi): string
    {
        return match ($aksi) {
            'InsertBiodataMahasiswa' => 'id_mahasiswa',
            'InsertRiwayatPendidikanMahasiswa' => 'id_registrasi_mahasiswa',
            'InsertKurikulum' => 'id_kurikulum',
            'InsertMataKuliah' => 'id_matkul',
            'InsertKelasKuliah' => 'id_kelas_kuliah',
            'InsertDosenPengajarKelasKuliah' => 'id_aktivitas_mengajar',
            'InsertPesertaKelasKuliah' => 'id_peserta',
            'InsertPerkuliahanMahasiswa' => 'id_perkuliahan',
            default => 'id',
        };
    }
}
