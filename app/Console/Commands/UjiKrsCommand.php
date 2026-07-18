<?php

namespace App\Console\Commands;

use App\Models\Fakultas;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Services\KrsException;
use App\Services\KrsService;
use Illuminate\Console\Command;

/**
 * Perangkat load test "KRS war" — memastikan kuota kelas tidak pernah
 * kebobolan saat pengambilan serentak (validasi lockForUpdate).
 *
 * Pakai:
 *   php artisan siakad:uji-krs siapkan --mahasiswa=50 --kuota=10
 *   (jalankan `ambil` paralel dari shell)
 *   php artisan siakad:uji-krs periksa
 *   php artisan siakad:uji-krs bersihkan
 */
class UjiKrsCommand extends Command
{
    protected $signature = 'siakad:uji-krs {aksi : siapkan|ambil|periksa|bersihkan}
        {--mahasiswa=50 : Jumlah mahasiswa uji}
        {--kuota=10 : Kuota kelas uji}
        {--mahasiswa-id= : ID mahasiswa (untuk aksi ambil)}
        {--kelas-id= : ID kelas (untuk aksi ambil)}';

    protected $description = 'Load test pengambilan KRS serentak (uji race condition kuota)';

    private const PENANDA = 'UJIKRS';

    public function handle(KrsService $krsService): int
    {
        return match ($this->argument('aksi')) {
            'siapkan' => $this->siapkan(),
            'ambil' => $this->ambil($krsService),
            'periksa' => $this->periksa(),
            'bersihkan' => $this->bersihkan(),
            default => (int) $this->error('Aksi tidak dikenal.'),
        };
    }

    private function siapkan(): int
    {
        $jumlah = (int) $this->option('mahasiswa');
        $kuota = (int) $this->option('kuota');

        $fakultas = Fakultas::firstOrCreate(['kode' => self::PENANDA], ['nama' => 'Fakultas Uji KRS']);
        $prodi = ProgramStudi::firstOrCreate(
            ['kode_pddikti' => '99999'],
            ['fakultas_id' => $fakultas->id, 'nama' => 'Prodi Uji KRS', 'jenjang' => 'S1']
        );
        $kurikulum = Kurikulum::firstOrCreate(
            ['program_studi_id' => $prodi->id, 'kode' => self::PENANDA],
            ['nama' => 'Kurikulum Uji', 'tahun_mulai' => 2024, 'sks_lulus' => 144]
        );
        $periode = Periode::aktifSaatIni() ?? Periode::firstOrCreate(
            ['kode' => '20991'],
            ['tahun_ajaran' => '2099/2100', 'semester' => 'ganjil',
                'tanggal_mulai' => now(), 'tanggal_selesai' => now()->addMonths(5), 'is_aktif' => true]
        );
        KalenderAkademik::firstOrCreate(
            ['periode_id' => $periode->id, 'kegiatan' => 'krs', 'keterangan' => self::PENANDA],
            ['mulai' => now()->subHour(), 'selesai' => now()->addDay()]
        );
        $mk = MataKuliah::firstOrCreate(
            ['kurikulum_id' => $kurikulum->id, 'kode' => self::PENANDA],
            ['nama' => 'MK Uji KRS', 'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf']
        );
        $kelas = KelasKuliah::firstOrCreate(
            ['periode_id' => $periode->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'X'],
            ['program_studi_id' => $prodi->id, 'kuota' => $kuota]
        );
        $kelas->update(['kuota' => $kuota, 'jumlah_peserta' => 0]);
        $kelas->peserta()->delete();
        Krs::whereIn('mahasiswa_id', Mahasiswa::where('nim', 'like', self::PENANDA.'%')->pluck('id'))->delete();

        $ids = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $nim = self::PENANDA.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
            $ids[] = Mahasiswa::firstOrCreate(['nim' => $nim], [
                'nama' => "Mahasiswa Uji {$i}", 'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2005-01-01', 'nama_ibu' => 'Ibu Uji',
                'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
                'angkatan' => 2026, 'tanggal_masuk' => now()->toDateString(),
            ])->id;
        }

        $this->line("KELAS_ID={$kelas->id}");
        $this->line('MAHASISWA_IDS='.implode(' ', $ids));

        return self::SUCCESS;
    }

    private function ambil(KrsService $krsService): int
    {
        $mahasiswa = Mahasiswa::findOrFail((int) $this->option('mahasiswa-id'));
        $kelas = KelasKuliah::findOrFail((int) $this->option('kelas-id'));

        $krs = $krsService->bukaKrs($mahasiswa, $kelas->periode);

        try {
            $krsService->ambilKelas($krs, $kelas->id);
            $this->line("OK {$mahasiswa->nim}");
        } catch (KrsException $e) {
            $this->line("GAGAL {$mahasiswa->nim}: {$e->getMessage()}");
        }

        return self::SUCCESS;
    }

    private function periksa(): int
    {
        $kelas = KelasKuliah::whereHas('mataKuliah', fn ($q) => $q->where('kode', self::PENANDA))->first();
        if (! $kelas) {
            $this->error('Kelas uji tidak ditemukan — jalankan aksi siapkan dulu.');

            return self::FAILURE;
        }

        $peserta = $kelas->peserta()->where('status', 'aktif')->count();
        $this->info("Kuota: {$kelas->kuota} | Counter jumlah_peserta: {$kelas->jumlah_peserta} | Baris krs_detail: {$peserta}");

        if ($peserta === $kelas->jumlah_peserta && $peserta <= $kelas->kuota) {
            $this->info('LULUS ✓ — tidak ada kebocoran kuota, counter konsisten.');

            return self::SUCCESS;
        }

        $this->error('GAGAL ✗ — kuota bocor atau counter tidak konsisten!');

        return self::FAILURE;
    }

    private function bersihkan(): int
    {
        $mahasiswaIds = Mahasiswa::where('nim', 'like', self::PENANDA.'%')->pluck('id');
        Krs::whereIn('mahasiswa_id', $mahasiswaIds)->get()->each(function ($krs) {
            $krs->detail()->delete();
            $krs->delete();
        });
        Mahasiswa::whereIn('id', $mahasiswaIds)->forceDelete();
        $mk = MataKuliah::where('kode', self::PENANDA)->first();
        if ($mk) {
            KelasKuliah::where('mata_kuliah_id', $mk->id)->forceDelete();
            $mk->forceDelete();
        }
        KalenderAkademik::where('keterangan', self::PENANDA)->delete();
        Kurikulum::where('kode', self::PENANDA)->forceDelete();
        ProgramStudi::where('kode_pddikti', '99999')->forceDelete();
        Fakultas::where('kode', self::PENANDA)->forceDelete();
        Periode::where('kode', '20991')->delete();

        $this->info('Data uji dibersihkan.');

        return self::SUCCESS;
    }
}
