<?php

namespace Tests\Feature;

use App\Models\DokumenPengajuan;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratTest extends TestCase
{
    use RefreshDatabase;

    private User $akunMahasiswa;

    private User $baak;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->baak = User::factory()->create();
        $this->baak->assignRole('baak');

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $prodi->id, 'kode' => 'K2024',
            'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);
    }

    private function ajukan(): DokumenPengajuan
    {
        $this->actingAs($this->akunMahasiswa)->post(route('surat.store'), [
            'jenis' => 'aktif_kuliah', 'keperluan' => 'Pengurusan beasiswa',
        ]);

        return DokumenPengajuan::first();
    }

    public function test_alur_lengkap_surat_dengan_verifikasi(): void
    {
        $dokumen = $this->ajukan();
        $this->assertSame('diajukan', $dokumen->status);
        $this->assertNotNull($dokumen->kode_verifikasi);

        // belum disetujui → tidak bisa cetak
        $this->actingAs($this->akunMahasiswa)->get(route('surat.cetak', $dokumen))->assertForbidden();

        // BAAK setujui
        $this->actingAs($this->baak)->patch(route('akademik.dokumen.setujui', $dokumen), [
            'nomor' => '001/BAAK/SKA/VII/2026',
        ])->assertSessionHas('sukses');

        $dokumen->refresh();
        $this->assertSame('disetujui', $dokumen->status);

        // mahasiswa bisa cetak
        $this->actingAs($this->akunMahasiswa)->get(route('surat.cetak', $dokumen))
            ->assertOk()->assertSee('001/BAAK/SKA/VII/2026')->assertSee('Siti Rahma');

        // verifikasi publik (tanpa login) valid
        $this->get(route('verifikasi', $dokumen->kode_verifikasi))
            ->assertOk()->assertSee('Surat Terverifikasi')->assertSee('Siti Rahma');
    }

    public function test_verifikasi_kode_palsu_ditolak(): void
    {
        $this->get(route('verifikasi', 'KODEPALSU99'))
            ->assertOk()->assertSee('Surat Tidak Ditemukan');
    }

    public function test_penolakan_menyimpan_alasan(): void
    {
        $dokumen = $this->ajukan();

        $this->actingAs($this->baak)->patch(route('akademik.dokumen.tolak', $dokumen), [
            'catatan_admin' => 'Data tidak sesuai.',
        ])->assertSessionHas('sukses');

        $dokumen->refresh();
        $this->assertSame('ditolak', $dokumen->status);
        $this->assertSame('Data tidak sesuai.', $dokumen->catatan_admin);
    }

    public function test_mahasiswa_tidak_bisa_cetak_surat_orang_lain(): void
    {
        $dokumen = $this->ajukan();
        $this->actingAs($this->baak)->patch(route('akademik.dokumen.setujui', $dokumen), ['nomor' => 'X/1']);

        $lain = User::factory()->create();
        $lain->assignRole('mahasiswa');
        // mahasiswa lain tanpa data mahasiswa → 403
        $this->actingAs($lain)->get(route('surat.cetak', $dokumen))->assertForbidden();
    }

    public function test_halaman_surat_terbuka(): void
    {
        $this->ajukan();

        $this->actingAs($this->akunMahasiswa)->get(route('surat.index'))
            ->assertOk()->assertSee('Pengurusan beasiswa');

        $this->actingAs($this->baak)->get(route('akademik.dokumen.index'))
            ->assertOk()->assertSee('Siti Rahma');
    }
}
