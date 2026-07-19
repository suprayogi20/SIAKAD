<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KurikulumMataKuliahTest extends TestCase
{
    use RefreshDatabase;

    private User $kaprodi;

    private ProgramStudi $prodi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);

        $this->kaprodi = User::factory()->create(['program_studi_id' => $this->prodi->id]);
        $this->kaprodi->assignRole('kaprodi');
    }

    private function buatKurikulum(): Kurikulum
    {
        return Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
    }

    public function test_kaprodi_bisa_tambah_kurikulum_dosen_biasa_ditolak(): void
    {
        $data = [
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2026',
            'nama' => 'Kurikulum OBE 2026', 'tahun_mulai' => 2026, 'sks_lulus' => 144,
        ];

        $dosen = User::factory()->create();
        $dosen->assignRole('dosen');
        $this->actingAs($dosen)->post(route('akademik.kurikulum.store'), $data)->assertForbidden();

        $this->actingAs($this->kaprodi)->post(route('akademik.kurikulum.store'), $data)
            ->assertSessionHas('sukses');
        $this->assertDatabaseHas('kurikulum', ['kode' => 'K2026']);
    }

    public function test_rincian_sks_tidak_cocok_ditolak(): void
    {
        $kurikulum = $this->buatKurikulum();

        $this->actingAs($this->kaprodi)->post(route('akademik.mata-kuliah.store'), [
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'sks_tatap_muka' => 2, 'sks_praktikum' => 2, // 4 ≠ 3
            'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ])->assertSessionHasErrors('sks_total');
    }

    public function test_tambah_mata_kuliah_dan_prasyarat(): void
    {
        $kurikulum = $this->buatKurikulum();

        $this->actingAs($this->kaprodi)->post(route('akademik.mata-kuliah.store'), [
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi Islam',
            'sks_total' => 3, 'sks_tatap_muka' => 3, 'semester_paket' => 1,
            'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ])->assertSessionHas('sukses');

        $this->actingAs($this->kaprodi)->post(route('akademik.mata-kuliah.store'), [
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO201', 'nama' => 'Ekonomi Makro Islam',
            'sks_total' => 3, 'sks_tatap_muka' => 3, 'semester_paket' => 3,
            'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);

        $dasar = MataKuliah::where('kode', 'EKO101')->first();
        $lanjut = MataKuliah::where('kode', 'EKO201')->first();

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.mata-kuliah.prasyarat.tambah', $lanjut), [
                'prasyarat_id' => $dasar->id, 'jenis' => 'lulus', 'nilai_minimal' => 'C',
            ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('mata_kuliah_prasyarat', [
            'mata_kuliah_id' => $lanjut->id, 'prasyarat_id' => $dasar->id, 'nilai_minimal' => 'C',
        ]);

        $this->actingAs($this->kaprodi)
            ->delete(route('akademik.mata-kuliah.prasyarat.hapus', [$lanjut, $dasar]))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('mata_kuliah_prasyarat', [
            'mata_kuliah_id' => $lanjut->id, 'prasyarat_id' => $dasar->id,
        ]);
    }

    public function test_prasyarat_beda_kurikulum_ditolak(): void
    {
        $k1 = $this->buatKurikulum();
        $k2 = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2020',
            'nama' => 'Kurikulum 2020', 'tahun_mulai' => 2020, 'sks_lulus' => 144,
        ]);

        $mk1 = MataKuliah::create([
            'kurikulum_id' => $k1->id, 'kode' => 'EKO101', 'nama' => 'A',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $mkLama = MataKuliah::create([
            'kurikulum_id' => $k2->id, 'kode' => 'EKO100', 'nama' => 'B',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.mata-kuliah.prasyarat.tambah', $mk1), [
                'prasyarat_id' => $mkLama->id, 'jenis' => 'lulus',
            ])->assertSessionHas('gagal');
    }

    public function test_kurikulum_dengan_mata_kuliah_tidak_bisa_dihapus(): void
    {
        $kurikulum = $this->buatKurikulum();
        MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'A',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);

        $this->actingAs($this->kaprodi)
            ->delete(route('akademik.kurikulum.destroy', $kurikulum))
            ->assertSessionHas('gagal');
    }
}
