<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Gedung;
use App\Models\JenisBiaya;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Ruang;
use App\Models\SkalaNilai;
use App\Models\Tarif;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Services\KeuanganService;
use App\Services\NilaiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data latihan end-to-end untuk SELURUH program studi:
 * kaprodi & dekan ter-scope, dosen, mahasiswa lintas angkatan,
 * kelas+jadwal, KRS, nilai+transkrip, tagihan, tugas akhir.
 * Idempoten longgar (kode/NIM/NIDN deterministik). JANGAN di produksi.
 */
class DemoSeeder extends Seeder
{
    private Periode $aktif;

    private Periode $lalu;

    private KeuanganService $keuangan;

    private NilaiService $nilai;

    private array $namaDepan = ['Rizky', 'Aisyah', 'Umar', 'Fatimah', 'Ali', 'Khadijah', 'Zaid', 'Maryam', 'Ibrahim', 'Nabila', 'Yusuf', 'Halimah', 'Salman', 'Ruqayyah', 'Hamzah', 'Sumayyah'];

    private array $namaBelakang = ['Ramadhan', 'Putri', 'Faruq', 'Zahra', 'Hasan', 'Salsabila', 'Abdullah', 'Hanifah', 'Malik', 'Rahma', 'Hakim', 'Saputra', 'Wibowo', 'Anggraini', 'Pratama', 'Nurjannah'];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoSeeder dilarang di produksi.');

            return;
        }

        $this->keuangan = app(KeuanganService::class);
        $this->nilai = app(NilaiService::class);

        // Pastikan struktur fakultas/prodi Tazkia ada
        $this->call(TazkiaSeeder::class);

        DB::transaction(function () {
            $this->siapkanPeriode();
            $this->siapkanSarana();
            JenisBiaya::firstOrCreate(['kode' => 'SPP'], ['nama' => 'SPP / UKT Semester', 'is_aktif' => true]);

            $this->siapkanDekan();

            $totalMhs = 0;
            foreach (ProgramStudi::where('is_aktif', true)->get() as $prodi) {
                $totalMhs += $this->isiProdi($prodi);
            }
            $this->command->info("Total mahasiswa demo: {$totalMhs}");
        });

        $this->command->info('DemoSeeder selesai untuk semua prodi.');
        $this->command->info('Password: dosen=dosen123, kaprodi=kaprodi123, dekan=dekan123, mahasiswa=tanggal lahir (ddmmyyyy).');
    }

    private function siapkanPeriode(): void
    {
        $this->lalu = Periode::firstOrCreate(['kode' => '20252'],
            ['tahun_ajaran' => '2025/2026', 'semester' => 'genap', 'tanggal_mulai' => '2026-02-01', 'tanggal_selesai' => '2026-07-15']);
        $this->aktif = Periode::firstOrCreate(['kode' => '20261'],
            ['tahun_ajaran' => '2026/2027', 'semester' => 'ganjil', 'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31']);
        Periode::where('is_aktif', true)->update(['is_aktif' => false]);
        Periode::whereKey($this->aktif->getKey())->update(['is_aktif' => true]);
        $this->aktif->refresh();

        foreach ([
            ['herregistrasi', now()->subDays(10), now()->subDays(3)],
            ['krs', now()->subDays(2), now()->addDays(12)],
            ['perubahan_krs', now()->addDays(13), now()->addDays(16)],
            ['perkuliahan', now()->subDay(), now()->addMonths(4)],
            ['uts', now()->addMonths(2), now()->addMonths(2)->addDays(5)],
            ['uas', now()->addMonths(4), now()->addMonths(4)->addDays(5)],
            ['input_nilai', now()->subDays(2), now()->addMonths(5)],
        ] as [$keg, $mulai, $selesai]) {
            KalenderAkademik::firstOrCreate(['periode_id' => $this->aktif->id, 'kegiatan' => $keg], ['mulai' => $mulai, 'selesai' => $selesai]);
        }
    }

    private function siapkanSarana(): void
    {
        $gedung = Gedung::firstOrCreate(['kode' => 'GA'], ['nama' => 'Gedung Andalusia', 'lokasi' => 'Kampus Sentul']);
        Gedung::firstOrCreate(['kode' => 'GB'], ['nama' => 'Gedung Cordoba', 'lokasi' => 'Kampus Sentul']);
        foreach (['GA' => ['101', '102', '201', '202'], 'GB' => ['101', '102', 'LAB1']] as $kodeG => $ruangs) {
            $g = Gedung::where('kode', $kodeG)->first();
            foreach ($ruangs as $r) {
                Ruang::firstOrCreate(['kode' => "{$kodeG}-{$r}"],
                    ['gedung_id' => $g->id, 'nama' => "Ruang {$r}", 'kapasitas' => str_contains($r, 'LAB') ? 30 : 45,
                        'jenis' => str_contains($r, 'LAB') ? 'laboratorium' : 'kelas', 'is_aktif' => true]);
            }
        }
    }

    /** Satu dekan per fakultas (ter-scope fakultas). */
    private function siapkanDekan(): void
    {
        foreach (Fakultas::where('is_aktif', true)->get() as $i => $fak) {
            $username = 'dekan_'.strtolower($fak->kode);
            $user = User::firstOrCreate(['username' => $username],
                ['name' => 'Dekan '.$fak->nama, 'email' => $username.'@tazkia.ac.id', 'password' => 'dekan123', 'is_aktif' => true]);
            $user->update(['fakultas_id' => $fak->id, 'program_studi_id' => null]);
            $user->syncRoles(['dekan']);
        }
    }

    /** Isi satu prodi penuh; kembalikan jumlah mahasiswa dibuat. */
    private function isiProdi(ProgramStudi $prodi): int
    {
        $kode = $prodi->kode_pddikti;
        $kurikulum = Kurikulum::firstOrCreate(
            ['program_studi_id' => $prodi->id, 'kode' => 'K2024'],
            ['nama' => 'Kurikulum OBE 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144, 'is_aktif' => true]
        );

        $this->siapkanKaprodi($prodi);
        $this->siapkanMataKuliah($prodi, $kurikulum);
        $dosen = $this->siapkanDosen($prodi);
        $mahasiswa = $this->siapkanMahasiswa($prodi, $kurikulum, $dosen);
        $this->siapkanTarifTagihan($prodi, $mahasiswa);
        $kelas = $this->siapkanKelas($prodi, $kurikulum, $dosen);
        $this->siapkanRiwayatDanKrs($prodi, $kurikulum, $mahasiswa, $kelas);
        $this->siapkanTugasAkhir($prodi, $mahasiswa, $dosen);

        return $mahasiswa->count();
    }

    private function siapkanKaprodi(ProgramStudi $prodi): void
    {
        $username = 'kaprodi_'.strtolower($prodi->kode_pddikti);
        $user = User::firstOrCreate(['username' => $username],
            ['name' => 'Kaprodi '.$prodi->nama, 'email' => $username.'@tazkia.ac.id', 'password' => 'kaprodi123', 'is_aktif' => true]);
        $user->update(['program_studi_id' => $prodi->id, 'fakultas_id' => null]);
        $user->syncRoles(['kaprodi']);
    }

    /** MK generik per semester ganjil (1,3,5,7); kode diprefiks kode prodi. */
    private function siapkanMataKuliah(ProgramStudi $prodi, Kurikulum $kurikulum): void
    {
        $tag = substr($prodi->kode_pddikti, 0, 3);
        $template = [
            1 => [['Pengantar '.$prodi->nama, 3], ['Pendidikan Agama Islam', 2], ['Bahasa Indonesia', 2], ['Matematika Dasar', 3], ['Bahasa Inggris', 2]],
            3 => [['Metodologi Studi Islam', 3], ['Dasar-dasar '.$prodi->nama, 3], ['Statistika', 3], ['Kewarganegaraan', 2], ['Aplikasi Komputer', 2]],
            5 => [['Analisis '.$prodi->nama, 3], ['Manajemen Proyek', 3], ['Metodologi Penelitian', 3], ['Etika Profesi', 2], ['Kewirausahaan', 3]],
            7 => [['Kapita Selekta '.$prodi->nama, 3], ['Seminar', 2], ['Praktik Kerja Lapangan', 3], ['Skripsi', 6]],
        ];

        foreach ($template as $smt => $mks) {
            foreach ($mks as $n => [$nama, $sks]) {
                $kodeMk = $tag.$smt.($n + 1); // mis. 612 3 2
                MataKuliah::firstOrCreate(
                    ['kurikulum_id' => $kurikulum->id, 'kode' => $kodeMk],
                    ['nama' => Str::limit($nama, 60, ''), 'sks_total' => $sks, 'sks_tatap_muka' => $sks,
                        'semester_paket' => $smt, 'jenis' => str_contains($nama, 'Skripsi') ? 'tugas_akhir' : 'wajib',
                        'metode_penilaian' => 'huruf', 'is_aktif' => true]
                );
            }
        }
    }

    private function siapkanDosen(ProgramStudi $prodi): Collection
    {
        $idxProdi = (int) substr($prodi->kode_pddikti, -3);
        $gelar = ['M.E.', 'M.M.', 'M.Kom.', 'M.Ak.', 'M.A.'];

        return collect(range(1, 4))->map(function ($i) use ($prodi, $idxProdi, $gelar) {
            // NIDN 10 digit unik per prodi: kode PDDIKTI (5) + urut (5)
            $nidn = $prodi->kode_pddikti.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
            $nama = $this->namaDepan[($idxProdi + $i) % count($this->namaDepan)].' '.$this->namaBelakang[($idxProdi + $i * 3) % count($this->namaBelakang)];
            $isPa = $i <= 2; // 2 dari 4 jadi dosen PA
            $email = 'dosen.'.strtolower($prodi->kode_pddikti).".{$i}@tazkia.ac.id";

            $user = User::firstOrCreate(['username' => $nidn],
                ['name' => 'Dr. '.$nama.', '.$gelar[$i % count($gelar)], 'email' => $email, 'password' => 'dosen123', 'is_aktif' => true]);
            $user->syncRoles($isPa ? ['dosen', 'dosen_pa'] : ['dosen']);

            return Dosen::firstOrCreate(['nidn' => $nidn],
                ['user_id' => $user->id, 'nama' => $nama, 'gelar_depan' => 'Dr.', 'gelar_belakang' => $gelar[$i % count($gelar)],
                    'jenis_kelamin' => $i % 2 ? 'L' : 'P', 'program_studi_id' => $prodi->id, 'status_kepegawaian' => 'tetap',
                    'jabatan_fungsional' => 'Lektor', 'pendidikan_terakhir' => 'S3', 'email' => $email, 'is_aktif' => true]);
        });
    }

    private function siapkanMahasiswa(ProgramStudi $prodi, Kurikulum $kurikulum, Collection $dosen): Collection
    {
        $pa = $dosen->filter(fn ($d) => $d->user?->hasRole('dosen_pa'))->values();
        $angkatanSmt = [2022 => 7, 2023 => 5, 2024 => 3, 2025 => 1];
        $koleksi = collect();
        $idxProdi = (int) substr($prodi->kode_pddikti, -2);
        $seq = 0;

        foreach ($angkatanSmt as $angkatan => $smt) {
            for ($n = 1; $n <= 2; $n++) {
                $seq++;
                $nim = substr((string) $angkatan, 2).$prodi->kode_pddikti.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $nama = $this->namaDepan[($idxProdi + $seq) % count($this->namaDepan)].' '.$this->namaBelakang[($idxProdi * 2 + $seq) % count($this->namaBelakang)];
                $tgl = Carbon::create($angkatan - 18, (($idxProdi + $n) % 12) + 1, (($seq * 7) % 27) + 1);

                $user = User::firstOrCreate(['username' => $nim],
                    ['name' => $nama, 'email' => strtolower(str_replace(' ', '.', $nama)).'.'.$nim.'@student.tazkia.ac.id',
                        'password' => $tgl->format('dmY'), 'is_aktif' => true]);
                $user->syncRoles(['mahasiswa']);

                $mhs = Mahasiswa::firstOrCreate(['nim' => $nim],
                    ['user_id' => $user->id, 'nama' => $nama, 'jenis_kelamin' => $n % 2 ? 'L' : 'P', 'tempat_lahir' => 'Bogor',
                        'tanggal_lahir' => $tgl->toDateString(), 'agama' => 'Islam', 'nama_ibu' => 'Ibu '.explode(' ', $nama)[0],
                        'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
                        'dosen_pa_id' => $pa->isNotEmpty() ? $pa[$seq % $pa->count()]->id : null,
                        'angkatan' => $angkatan, 'jenis_pendaftaran' => 'baru', 'jalur_masuk' => 'Reguler',
                        'tanggal_masuk' => $angkatan.'-09-01', 'status' => 'aktif']);
                $mhs->setAttribute('_semester', $smt);
                $koleksi->push($mhs);
            }
        }

        return $koleksi;
    }

    private function siapkanTarifTagihan(ProgramStudi $prodi, Collection $mahasiswa): void
    {
        $spp = JenisBiaya::where('kode', 'SPP')->first();
        Tarif::firstOrCreate(
            ['jenis_biaya_id' => $spp->id, 'program_studi_id' => $prodi->id, 'angkatan' => null],
            ['nominal' => 8500000]
        );
        $this->keuangan->generateTagihan($this->aktif, now()->addMonth()->toDateString(), $prodi->id);

        $admin = User::where('username', 'admin')->first();
        foreach ($mahasiswa->values() as $i => $mhs) {
            if ($i % 3 === 0) {
                continue; // sepertiga menunggak → latihan blokir KRS
            }
            $tagihan = $mhs->tagihan()->where('periode_id', $this->aktif->id)->first();
            if ($tagihan && $tagihan->status !== 'lunas' && $admin) {
                $this->keuangan->catatPembayaran($tagihan, $tagihan->sisa(), 'transfer', now()->toDateString(), $admin, 'DEMO-'.$mhs->nim);
            }
        }
    }

    private function siapkanKelas(ProgramStudi $prodi, Kurikulum $kurikulum, Collection $dosen): array
    {
        $ruang = Ruang::where('is_aktif', true)->get()->values();
        $mks = MataKuliah::where('kurikulum_id', $kurikulum->id)->where('jenis', '!=', 'tugas_akhir')->get();
        $hariJam = [[1, '08:00', '10:30'], [2, '08:00', '10:30'], [3, '10:30', '13:00'], [4, '13:00', '15:30'], [5, '08:00', '10:00']];
        $kelasList = [];
        $i = (int) substr($prodi->kode_pddikti, -2); // offset agar jadwal antar prodi tidak selalu sama ruang

        foreach ($mks as $mk) {
            $kelas = KelasKuliah::firstOrCreate(
                ['periode_id' => $this->aktif->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'A'],
                ['program_studi_id' => $prodi->id, 'kuota' => 40, 'jumlah_pertemuan_rencana' => 16, 'mode_kuliah' => 'offline']
            );
            if ($kelas->dosen()->count() === 0) {
                $kelas->dosen()->create(['dosen_id' => $dosen[$i % $dosen->count()]->id, 'sks_diampu' => $mk->sks_total, 'rencana_pertemuan' => 16, 'is_koordinator' => true]);
            }
            if ($kelas->jadwal()->count() === 0) {
                [$hari, $mulai, $selesai] = $hariJam[$i % count($hariJam)];
                $kelas->jadwal()->create(['hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'ruang_id' => $ruang[$i % $ruang->count()]->id]);
            }
            if ($kelas->komponenNilai()->count() === 0) {
                foreach ([['Tugas', 30], ['UTS', 30], ['UAS', 40]] as $u => [$namaK, $bobot]) {
                    $kelas->komponenNilai()->create(['nama' => $namaK, 'bobot' => $bobot, 'urutan' => $u + 1]);
                }
            }
            $kelasList[$mk->semester_paket][$mk->id] = $kelas;
            $i++;
        }

        return $kelasList;
    }

    private function siapkanRiwayatDanKrs(ProgramStudi $prodi, Kurikulum $kurikulum, Collection $mahasiswa, array $kelasPerSemester): void
    {
        foreach ($mahasiswa->values() as $idx => $mhs) {
            $smt = $mhs->getAttribute('_semester');

            if ($smt >= 3) {
                $this->buatKrsBernilai($prodi, $kurikulum, $mhs, $smt - 2, $idx);
            }

            if ($idx % 3 === 0) {
                continue; // KRS aktif dibiarkan kosong → latihan isi KRS
            }

            $kelasSmt = $kelasPerSemester[$smt] ?? [];
            if (empty($kelasSmt)) {
                continue;
            }

            $krs = Krs::firstOrCreate(['mahasiswa_id' => $mhs->id, 'periode_id' => $this->aktif->id],
                ['status' => 'draft', 'sks_maks' => 24]);
            foreach ($kelasSmt as $kelas) {
                if ($krs->detail()->where('kelas_kuliah_id', $kelas->id)->exists()) {
                    continue;
                }
                $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);
                $kelas->increment('jumlah_peserta');
            }
            $krs->update(['status' => 'disetujui', 'diajukan_pada' => now()->subDay(), 'disetujui_pada' => now(), 'disetujui_oleh' => $mhs->dosen_pa_id]);
        }
    }

    private function buatKrsBernilai(ProgramStudi $prodi, Kurikulum $kurikulum, Mahasiswa $mhs, int $semesterPaket, int $seed): void
    {
        $mks = MataKuliah::where('kurikulum_id', $kurikulum->id)->where('semester_paket', $semesterPaket)
            ->where('jenis', '!=', 'tugas_akhir')->get();
        if ($mks->isEmpty()) {
            return;
        }

        $krs = Krs::firstOrCreate(['mahasiswa_id' => $mhs->id, 'periode_id' => $this->lalu->id],
            ['status' => 'disetujui', 'sks_maks' => 24, 'diajukan_pada' => $this->lalu->tanggal_mulai, 'disetujui_pada' => $this->lalu->tanggal_mulai]);

        $angkaContoh = [88, 82, 76, 91, 70, 85, 79, 68];
        foreach ($mks as $j => $mk) {
            $kelas = KelasKuliah::firstOrCreate(
                ['periode_id' => $this->lalu->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'A'],
                ['program_studi_id' => $prodi->id, 'kuota' => 40, 'is_terkunci' => true]
            );
            if ($krs->detail()->where('kelas_kuliah_id', $kelas->id)->exists()) {
                continue;
            }
            $angka = $angkaContoh[($seed + $j) % count($angkaContoh)];
            $skala = SkalaNilai::konversi($angka, $prodi->id);
            $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif',
                'nilai_angka' => $angka, 'nilai_huruf' => $skala?->huruf, 'nilai_mutu' => $skala?->mutu,
                'nilai_status' => $skala?->is_lulus ? 'lulus' : 'tidak_lulus', 'nilai_terkunci' => true,
                'nilai_dikunci_pada' => $this->lalu->tanggal_selesai]);
        }

        $this->nilai->hitungAkm($mhs, $this->lalu);
    }

    private function siapkanTugasAkhir(ProgramStudi $prodi, Collection $mahasiswa, Collection $dosen): void
    {
        $pa = $dosen->filter(fn ($d) => $d->user?->hasRole('dosen_pa'))->values();
        if ($pa->count() < 2) {
            return;
        }
        $senior = $mahasiswa->where('_semester', 7)->values();
        $judul = ['Analisis Strategi Pengembangan '.$prodi->nama, 'Pengaruh Digitalisasi terhadap '.$prodi->nama, 'Studi Implementasi Nilai Islam dalam '.$prodi->nama];
        $statusSet = ['bimbingan', 'selesai'];

        foreach ($senior as $i => $mhs) {
            $ta = TugasAkhir::firstOrCreate(['mahasiswa_id' => $mhs->id],
                ['periode_id' => $this->aktif->id, 'jenis' => 'skripsi', 'judul' => Str::limit($judul[$i % count($judul)], 200, ''),
                    'status' => $statusSet[$i % count($statusSet)], 'pembimbing1_id' => $pa[$i % $pa->count()]->id,
                    'pembimbing2_id' => $pa[($i + 1) % $pa->count()]->id]);

            if ($ta->bimbingan()->count() === 0) {
                for ($b = 1; $b <= 8; $b++) {
                    $ta->bimbingan()->create(['tanggal' => now()->subWeeks(9 - $b)->toDateString(),
                        'topik' => "Bimbingan ke-{$b}: revisi bab ".ceil($b / 2), 'dosen_id' => $ta->pembimbing1_id, 'is_disetujui' => true]);
                }
            }
            if ($ta->status === 'selesai') {
                $skala = SkalaNilai::konversi(87, $prodi->id);
                $ta->update(['nilai_sidang' => 87, 'nilai_huruf' => $skala?->huruf, 'jadwal_sidang' => now()->subWeek(), 'penguji1_id' => $pa[0]->id]);
            }
        }
    }
}
