<?php

namespace Tests\Feature;

use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\NilaiKomponen;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\ObeService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObeTest extends TestCase
{
    use RefreshDatabase;

    private User $kaprodi;

    private ProgramStudi $prodi;

    private Kurikulum $kurikulum;

    private MataKuliah $mk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $this->kurikulum = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $this->mk = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);

        $this->kaprodi = User::factory()->create(['program_studi_id' => $this->prodi->id]);
        $this->kaprodi->assignRole('kaprodi');
    }

    public function test_kaprodi_bisa_tambah_cpl_dosen_ditolak(): void
    {
        $data = ['kurikulum_id' => $this->kurikulum->id, 'kode' => 'S1', 'domain' => 'sikap', 'deskripsi' => 'Bertakwa kepada Tuhan YME.'];

        $dosen = User::factory()->create();
        $dosen->assignRole('dosen');
        $this->actingAs($dosen)->post(route('akademik.cpl.store'), $data)->assertForbidden();

        $this->actingAs($this->kaprodi)->post(route('akademik.cpl.store'), $data)->assertSessionHas('sukses');
        $this->assertDatabaseHas('cpl', ['kode' => 'S1', 'kurikulum_id' => $this->kurikulum->id]);
    }

    public function test_cpl_kaprodi_lain_tidak_bisa_diakses(): void
    {
        $prodiLain = ProgramStudi::create([
            'fakultas_id' => $this->prodi->fakultas_id, 'kode_pddikti' => '55201',
            'nama' => 'Informatika', 'jenjang' => 'S1',
        ]);
        $kaprodiLain = User::factory()->create(['program_studi_id' => $prodiLain->id]);
        $kaprodiLain->assignRole('kaprodi');

        $cpl = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'S1', 'domain' => 'sikap', 'deskripsi' => 'X']);

        $this->actingAs($kaprodiLain)
            ->put(route('akademik.cpl.update', $cpl), ['kurikulum_id' => $this->kurikulum->id, 'kode' => 'S1', 'domain' => 'sikap', 'deskripsi' => 'Diubah'])
            ->assertForbidden();
    }

    public function test_tambah_cpmk_dan_pemetaan_ke_cpl(): void
    {
        $cpl = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'P1', 'domain' => 'pengetahuan', 'deskripsi' => 'Menguasai konsep ekonomi.']);

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.cpmk.store', $this->mk), ['kode' => 'CPMK1', 'deskripsi' => 'Mampu menjelaskan prinsip ekonomi.'])
            ->assertSessionHas('sukses');

        $cpmk = Cpmk::where('kode', 'CPMK1')->first();

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.cpmk.cpl.tambah', [$this->mk, $cpmk]), ['cpl_id' => $cpl->id, 'bobot' => 60])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('cpmk_cpl', ['cpmk_id' => $cpmk->id, 'cpl_id' => $cpl->id, 'bobot' => 60]);
    }

    public function test_cpmk_tidak_bisa_dipetakan_ke_cpl_kurikulum_lain(): void
    {
        $kurikulumLain = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2018',
            'nama' => 'Kurikulum 2018', 'tahun_mulai' => 2018, 'sks_lulus' => 144,
        ]);
        $cplLain = Cpl::create(['kurikulum_id' => $kurikulumLain->id, 'kode' => 'P1', 'domain' => 'pengetahuan', 'deskripsi' => 'X']);
        $cpmk = Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.cpmk.cpl.tambah', [$this->mk, $cpmk]), ['cpl_id' => $cplLain->id, 'bobot' => 50])
            ->assertNotFound();
    }

    public function test_cpl_tidak_bisa_dihapus_jika_masih_dipetakan(): void
    {
        $cpl = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'P1', 'domain' => 'pengetahuan', 'deskripsi' => 'X']);
        $cpmk = Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);
        $cpmk->cpl()->attach($cpl->id, ['bobot' => 100]);

        $this->actingAs($this->kaprodi)->delete(route('akademik.cpl.destroy', $cpl))->assertSessionHas('gagal');
        $this->assertDatabaseHas('cpl', ['id' => $cpl->id]);
    }

    public function test_tambah_rps_pertemuan_duplikat_ditolak(): void
    {
        $this->actingAs($this->kaprodi)->post(route('akademik.rps.store', $this->mk), [
            'pertemuan_ke' => 1, 'bahan_kajian' => 'Pengantar & kontrak kuliah',
        ])->assertSessionHas('sukses');

        $this->actingAs($this->kaprodi)->post(route('akademik.rps.store', $this->mk), [
            'pertemuan_ke' => 1, 'bahan_kajian' => 'Duplikat',
        ])->assertSessionHasErrors('pertemuan_ke');

        $this->assertDatabaseCount('rps_pertemuan', 1);
    }

    public function test_dosen_bisa_menautkan_komponen_nilai_ke_cpmk(): void
    {
        $cpmk = Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);

        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $akunDosen = User::factory()->create();
        $akunDosen->assignRole('dosen');
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $akunDosen->id]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $this->mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 0,
        ]);
        $kelas->dosen()->create(['dosen_id' => $dosen->id, 'sks_diampu' => 3]);

        $this->actingAs($akunDosen)->post(route('nilai.komponen', $kelas), [
            'komponen' => [
                ['nama' => 'UTS', 'bobot' => 40, 'cpmk_id' => $cpmk->id],
                ['nama' => 'UAS', 'bobot' => 60],
            ],
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('komponen_nilai', ['kelas_kuliah_id' => $kelas->id, 'nama' => 'UTS', 'cpmk_id' => $cpmk->id]);
        $this->assertDatabaseHas('komponen_nilai', ['kelas_kuliah_id' => $kelas->id, 'nama' => 'UAS', 'cpmk_id' => null]);
    }

    public function test_ketercapaian_cpmk_dan_cpl_terhitung_dari_nilai_komponen(): void
    {
        $cplPengetahuan = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'P1', 'domain' => 'pengetahuan', 'deskripsi' => 'X']);
        $cplKeterampilan = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'KK1', 'domain' => 'keterampilan_khusus', 'deskripsi' => 'Y']);
        $cpmk = Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);
        $cpmk->cpl()->attach([$cplPengetahuan->id => ['bobot' => 70], $cplKeterampilan->id => ['bobot' => 30]]);

        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $this->mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 2,
        ]);
        $komponen = $kelas->komponenNilai()->create(['nama' => 'UAS', 'bobot' => 100, 'urutan' => 1, 'cpmk_id' => $cpmk->id]);

        foreach ([80, 60] as $i => $skor) {
            $mhs = Mahasiswa::create([
                'nim' => "2461201000{$i}", 'nama' => "Mhs {$i}", 'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
                'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
                'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
            ]);
            $krs = Krs::create(['mahasiswa_id' => $mhs->id, 'periode_id' => $periode->id, 'status' => 'disetujui', 'sks_maks' => 20]);
            $detail = $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);
            NilaiKomponen::create(['krs_detail_id' => $detail->id, 'komponen_nilai_id' => $komponen->id, 'nilai' => $skor]);
        }

        $obe = app(ObeService::class);

        // Rata-rata (80+60)/2 = 70
        $this->assertSame(70.0, $obe->ketercapaianCpmk($cpmk));
        $this->assertSame(70.0, $obe->ketercapaianCpl($cplPengetahuan));
        $this->assertSame(70.0, $obe->ketercapaianCpl($cplKeterampilan));

        $dashboard = $obe->dashboardKurikulum($this->kurikulum);
        $this->assertCount(2, $dashboard);
        $this->assertSame(70.0, $dashboard->firstWhere('cpl.kode', 'P1')->skor);
    }

    public function test_halaman_ketercapaian_menampilkan_skor(): void
    {
        $cpl = Cpl::create(['kurikulum_id' => $this->kurikulum->id, 'kode' => 'P1', 'domain' => 'pengetahuan', 'deskripsi' => 'Menguasai konsep ekonomi.']);
        $cpmk = Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);
        $cpmk->cpl()->attach($cpl->id, ['bobot' => 100]);

        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $this->mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 1,
        ]);
        $komponen = $kelas->komponenNilai()->create(['nama' => 'UAS', 'bobot' => 100, 'urutan' => 1, 'cpmk_id' => $cpmk->id]);
        $mhs = Mahasiswa::create([
            'nim' => '24612010099', 'nama' => 'Mhs Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
        ]);
        $krs = Krs::create(['mahasiswa_id' => $mhs->id, 'periode_id' => $periode->id, 'status' => 'disetujui', 'sks_maks' => 20]);
        $detail = $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);
        NilaiKomponen::create(['krs_detail_id' => $detail->id, 'komponen_nilai_id' => $komponen->id, 'nilai' => 88]);

        $this->actingAs($this->kaprodi)->get(route('akademik.capaian.index'))
            ->assertOk()
            ->assertSee('P1')
            ->assertSee('88%')
            ->assertSee('Tercapai');
    }

    private function buatKelasDosen(MataKuliah $mk, Periode $periode): array
    {
        $akunDosen = User::factory()->create();
        $akunDosen->assignRole('dosen');
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $akunDosen->id]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 0,
        ]);
        $kelas->dosen()->create(['dosen_id' => $dosen->id, 'sks_diampu' => 3]);

        return [$akunDosen, $dosen, $kelas];
    }

    public function test_rencana_rps_tampil_di_halaman_bap_dosen(): void
    {
        $this->mk->rps()->create(['pertemuan_ke' => 1, 'bahan_kajian' => 'Pengantar dan kontrak kuliah — RPS minggu 1.']);

        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        [$akunDosen, , $kelas] = $this->buatKelasDosen($this->mk, $periode);

        $this->actingAs($akunDosen)->get(route('presensi.index', $kelas))
            ->assertOk()
            ->assertSee('Pengantar dan kontrak kuliah — RPS minggu 1.')
            ->assertSee('Rencana RPS — Pertemuan 1');
    }

    public function test_ketercapaian_cpmk_untuk_mk_lulus_gagal_dari_status_lulus(): void
    {
        $mkLulusGagal = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id, 'kode' => 'MBKM01', 'nama' => 'Magang MBKM',
            'sks_total' => 6, 'jenis' => 'wajib', 'metode_penilaian' => 'lulus_gagal',
        ]);
        $cpmk = Cpmk::create(['mata_kuliah_id' => $mkLulusGagal->id, 'kode' => 'CPMK1', 'deskripsi' => 'Mampu magang di industri.']);

        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $mkLulusGagal->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 2,
        ]);

        foreach (['lulus', 'tidak_lulus'] as $i => $status) {
            $mhs = Mahasiswa::create([
                'nim' => "2461201010{$i}", 'nama' => "Mhs {$i}", 'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
                'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
                'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
            ]);
            $krs = Krs::create(['mahasiswa_id' => $mhs->id, 'periode_id' => $periode->id, 'status' => 'disetujui', 'sks_maks' => 20]);
            $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif', 'nilai_status' => $status]);
        }

        $obe = app(ObeService::class);
        $this->assertSame(50.0, $obe->ketercapaianCpmk($cpmk));
    }

    public function test_rps_cetak_boleh_kaprodi_dan_dosen_pengampu_ditolak_dosen_lain(): void
    {
        $this->mk->rps()->create(['pertemuan_ke' => 1, 'bahan_kajian' => 'Pengantar.']);
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        [$akunDosenPengampu] = $this->buatKelasDosen($this->mk, $periode);

        $this->actingAs($this->kaprodi)->get(route('akademik.mata-kuliah.rps-cetak', $this->mk))->assertOk();
        $this->actingAs($akunDosenPengampu)->get(route('akademik.mata-kuliah.rps-cetak', $this->mk))->assertOk();

        $dosenLain = User::factory()->create();
        $dosenLain->assignRole('dosen');
        Dosen::create(['nama' => 'Dosen Lain', 'jenis_kelamin' => 'L', 'user_id' => $dosenLain->id]);
        $this->actingAs($dosenLain)->get(route('akademik.mata-kuliah.rps-cetak', $this->mk))->assertForbidden();
    }

    public function test_dosen_melihat_deskripsi_cpmk_di_halaman_input_nilai(): void
    {
        Cpmk::create(['mata_kuliah_id' => $this->mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'Mampu menjelaskan prinsip ekonomi syariah secara komprehensif.']);
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        [$akunDosen, , $kelas] = $this->buatKelasDosen($this->mk, $periode);

        $this->actingAs($akunDosen)->get(route('nilai.show', $kelas))
            ->assertOk()
            ->assertSee('Mampu menjelaskan prinsip ekonomi syariah secara komprehensif.');
    }
}
