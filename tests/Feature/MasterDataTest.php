<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Gedung;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $baak;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->baak = User::factory()->create();
        $this->baak->assignRole('baak');
    }

    public function test_mahasiswa_ditolak_mengakses_master_data(): void
    {
        $mahasiswa = User::factory()->create();
        $mahasiswa->assignRole('mahasiswa');

        $this->actingAs($mahasiswa)
            ->post(route('master.fakultas.store'), ['kode' => 'FEB', 'nama' => 'Ekonomi'])
            ->assertForbidden();
    }

    public function test_baak_bisa_kelola_fakultas(): void
    {
        $this->actingAs($this->baak)
            ->post(route('master.fakultas.store'), ['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi dan Bisnis'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('fakultas', ['kode' => 'FEB']);

        $fakultas = Fakultas::where('kode', 'FEB')->first();

        $this->actingAs($this->baak)
            ->put(route('master.fakultas.update', $fakultas), ['kode' => 'FEB', 'nama' => 'FEB Syariah'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('fakultas', ['kode' => 'FEB', 'nama' => 'FEB Syariah']);
    }

    public function test_kode_fakultas_duplikat_ditolak(): void
    {
        Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);

        $this->actingAs($this->baak)
            ->post(route('master.fakultas.store'), ['kode' => 'FEB', 'nama' => 'Lainnya'])
            ->assertSessionHasErrors('kode');
    }

    public function test_fakultas_dengan_prodi_tidak_bisa_dihapus(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);

        $this->actingAs($this->baak)
            ->delete(route('master.fakultas.destroy', $fakultas))
            ->assertSessionHas('gagal');

        $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id, 'deleted_at' => null]);
    }

    public function test_fakultas_bisa_simpan_detail_kelembagaan(): void
    {
        $this->actingAs($this->baak)->post(route('master.fakultas.store'), [
            'kode' => 'FEBS', 'nama' => 'Fakultas Ekonomi dan Bisnis Syariah',
            'tahun_berdiri' => 2015, 'email' => 'febs@tazkia.ac.id',
            'gedung' => 'Gedung B', 'keterangan' => 'Fakultas induk ekonomi syariah.',
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('fakultas', [
            'kode' => 'FEBS', 'tahun_berdiri' => 2015, 'email' => 'febs@tazkia.ac.id', 'gedung' => 'Gedung B',
        ]);
    }

    public function test_index_fakultas_menampilkan_kpi_dekan_dan_filter(): void
    {
        $febs = Fakultas::create(['kode' => 'FEBS', 'nama' => 'Fakultas Ekonomi dan Bisnis Syariah', 'tahun_berdiri' => 2015]);
        $fst = Fakultas::create(['kode' => 'FST', 'nama' => 'Fakultas Sains dan Teknologi', 'is_aktif' => false]);

        $prodiFebs = ProgramStudi::create([
            'fakultas_id' => $febs->id, 'kode_pddikti' => '60202', 'nama' => 'Ekonomi Syariah', 'jenjang' => 'S1',
        ]);
        ProgramStudi::create([
            'fakultas_id' => $fst->id, 'kode_pddikti' => '55201', 'nama' => 'Teknik Informatika', 'jenjang' => 'S1',
        ]);

        Dosen::create([
            'nama' => 'Ahmad Fauzan', 'jenis_kelamin' => 'L', 'program_studi_id' => $prodiFebs->id,
            'status_kepegawaian' => 'tetap', 'is_aktif' => true,
        ]);
        $kurikulum = Kurikulum::create(['program_studi_id' => $prodiFebs->id, 'kode' => 'K2024', 'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        Mahasiswa::create([
            'nim' => '24602010001', 'nama' => 'Siti', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $prodiFebs->id, 'kurikulum_id' => $kurikulum->id, 'angkatan' => 2024,
            'tanggal_masuk' => '2024-09-01', 'status' => 'aktif',
        ]);

        $dekanAkun = User::factory()->create(['fakultas_id' => $febs->id, 'name' => 'Dr. Ahmad Fauzan, M.E.']);
        $dekanAkun->assignRole('dekan');

        $this->actingAs($this->baak)->get(route('master.fakultas.index'))
            ->assertOk()
            ->assertSee('Total Fakultas')
            ->assertSee('Fakultas Ekonomi dan Bisnis Syariah')
            ->assertSee('Dr. Ahmad Fauzan, M.E.') // dekan asli dari RBAC, bukan teks bebas
            ->assertSee('Komposisi Mahasiswa');

        // Catatan: panel "Komposisi Mahasiswa" sengaja tidak ikut ter-filter (selalu tampilkan semua fakultas),
        // jadi verifikasi filter di sini lewat teks ringkasan tabel, bukan assertDontSee nama fakultas.
        $this->actingAs($this->baak)->get(route('master.fakultas.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Fakultas Sains dan Teknologi')
            ->assertSee('Menampilkan 1–1 dari 1 data');

        $this->actingAs($this->baak)->get(route('master.fakultas.index', ['cari' => 'FEBS']))
            ->assertOk()
            ->assertSee('Fakultas Ekonomi dan Bisnis Syariah')
            ->assertSee('Menampilkan 1–1 dari 1 data');
    }

    public function test_baak_bisa_tambah_program_studi(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);

        $this->actingAs($this->baak)
            ->post(route('master.program-studi.store'), [
                'fakultas_id' => $fakultas->id,
                'kode_pddikti' => '61201',
                'nama' => 'Manajemen Bisnis Syariah',
                'jenjang' => 'S1',
            ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_studi', ['kode_pddikti' => '61201']);
    }

    public function test_program_studi_bisa_simpan_visi(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);

        $this->actingAs($this->baak)->post(route('master.program-studi.store'), [
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1', 'visi' => 'Menjadi prodi unggul se-ASEAN.',
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('program_studi', ['kode_pddikti' => '61201', 'visi' => 'Menjadi prodi unggul se-ASEAN.']);
    }

    public function test_index_program_studi_menampilkan_kpi_dan_filter(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodiUnggul = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen Bisnis Syariah',
            'jenjang' => 'S1', 'akreditasi' => 'Unggul',
        ]);
        ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '55201', 'nama' => 'Teknik Informatika', 'jenjang' => 'S1',
        ]);

        $kaprodiAkun = User::factory()->create(['program_studi_id' => $prodiUnggul->id]);
        $kaprodiAkun->assignRole('kaprodi');

        $response = $this->actingAs($this->baak)->get(route('master.program-studi.index'))
            ->assertOk()
            ->assertSee('Total Program Studi')
            ->assertSee('Manajemen Bisnis Syariah')
            ->assertSee($kaprodiAkun->name) // kaprodi asli tampil, bukan teks bebas
            ->assertSee('1 program studi belum memiliki data akreditasi');

        $response->assertSeeInOrder(['Total Program Studi', '2']);

        $this->actingAs($this->baak)->get(route('master.program-studi.index', ['akreditasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Teknik Informatika')
            ->assertDontSee('Manajemen Bisnis Syariah');

        $this->actingAs($this->baak)->get(route('master.program-studi.index', ['cari' => 'Manajemen']))
            ->assertOk()
            ->assertSee('Manajemen Bisnis Syariah')
            ->assertDontSee('Teknik Informatika');
    }

    public function test_hapus_program_studi_dengan_mahasiswa_ditolak(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create(['fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $kurikulum = Kurikulum::create(['program_studi_id' => $prodi->id, 'kode' => 'K2024', 'nama' => 'K2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
        ]);

        $this->actingAs($this->baak)->delete(route('master.program-studi.destroy', $prodi))->assertSessionHas('gagal');
        $this->assertDatabaseHas('program_studi', ['id' => $prodi->id, 'deleted_at' => null]);
    }

    public function test_periode_kode_salah_format_ditolak(): void
    {
        $this->actingAs($this->baak)
            ->post(route('master.periode.store'), [
                'kode' => '20265', // digit terakhir harus 1/2/3
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-31',
            ])->assertSessionHasErrors('kode');
    }

    public function test_aktifkan_periode_menonaktifkan_periode_lain(): void
    {
        $lama = Periode::create([
            'kode' => '20252', 'tahun_ajaran' => '2025/2026', 'semester' => 'genap',
            'tanggal_mulai' => '2026-02-01', 'tanggal_selesai' => '2026-07-31', 'is_aktif' => true,
        ]);
        $baru = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ]);

        $this->actingAs($this->baak)
            ->patch(route('master.periode.aktifkan', $baru))
            ->assertSessionHas('sukses');

        $this->assertFalse($lama->fresh()->is_aktif);
        $this->assertTrue($baru->fresh()->is_aktif);
    }

    public function test_aktifkan_periode_yang_sudah_aktif_tetap_aktif(): void
    {
        // Regresi: mass-update menonaktifkan semua lalu $model->update(true)
        // dulu no-op (dirty check) → periode malah non-aktif.
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->actingAs($this->baak)
            ->patch(route('master.periode.aktifkan', $periode))
            ->assertSessionHas('sukses');

        $this->assertTrue($periode->fresh()->is_aktif);
        $this->assertSame(1, Periode::where('is_aktif', true)->count());
    }

    public function test_periode_aktif_tidak_bisa_dihapus(): void
    {
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->actingAs($this->baak)
            ->delete(route('master.periode.destroy', $periode))
            ->assertSessionHas('gagal');

        $this->assertDatabaseHas('periode', ['id' => $periode->id]);
    }

    public function test_kalender_selesai_sebelum_mulai_ditolak(): void
    {
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ]);

        $this->actingAs($this->baak)
            ->post(route('master.kalender-akademik.store'), [
                'periode_id' => $periode->id,
                'kegiatan' => 'krs',
                'mulai' => '2026-08-20 00:00:00',
                'selesai' => '2026-08-10 23:59:59',
            ])->assertSessionHasErrors('selesai');
    }

    public function test_baak_bisa_kelola_gedung_dan_ruang(): void
    {
        $this->actingAs($this->baak)
            ->post(route('master.gedung.store'), ['kode' => 'GA', 'nama' => 'Gedung Andalusia'])
            ->assertSessionHas('sukses');

        $gedung = Gedung::where('kode', 'GA')->first();

        $this->actingAs($this->baak)
            ->post(route('master.ruang.store'), [
                'gedung_id' => $gedung->id, 'kode' => 'GA-101', 'nama' => 'Ruang 101',
                'kapasitas' => 40, 'jenis' => 'kelas',
            ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('ruang', ['kode' => 'GA-101', 'kapasitas' => 40]);
    }

    public function test_baak_bisa_tambah_dosen_dan_nidn_duplikat_ditolak(): void
    {
        $data = [
            'nidn' => '0412089001', 'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L', 'status_kepegawaian' => 'tetap',
        ];

        $this->actingAs($this->baak)
            ->post(route('master.dosen.store'), $data)
            ->assertSessionHas('sukses');

        $this->actingAs($this->baak)
            ->post(route('master.dosen.store'), array_merge($data, ['nama' => 'Orang Lain']))
            ->assertSessionHasErrors('nidn');
    }

    public function test_dosen_pa_tidak_bisa_dihapus(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = $prodi->kurikulum()->create([
            'kode' => 'K2024', 'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L']);
        Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'dosen_pa_id' => $dosen->id, 'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
        ]);

        $this->actingAs($this->baak)
            ->delete(route('master.dosen.destroy', $dosen))
            ->assertSessionHas('gagal');
    }
}
