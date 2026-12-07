<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\EdomPertanyaan;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MbkmKegiatan;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MbkmTest extends TestCase
{
    use RefreshDatabase;

    private User $akunMahasiswa;

    private Mahasiswa $mahasiswa;

    private User $akunDosenPa;

    private Dosen $dosenPa;

    private Periode $periode;

    private MataKuliah $mkLulusGagal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create(['fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $kurikulum = Kurikulum::create(['program_studi_id' => $prodi->id, 'kode' => 'K2024', 'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        $this->mkLulusGagal = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'MBKM01', 'nama' => 'Magang MBKM',
            'sks_total' => 6, 'jenis' => 'wajib', 'metode_penilaian' => 'lulus_gagal',
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->akunDosenPa = User::factory()->create();
        $this->akunDosenPa->assignRole('dosen_pa');
        $this->dosenPa = Dosen::create(['nama' => 'Dr. Hasan', 'jenis_kelamin' => 'L', 'user_id' => $this->akunDosenPa->id]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'dosen_pa_id' => $this->dosenPa->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);
    }

    private function ajukanKegiatan(): MbkmKegiatan
    {
        $this->actingAs($this->akunMahasiswa)->post(route('mbkm.store'), [
            'jenis' => 'magang', 'judul' => 'Magang Analis Kredit', 'mitra' => 'Bank Syariah X',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2026-12-01', 'sks_diajukan' => 6,
        ])->assertSessionHas('sukses');

        return MbkmKegiatan::latest('id')->first();
    }

    public function test_mahasiswa_bisa_ajukan_dan_batalkan_kegiatan(): void
    {
        $kegiatan = $this->ajukanKegiatan();
        $this->assertSame('diajukan', $kegiatan->status);

        $this->actingAs($this->akunMahasiswa)->delete(route('mbkm.batal', $kegiatan))->assertSessionHas('sukses');
        $this->assertSame('dibatalkan', $kegiatan->fresh()->status);
    }

    public function test_dosen_pa_bisa_setujui_dan_tolak(): void
    {
        $kegiatan = $this->ajukanKegiatan();

        $dosenLain = User::factory()->create();
        $dosenLain->assignRole('dosen_pa');
        Dosen::create(['nama' => 'Lain', 'jenis_kelamin' => 'L', 'user_id' => $dosenLain->id]);
        $this->actingAs($dosenLain)->patch(route('mbkm-persetujuan.setujui', $kegiatan))->assertForbidden();

        $this->actingAs($this->akunDosenPa)->patch(route('mbkm-persetujuan.setujui', $kegiatan))->assertSessionHas('sukses');
        $this->assertSame('disetujui', $kegiatan->fresh()->status);

        $kegiatan2 = $this->ajukanKegiatan();
        $this->actingAs($this->akunDosenPa)
            ->patch(route('mbkm-persetujuan.tolak', $kegiatan2), ['catatan_pembimbing' => 'Mitra belum resmi.'])
            ->assertSessionHas('sukses');
        $this->assertSame('ditolak', $kegiatan2->fresh()->status);
    }

    public function test_baak_konversi_membuat_krs_detail_dan_masuk_akm(): void
    {
        $kegiatan = $this->ajukanKegiatan();
        $this->actingAs($this->akunDosenPa)->patch(route('mbkm-persetujuan.setujui', $kegiatan));

        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->post(route('akademik.mbkm.konversi', $kegiatan), [
            'mata_kuliah_id' => $this->mkLulusGagal->id, 'nilai_status' => 'lulus',
        ])->assertSessionHas('sukses');

        $kegiatan->refresh();
        $this->assertSame('selesai', $kegiatan->status);
        $this->assertSame('lulus', $kegiatan->nilai_status);
        $this->assertNotNull($kegiatan->krs_detail_id);
        $this->assertSame('lulus', $kegiatan->krsDetail->nilai_status);

        $akm = $this->mahasiswa->semester()->where('periode_id', $this->periode->id)->first();
        $this->assertNotNull($akm);
        $this->assertSame(6, $akm->sks_total);
    }

    public function test_konversi_ditolak_jika_mk_bukan_lulus_gagal(): void
    {
        $kegiatan = $this->ajukanKegiatan();
        $this->actingAs($this->akunDosenPa)->patch(route('mbkm-persetujuan.setujui', $kegiatan));

        $mkHuruf = MataKuliah::create([
            'kurikulum_id' => $this->mahasiswa->kurikulum_id, 'kode' => 'EKO101', 'nama' => 'Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);

        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->post(route('akademik.mbkm.konversi', $kegiatan), [
            'mata_kuliah_id' => $mkHuruf->id, 'nilai_status' => 'lulus',
        ])->assertSessionHas('gagal');

        $this->assertSame('disetujui', $kegiatan->fresh()->status);
    }

    public function test_kelas_konversi_mbkm_tidak_ikut_gate_edom(): void
    {
        EdomPertanyaan::create(['teks' => 'Dosen menyampaikan materi dengan jelas.', 'urutan' => 1]);

        $kegiatan = $this->ajukanKegiatan();
        $this->actingAs($this->akunDosenPa)->patch(route('mbkm-persetujuan.setujui', $kegiatan));

        $baak = User::factory()->create();
        $baak->assignRole('baak');
        $this->actingAs($baak)->post(route('akademik.mbkm.konversi', $kegiatan), [
            'mata_kuliah_id' => $this->mkLulusGagal->id, 'nilai_status' => 'lulus',
        ]);

        // Kelas MBKM sintetis tidak punya dosen pengampu — tidak boleh mengunci KHS lewat gate EDOM
        $this->actingAs($this->akunMahasiswa)->get(route('khs.index'))
            ->assertOk()
            ->assertDontSee('Isi Evaluasi Dosen (EDOM) Dulu')
            ->assertSee('MBKM01');
    }
}
