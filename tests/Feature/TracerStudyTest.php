<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Models\Yudisium;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TracerStudyTest extends TestCase
{
    use RefreshDatabase;

    private ProgramStudi $prodi;

    private Kurikulum $kurikulum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create(['fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $this->kurikulum = Kurikulum::create(['program_studi_id' => $this->prodi->id, 'kode' => 'K2020', 'nama' => 'K2020', 'tahun_mulai' => 2020, 'sks_lulus' => 144]);
    }

    private function buatAlumni(string $nim = '20612010001'): array
    {
        $akun = User::factory()->create();
        $akun->assignRole('mahasiswa');
        $mahasiswa = Mahasiswa::create([
            'nim' => $nim, 'nama' => 'Umar Faruq', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2002-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'angkatan' => 2020, 'tanggal_masuk' => '2020-09-01', 'status' => 'lulus', 'user_id' => $akun->id,
        ]);
        $periode = Periode::create([
            'kode' => '20241', 'tahun_ajaran' => '2024/2025', 'semester' => 'ganjil',
            'tanggal_mulai' => '2024-09-01', 'tanggal_selesai' => '2025-01-31', 'is_aktif' => false,
        ]);
        Yudisium::create([
            'mahasiswa_id' => $mahasiswa->id, 'periode_id' => $periode->id, 'status' => 'ditetapkan',
            'ipk_final' => 3.60, 'total_sks' => 144, 'predikat' => 'Sangat Memuaskan',
            'tanggal_yudisium' => '2024-11-01',
        ]);

        return [$akun, $mahasiswa];
    }

    public function test_mahasiswa_aktif_tidak_bisa_akses_tracer_study(): void
    {
        $akun = User::factory()->create();
        $akun->assignRole('mahasiswa');
        Mahasiswa::create([
            'nim' => '24612010099', 'nama' => 'Siti', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'status' => 'aktif', 'user_id' => $akun->id,
        ]);

        $this->actingAs($akun)->get(route('tracer-study.index'))->assertForbidden();
    }

    public function test_alumni_bisa_isi_dan_lihat_riwayat(): void
    {
        [$akun, $mahasiswa] = $this->buatAlumni();

        $this->actingAs($akun)->get(route('tracer-study.index'))
            ->assertOk()
            ->assertSee('2025'); // tahun lulus (2024) + 1

        $this->actingAs($akun)->post(route('tracer-study.store'), [
            'tahun_survei' => 2025, 'status_kerja' => 'bekerja_penuh_waktu',
            'nama_instansi' => 'Bank Syariah X', 'jabatan' => 'Staf Analis',
            'kesesuaian_bidang' => 'sesuai', 'waktu_tunggu_bulan' => 3,
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('tracer_study', [
            'mahasiswa_id' => $mahasiswa->id, 'tahun_survei' => 2025, 'status_kerja' => 'bekerja_penuh_waktu',
        ]);

        $this->actingAs($akun)->get(route('tracer-study.index'))
            ->assertOk()
            ->assertSee('Bank Syariah X');
    }

    public function test_pengisian_ulang_tahun_yang_sama_memperbarui_bukan_duplikat(): void
    {
        [$akun, $mahasiswa] = $this->buatAlumni();

        $this->actingAs($akun)->post(route('tracer-study.store'), [
            'tahun_survei' => 2025, 'status_kerja' => 'belum_bekerja_mencari',
        ]);
        $this->actingAs($akun)->post(route('tracer-study.store'), [
            'tahun_survei' => 2025, 'status_kerja' => 'bekerja_penuh_waktu', 'nama_instansi' => 'Bank Y',
        ]);

        $this->assertDatabaseCount('tracer_study', 1);
        $this->assertDatabaseHas('tracer_study', ['mahasiswa_id' => $mahasiswa->id, 'status_kerja' => 'bekerja_penuh_waktu']);
    }

    public function test_baak_bisa_lihat_rekap_dosen_ditolak(): void
    {
        [, $mahasiswa] = $this->buatAlumni();
        $akunAlumni = $mahasiswa->user;
        $this->actingAs($akunAlumni)->post(route('tracer-study.store'), [
            'tahun_survei' => 2025, 'status_kerja' => 'bekerja_penuh_waktu', 'kesesuaian_bidang' => 'sangat_sesuai', 'waktu_tunggu_bulan' => 2,
        ]);

        $dosen = User::factory()->create();
        $dosen->assignRole('dosen');
        $this->actingAs($dosen)->get(route('akademik.tracer-study.index'))->assertForbidden();

        $baak = User::factory()->create();
        $baak->assignRole('baak');
        $this->actingAs($baak)->get(route('akademik.tracer-study.index'))
            ->assertOk()
            ->assertSee('Umar Faruq')
            ->assertSee('100%'); // 1 dari 1 lulusan mengisi
    }

    public function test_kaprodi_hanya_lihat_lulusan_prodinya(): void
    {
        [, $mahasiswaProdiIni] = $this->buatAlumni('20612010001');

        $fakultasLain = Fakultas::create(['kode' => 'FST', 'nama' => 'Teknologi']);
        $prodiLain = ProgramStudi::create(['fakultas_id' => $fakultasLain->id, 'kode_pddikti' => '55201', 'nama' => 'Informatika', 'jenjang' => 'S1']);
        $kurikulumLain = Kurikulum::create(['program_studi_id' => $prodiLain->id, 'kode' => 'K2020B', 'nama' => 'K2020', 'tahun_mulai' => 2020, 'sks_lulus' => 144]);
        $akunLain = User::factory()->create();
        $akunLain->assignRole('mahasiswa');
        Mahasiswa::create([
            'nim' => '20552010001', 'nama' => 'Dewi Anjani', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2002-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $prodiLain->id, 'kurikulum_id' => $kurikulumLain->id,
            'angkatan' => 2020, 'tanggal_masuk' => '2020-09-01', 'status' => 'lulus', 'user_id' => $akunLain->id,
        ]);

        $kaprodi = User::factory()->create(['program_studi_id' => $this->prodi->id]);
        $kaprodi->assignRole('kaprodi');

        $this->actingAs($kaprodi)->get(route('akademik.tracer-study.index'))
            ->assertOk()
            ->assertSee('Umar Faruq')
            ->assertDontSee('Dewi Anjani');
    }
}
