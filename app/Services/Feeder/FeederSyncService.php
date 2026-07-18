<?php

namespace App\Services\Feeder;

use App\Models\Dosen;
use App\Models\FeederSyncLog;
use App\Models\KelasKuliah;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Orkestrasi sinkronisasi data lokal → Neo Feeder.
 * Urutan wajib: prodi → dosen → kurikulum → mata_kuliah → mahasiswa
 * → kelas → peserta → nilai → akm (entitas hilir butuh id_feeder hulu).
 *
 * Catatan: nama act & field payload mengikuti dokumentasi WS Neo Feeder;
 * verifikasi terhadap versi Feeder terpasang dilakukan saat kredensial
 * asli tersedia (klien di balik FeederClientInterface).
 */
class FeederSyncService
{
    public const ENTITAS = [
        'prodi' => 'Mapping Program Studi',
        'dosen' => 'Mapping Dosen',
        'kurikulum' => 'Kurikulum',
        'mata_kuliah' => 'Mata Kuliah',
        'mahasiswa' => 'Mahasiswa (Biodata + Riwayat)',
        'kelas' => 'Kelas Kuliah + Pengajar',
        'peserta' => 'Peserta Kelas (KRS)',
        'nilai' => 'Nilai Perkuliahan',
        'akm' => 'Aktivitas Kuliah (AKM)',
    ];

    private string $batch;

    private ?User $user = null;

    private int $sukses = 0;

    private int $gagal = 0;

    public function __construct(private FeederClientInterface $klien) {}

    /** @return array{sukses: int, gagal: int, batch: string} */
    public function sinkron(string $entitas, ?Periode $periode = null, ?User $user = null): array
    {
        $this->batch = (string) Str::uuid();
        $this->user = $user;
        $this->sukses = 0;
        $this->gagal = 0;

        match ($entitas) {
            'prodi' => $this->sinkronProdi(),
            'dosen' => $this->sinkronDosen(),
            'kurikulum' => $this->sinkronKurikulum(),
            'mata_kuliah' => $this->sinkronMataKuliah(),
            'mahasiswa' => $this->sinkronMahasiswa(),
            'kelas' => $this->sinkronKelas($this->periodeWajib($periode, $entitas)),
            'peserta' => $this->sinkronPeserta($this->periodeWajib($periode, $entitas)),
            'nilai' => $this->sinkronNilai($this->periodeWajib($periode, $entitas)),
            'akm' => $this->sinkronAkm($this->periodeWajib($periode, $entitas)),
            default => throw new FeederException("Entitas '{$entitas}' tidak dikenal."),
        };

        return ['sukses' => $this->sukses, 'gagal' => $this->gagal, 'batch' => $this->batch];
    }

    private function periodeWajib(?Periode $periode, string $entitas): Periode
    {
        return $periode ?? throw new FeederException("Sinkron {$entitas} membutuhkan periode.");
    }

    private function catat(string $entitas, string $aksi, ?int $recordId, ?string $label, bool $sukses, ?string $pesan = null): void
    {
        FeederSyncLog::create([
            'batch' => $this->batch,
            'entitas' => $entitas,
            'aksi' => $aksi,
            'record_id' => $recordId,
            'label' => $label,
            'sukses' => $sukses,
            'pesan' => $pesan,
            'user_id' => $this->user?->id,
        ]);
        $sukses ? $this->sukses++ : $this->gagal++;
    }

    /** Cocokkan prodi lokal dengan Feeder berdasarkan kode PDDIKTI. */
    private function sinkronProdi(): void
    {
        $daftarFeeder = collect($this->klien->act('GetProdi'))
            ->keyBy(fn ($p) => (string) ($p['kode_program_studi'] ?? ''));

        foreach (ProgramStudi::whereNull('id_feeder')->get() as $prodi) {
            $cocok = $daftarFeeder->get($prodi->kode_pddikti);
            if ($cocok && ! empty($cocok['id_prodi'])) {
                $prodi->update(['id_feeder' => $cocok['id_prodi']]);
                $this->catat('prodi', 'map', $prodi->id, $prodi->kode_pddikti, true);
            } else {
                $this->catat('prodi', 'map', $prodi->id, $prodi->kode_pddikti, false,
                    "Kode {$prodi->kode_pddikti} tidak ditemukan di Feeder — periksa kode PDDIKTI.");
            }
        }
    }

    /** Dosen terdaftar terpusat di PDDIKTI — cukup dipetakan via NIDN. */
    private function sinkronDosen(): void
    {
        $daftarFeeder = collect($this->klien->act('GetListDosen'))
            ->keyBy(fn ($d) => (string) ($d['nidn'] ?? ''));

        foreach (Dosen::whereNull('id_feeder')->whereNotNull('nidn')->get() as $dosen) {
            $cocok = $daftarFeeder->get($dosen->nidn);
            if ($cocok && ! empty($cocok['id_dosen'])) {
                $dosen->update(['id_feeder' => $cocok['id_dosen']]);
                $this->catat('dosen', 'map', $dosen->id, $dosen->nidn, true);
            } else {
                $this->catat('dosen', 'map', $dosen->id, $dosen->nidn, false,
                    "NIDN {$dosen->nidn} tidak ditemukan di Feeder.");
            }
        }
    }

    private function sinkronKurikulum(): void
    {
        foreach (Kurikulum::with('programStudi')->get() as $kurikulum) {
            if (! $kurikulum->programStudi->id_feeder) {
                $this->catat('kurikulum', 'insert', $kurikulum->id, $kurikulum->kode, false, 'Prodi belum termapping.');

                continue;
            }

            try {
                if ($kurikulum->id_feeder) {
                    $this->klien->act('UpdateKurikulum', [
                        'key' => ['id_kurikulum' => $kurikulum->id_feeder],
                        'record' => $this->payloadKurikulum($kurikulum),
                    ]);
                    $this->catat('kurikulum', 'update', $kurikulum->id, $kurikulum->kode, true);
                } else {
                    $hasil = $this->klien->act('InsertKurikulum', ['record' => $this->payloadKurikulum($kurikulum)]);
                    $kurikulum->update(['id_feeder' => $hasil['id_kurikulum'] ?? null]);
                    $this->catat('kurikulum', 'insert', $kurikulum->id, $kurikulum->kode, true);
                }
            } catch (FeederException $e) {
                $this->catat('kurikulum', $kurikulum->id_feeder ? 'update' : 'insert',
                    $kurikulum->id, $kurikulum->kode, false, $e->getMessage());
            }
        }
    }

    private function payloadKurikulum(Kurikulum $k): array
    {
        return [
            'nama_kurikulum' => $k->nama,
            'id_prodi' => $k->programStudi->id_feeder,
            'id_semester' => $k->tahun_mulai.'1',
            'jumlah_sks_lulus' => $k->sks_lulus,
        ];
    }

    private function sinkronMataKuliah(): void
    {
        foreach (MataKuliah::with('kurikulum.programStudi')->get() as $mk) {
            if (! $mk->kurikulum->programStudi->id_feeder) {
                $this->catat('mata_kuliah', 'insert', $mk->id, $mk->kode, false, 'Prodi belum termapping.');

                continue;
            }

            $payload = [
                'id_prodi' => $mk->kurikulum->programStudi->id_feeder,
                'kode_mata_kuliah' => $mk->kode,
                'nama_mata_kuliah' => $mk->nama,
                'sks_mata_kuliah' => $mk->sks_total,
                'sks_tatap_muka' => $mk->sks_tatap_muka,
                'sks_praktek' => $mk->sks_praktikum,
                'sks_praktek_lapangan' => $mk->sks_praktik_lapangan,
                'sks_simulasi' => $mk->sks_simulasi,
            ];

            try {
                if ($mk->id_feeder) {
                    $this->klien->act('UpdateMataKuliah', ['key' => ['id_matkul' => $mk->id_feeder], 'record' => $payload]);
                    $this->catat('mata_kuliah', 'update', $mk->id, $mk->kode, true);
                } else {
                    $hasil = $this->klien->act('InsertMataKuliah', ['record' => $payload]);
                    $mk->update(['id_feeder' => $hasil['id_matkul'] ?? null]);
                    $this->catat('mata_kuliah', 'insert', $mk->id, $mk->kode, true);
                }
            } catch (FeederException $e) {
                $this->catat('mata_kuliah', $mk->id_feeder ? 'update' : 'insert', $mk->id, $mk->kode, false, $e->getMessage());
            }
        }
    }

    private function sinkronMahasiswa(): void
    {
        Mahasiswa::with('programStudi')->chunkById(200, function ($daftar) {
            foreach ($daftar as $m) {
                try {
                    // 1. Biodata
                    if (! $m->id_feeder) {
                        $hasil = $this->klien->act('InsertBiodataMahasiswa', ['record' => [
                            'nama_mahasiswa' => $m->nama,
                            'jenis_kelamin' => $m->jenis_kelamin,
                            'tempat_lahir' => $m->tempat_lahir,
                            'tanggal_lahir' => $m->tanggal_lahir->format('Y-m-d'),
                            'nik' => $m->nik,
                            'nisn' => $m->nisn,
                            'nama_ibu_kandung' => $m->nama_ibu,
                            'handphone' => $m->no_hp,
                            'email' => $m->email,
                            'jalan' => $m->alamat,
                            'kelurahan' => $m->kelurahan,
                            'kode_pos' => $m->kode_pos,
                        ]]);
                        $m->update(['id_feeder' => $hasil['id_mahasiswa'] ?? null]);
                    }

                    // 2. Riwayat pendidikan (registrasi ke prodi)
                    if (! $m->id_registrasi_feeder) {
                        if (! $m->programStudi->id_feeder) {
                            $this->catat('mahasiswa', 'insert', $m->id, $m->nim, false, 'Prodi belum termapping.');

                            continue;
                        }
                        $hasil = $this->klien->act('InsertRiwayatPendidikanMahasiswa', ['record' => [
                            'id_mahasiswa' => $m->id_feeder,
                            'nim' => $m->nim,
                            'id_prodi' => $m->programStudi->id_feeder,
                            'id_periode_masuk' => $m->angkatan.'1',
                            'id_jenis_daftar' => $m->jenis_pendaftaran === 'baru' ? 1 : 2,
                            'tanggal_daftar' => $m->tanggal_masuk->format('Y-m-d'),
                            'sks_diakui' => $m->sks_diakui,
                        ]]);
                        $m->update(['id_registrasi_feeder' => $hasil['id_registrasi_mahasiswa'] ?? null]);
                    }

                    $this->catat('mahasiswa', 'insert', $m->id, $m->nim, true);
                } catch (FeederException $e) {
                    $this->catat('mahasiswa', 'insert', $m->id, $m->nim, false, $e->getMessage());
                }
            }
        });
    }

    private function sinkronKelas(Periode $periode): void
    {
        $daftar = KelasKuliah::where('periode_id', $periode->id)
            ->with(['mataKuliah', 'programStudi', 'dosen.dosen'])
            ->get();

        foreach ($daftar as $kelas) {
            $label = $kelas->mataKuliah->kode.'/'.$kelas->nama;

            if (! $kelas->mataKuliah->id_feeder || ! $kelas->programStudi->id_feeder) {
                $this->catat('kelas', 'insert', $kelas->id, $label, false, 'MK/prodi belum termapping.');

                continue;
            }

            try {
                if (! $kelas->id_feeder) {
                    $hasil = $this->klien->act('InsertKelasKuliah', ['record' => [
                        'id_prodi' => $kelas->programStudi->id_feeder,
                        'id_semester' => $periode->kode,
                        'id_matkul' => $kelas->mataKuliah->id_feeder,
                        'nama_kelas_kuliah' => $kelas->nama,
                        'kapasitas' => $kelas->kuota,
                    ]]);
                    $kelas->update(['id_feeder' => $hasil['id_kelas_kuliah'] ?? null]);
                }

                // Pengajar kelas
                foreach ($kelas->dosen as $pengampu) {
                    if ($pengampu->id_feeder) {
                        continue;
                    }
                    if (! $pengampu->dosen->id_feeder) {
                        $this->catat('kelas', 'insert', $kelas->id, $label, false,
                            "Dosen {$pengampu->dosen->nama} belum termapping.");

                        continue;
                    }
                    $hasil = $this->klien->act('InsertDosenPengajarKelasKuliah', ['record' => [
                        'id_kelas_kuliah' => $kelas->id_feeder,
                        'id_dosen' => $pengampu->dosen->id_feeder,
                        'sks_substansi_total' => $pengampu->sks_diampu,
                        'rencana_minggu_pertemuan' => $pengampu->rencana_pertemuan,
                    ]]);
                    $pengampu->update(['id_feeder' => $hasil['id_aktivitas_mengajar'] ?? null]);
                }

                $this->catat('kelas', 'insert', $kelas->id, $label, true);
            } catch (FeederException $e) {
                $this->catat('kelas', 'insert', $kelas->id, $label, false, $e->getMessage());
            }
        }
    }

    private function sinkronPeserta(Periode $periode): void
    {
        $daftar = KrsDetail::whereNull('id_feeder')
            ->where('status', 'aktif')
            ->whereHas('krs', fn ($q) => $q->where('periode_id', $periode->id)->where('status', 'disetujui'))
            ->with(['krs.mahasiswa', 'kelasKuliah.mataKuliah'])
            ->get();

        foreach ($daftar as $detail) {
            $m = $detail->krs->mahasiswa;
            $label = $m->nim.' → '.$detail->kelasKuliah->mataKuliah->kode;

            if (! $detail->kelasKuliah->id_feeder || ! $m->id_registrasi_feeder) {
                $this->catat('peserta', 'insert', $detail->id, $label, false, 'Kelas/mahasiswa belum termapping.');

                continue;
            }

            try {
                $hasil = $this->klien->act('InsertPesertaKelasKuliah', ['record' => [
                    'id_registrasi_mahasiswa' => $m->id_registrasi_feeder,
                    'id_kelas_kuliah' => $detail->kelasKuliah->id_feeder,
                ]]);
                $detail->update(['id_feeder' => $hasil['id_peserta'] ?? (string) Str::uuid()]);
                $this->catat('peserta', 'insert', $detail->id, $label, true);
            } catch (FeederException $e) {
                $this->catat('peserta', 'insert', $detail->id, $label, false, $e->getMessage());
            }
        }
    }

    private function sinkronNilai(Periode $periode): void
    {
        $daftar = KrsDetail::where('status', 'aktif')
            ->where(fn ($q) => $q->whereNotNull('nilai_huruf')->orWhereNotNull('nilai_status'))
            ->whereHas('krs', fn ($q) => $q->where('periode_id', $periode->id))
            ->with(['krs.mahasiswa', 'kelasKuliah.mataKuliah'])
            ->get();

        foreach ($daftar as $detail) {
            $m = $detail->krs->mahasiswa;
            $label = $m->nim.' → '.$detail->kelasKuliah->mataKuliah->kode;

            if (! $detail->kelasKuliah->id_feeder || ! $m->id_registrasi_feeder) {
                $this->catat('nilai', 'update', $detail->id, $label, false, 'Kelas/mahasiswa belum termapping.');

                continue;
            }

            try {
                $this->klien->act('UpdateNilaiPerkuliahanKelasKuliah', [
                    'key' => [
                        'id_registrasi_mahasiswa' => $m->id_registrasi_feeder,
                        'id_kelas_kuliah' => $detail->kelasKuliah->id_feeder,
                    ],
                    'record' => [
                        'nilai_angka' => $detail->nilai_angka,
                        'nilai_huruf' => $detail->nilai_huruf,
                        'nilai_indeks' => $detail->nilai_mutu,
                    ],
                ]);
                $this->catat('nilai', 'update', $detail->id, $label, true);
            } catch (FeederException $e) {
                $this->catat('nilai', 'update', $detail->id, $label, false, $e->getMessage());
            }
        }
    }

    private function sinkronAkm(Periode $periode): void
    {
        $statusFeeder = ['aktif' => 'A', 'cuti' => 'C', 'nonaktif' => 'N', 'kampus_merdeka' => 'M', 'lulus' => 'L'];

        $daftar = MahasiswaSemester::where('periode_id', $periode->id)
            ->with('mahasiswa')
            ->get();

        foreach ($daftar as $akm) {
            $m = $akm->mahasiswa;

            if (! $m->id_registrasi_feeder) {
                $this->catat('akm', 'insert', $akm->id, $m->nim, false, 'Mahasiswa belum termapping.');

                continue;
            }

            try {
                if ($akm->id_feeder) {
                    $this->klien->act('UpdatePerkuliahanMahasiswa', [
                        'key' => ['id_perkuliahan' => $akm->id_feeder],
                        'record' => $this->payloadAkm($akm, $periode, $statusFeeder),
                    ]);
                    $this->catat('akm', 'update', $akm->id, $m->nim, true);
                } else {
                    $hasil = $this->klien->act('InsertPerkuliahanMahasiswa', [
                        'record' => ['id_registrasi_mahasiswa' => $m->id_registrasi_feeder]
                            + $this->payloadAkm($akm, $periode, $statusFeeder),
                    ]);
                    $akm->update(['id_feeder' => $hasil['id_perkuliahan'] ?? (string) Str::uuid()]);
                    $this->catat('akm', 'insert', $akm->id, $m->nim, true);
                }
            } catch (FeederException $e) {
                $this->catat('akm', $akm->id_feeder ? 'update' : 'insert', $akm->id, $m->nim, false, $e->getMessage());
            }
        }
    }

    private function payloadAkm(MahasiswaSemester $akm, Periode $periode, array $statusFeeder): array
    {
        return [
            'id_semester' => $periode->kode,
            'id_status_mahasiswa' => $statusFeeder[$akm->status] ?? 'A',
            'ips' => $akm->ips,
            'ipk' => $akm->ipk,
            'sks_semester' => $akm->sks_semester,
            'sks_total' => $akm->sks_total,
        ];
    }
}
