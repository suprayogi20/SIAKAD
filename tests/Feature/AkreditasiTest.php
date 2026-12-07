<?php

namespace Tests\Feature;

use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\RpsPertemuan;
use App\Models\User;
use App\Models\Yudisium;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkreditasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kaprodi_bisa_akses_dashboard_akreditasi_dosen_ditolak(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create(['fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $kurikulum = Kurikulum::create(['program_studi_id' => $prodi->id, 'kode' => 'K2024', 'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        Cpmk::create(['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'X']);
        for ($i = 1; $i <= 14; $i++) {
            RpsPertemuan::create(['mata_kuliah_id' => $mk->id, 'pertemuan_ke' => $i, 'bahan_kajian' => "Materi {$i}"]);
        }

        Dosen::create([
            'nama' => 'Dr. Hasan', 'jenis_kelamin' => 'L', 'program_studi_id' => $prodi->id,
            'status_kepegawaian' => 'tetap', 'jabatan_fungsional' => 'Lektor Kepala', 'pendidikan_terakhir' => 'S3',
        ]);
        Dosen::create([
            'nama' => 'Budi', 'jenis_kelamin' => 'L', 'program_studi_id' => $prodi->id,
            'status_kepegawaian' => 'tidak_tetap', 'pendidikan_terakhir' => 'S2',
        ]);

        Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'status' => 'aktif',
        ]);
        $lulus = Mahasiswa::create([
            'nim' => '20612010001', 'nama' => 'Umar', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2002-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2020, 'tanggal_masuk' => '2020-09-01', 'status' => 'lulus',
        ]);
        Yudisium::create([
            'mahasiswa_id' => $lulus->id, 'periode_id' => Periode::create([
                'kode' => '20241', 'tahun_ajaran' => '2024/2025', 'semester' => 'ganjil',
                'tanggal_mulai' => '2024-09-01', 'tanggal_selesai' => '2025-01-31', 'is_aktif' => false,
            ])->id,
            'status' => 'ditetapkan', 'ipk_final' => 3.75, 'total_sks' => 144, 'predikat' => 'Dengan Pujian',
        ]);

        $kaprodi = User::factory()->create(['program_studi_id' => $prodi->id]);
        $kaprodi->assignRole('kaprodi');
        $dosenAkun = User::factory()->create();
        $dosenAkun->assignRole('dosen');

        $this->actingAs($dosenAkun)->get(route('akademik.akreditasi.index'))->assertForbidden();

        $this->actingAs($kaprodi)->get(route('akademik.akreditasi.index'))
            ->assertOk()
            ->assertSee('Kriteria 3 — Mahasiswa', false)
            ->assertSee('Kriteria 4 — Sumber Daya Manusia', false)
            ->assertSee('1:1') // rasio mahasiswa aktif : DTPS (1 dtps, 1 mahasiswa aktif)
            ->assertSee('Lektor Kepala')
            ->assertSee('Dengan Pujian')
            ->assertSee('3.75');
    }
}
