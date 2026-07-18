<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\NilaiService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeederSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Periode $periode;

    private ProgramStudi $prodi;

    private Mahasiswa $mahasiswa;

    private KelasKuliah $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->operator = User::factory()->create();
        $this->operator->assignRole('operator_pddikti');

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'nidn' => '0412089001']);
        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
        ]);
        $this->kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30,
        ]);
        $this->kelas->dosen()->create(['dosen_id' => $dosen->id, 'sks_diampu' => 3]);

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id, 'periode_id' => $this->periode->id,
            'status' => 'disetujui', 'sks_maks' => 20,
        ]);
        $krs->detail()->create(['kelas_kuliah_id' => $this->kelas->id, 'status' => 'aktif']);
    }

    private function sinkron(string $entitas): void
    {
        $this->actingAs($this->operator)->post(route('feeder.sinkron'), [
            'entitas' => $entitas, 'periode_id' => $this->periode->id,
        ]);
    }

    public function test_pipeline_penuh_mengisi_id_feeder(): void
    {
        $this->sinkron('prodi');
        $this->assertNotNull($this->prodi->fresh()->id_feeder);

        $this->sinkron('dosen');
        $this->assertNotNull(Dosen::first()->id_feeder);

        $this->sinkron('kurikulum');
        $this->assertNotNull(Kurikulum::first()->id_feeder);

        $this->sinkron('mata_kuliah');
        $this->assertNotNull(MataKuliah::first()->id_feeder);

        $this->sinkron('mahasiswa');
        $m = $this->mahasiswa->fresh();
        $this->assertNotNull($m->id_feeder);
        $this->assertNotNull($m->id_registrasi_feeder);

        $this->sinkron('kelas');
        $this->assertNotNull($this->kelas->fresh()->id_feeder);
        $this->assertNotNull($this->kelas->dosen()->first()->id_feeder);

        $this->sinkron('peserta');
        $this->assertNotNull(KrsDetail::first()->id_feeder);

        $this->assertDatabaseHas('feeder_sync_log', ['entitas' => 'peserta', 'sukses' => true]);
    }

    public function test_entitas_hilir_gagal_bila_hulu_belum_termapping(): void
    {
        // langsung sinkron mahasiswa tanpa mapping prodi dulu
        $this->sinkron('mahasiswa');

        $this->assertNull($this->mahasiswa->fresh()->id_registrasi_feeder);
        $this->assertDatabaseHas('feeder_sync_log', [
            'entitas' => 'mahasiswa', 'sukses' => false, 'pesan' => 'Prodi belum termapping.',
        ]);
    }

    public function test_akm_tersinkron_setelah_ada_nilai(): void
    {
        // jalur hulu
        foreach (['prodi', 'dosen', 'kurikulum', 'mata_kuliah', 'mahasiswa'] as $e) {
            $this->sinkron($e);
        }

        // beri nilai + AKM via service nilai
        $detail = KrsDetail::first();
        $detail->update(['nilai_angka' => 85, 'nilai_huruf' => 'A', 'nilai_mutu' => 4, 'nilai_status' => 'lulus']);
        app(NilaiService::class)->hitungAkm($this->mahasiswa, $this->periode);

        $this->sinkron('akm');

        $this->assertNotNull(MahasiswaSemester::first()->id_feeder);
    }

    public function test_halaman_dashboard_feeder_terbuka(): void
    {
        $this->actingAs($this->operator)->get(route('feeder.index'))
            ->assertOk()
            ->assertSee('Sinkronisasi')
            ->assertSee('MODE SIMULASI')
            ->assertSee('Mapping Program Studi');
    }

    public function test_baak_tidak_bisa_akses_feeder(): void
    {
        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->get(route('feeder.index'))->assertForbidden();
    }
}
