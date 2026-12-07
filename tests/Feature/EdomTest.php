<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\EdomPertanyaan;
use App\Models\Fakultas;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdomTest extends TestCase
{
    use RefreshDatabase;

    private User $akunMahasiswa;

    private Mahasiswa $mahasiswa;

    private User $akunDosen;

    private Dosen $dosen;

    private Periode $periode;

    private KelasKuliah $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create(['fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $kurikulum = Kurikulum::create(['program_studi_id' => $prodi->id, 'kode' => 'K2024', 'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->akunDosen = User::factory()->create();
        $this->akunDosen->assignRole('dosen');
        $this->dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $this->akunDosen->id]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);

        $this->kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 1,
        ]);
        $this->kelas->dosen()->create(['dosen_id' => $this->dosen->id, 'sks_diampu' => 3]);

        $krs = Krs::create(['mahasiswa_id' => $this->mahasiswa->id, 'periode_id' => $this->periode->id, 'status' => 'disetujui', 'sks_maks' => 20]);
        $krs->detail()->create(['kelas_kuliah_id' => $this->kelas->id, 'status' => 'aktif']);
    }

    public function test_admin_kelola_pertanyaan_dosen_ditolak(): void
    {
        $this->actingAs($this->akunDosen)
            ->post(route('master.edom-pertanyaan.store'), ['teks' => 'Dosen menguasai materi.'])
            ->assertForbidden();

        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)
            ->post(route('master.edom-pertanyaan.store'), ['teks' => 'Dosen menguasai materi.'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('edom_pertanyaan', ['teks' => 'Dosen menguasai materi.']);
    }

    public function test_tanpa_pertanyaan_aktif_khs_tidak_terkunci(): void
    {
        $this->actingAs($this->akunMahasiswa)->get(route('khs.index'))
            ->assertOk()
            ->assertDontSee('Isi Evaluasi Dosen (EDOM) Dulu');
    }

    public function test_khs_terkunci_sampai_edom_diisi(): void
    {
        $pertanyaan = EdomPertanyaan::create(['teks' => 'Dosen menyampaikan materi dengan jelas.', 'urutan' => 1]);

        $this->actingAs($this->akunMahasiswa)->get(route('khs.index'))
            ->assertOk()
            ->assertSee('Isi Evaluasi Dosen (EDOM) Dulu');

        $detail = $this->kelas->peserta()->first();

        $this->actingAs($this->akunMahasiswa)
            ->post(route('edom.store', $detail), ['skor' => [$pertanyaan->id => 5], 'komentar' => 'Sangat baik.'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('edom_pengisian', ['krs_detail_id' => $detail->id, 'komentar' => 'Sangat baik.']);
        $this->assertDatabaseHas('edom_jawaban', ['edom_pertanyaan_id' => $pertanyaan->id, 'skor' => 5]);

        $this->actingAs($this->akunMahasiswa)->get(route('khs.index'))
            ->assertOk()
            ->assertDontSee('Isi Evaluasi Dosen (EDOM) Dulu');
    }

    public function test_evaluasi_dobel_ditolak(): void
    {
        $pertanyaan = EdomPertanyaan::create(['teks' => 'Dosen disiplin waktu.', 'urutan' => 1]);
        $detail = $this->kelas->peserta()->first();

        $this->actingAs($this->akunMahasiswa)->post(route('edom.store', $detail), ['skor' => [$pertanyaan->id => 4]]);
        $this->actingAs($this->akunMahasiswa)
            ->post(route('edom.store', $detail), ['skor' => [$pertanyaan->id => 2]])
            ->assertSessionHas('gagal');

        $this->assertDatabaseCount('edom_pengisian', 1);
    }

    public function test_hasil_edom_anonim_untuk_dosen(): void
    {
        $pertanyaan = EdomPertanyaan::create(['teks' => 'Dosen menyampaikan materi dengan jelas.', 'urutan' => 1]);
        $detail = $this->kelas->peserta()->first();
        $this->actingAs($this->akunMahasiswa)
            ->post(route('edom.store', $detail), ['skor' => [$pertanyaan->id => 4], 'komentar' => 'Mantap dosennya.']);

        $response = $this->actingAs($this->akunDosen)->get(route('edom-hasil.index'))
            ->assertOk()
            ->assertSee('Mantap dosennya.')
            ->assertSee('4.00')
            ->assertDontSee('Siti Rahma')
            ->assertDontSee('24612010001');

        $response->assertSee('1 dari 1 mahasiswa mengisi');
    }
}
