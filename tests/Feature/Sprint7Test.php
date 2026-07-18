<?php

namespace Tests\Feature;

use App\Models\Dosen;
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

class Sprint7Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::where('username', 'admin')->first();
    }

    public function test_admin_bisa_membuat_pengguna_dengan_peran(): void
    {
        $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'Petugas Keuangan', 'username' => 'keu01',
            'email' => 'keu@tazkia.ac.id', 'password' => 'rahasia123',
            'roles' => ['keuangan'],
        ])->assertSessionHas('sukses');

        $user = User::where('username', 'keu01')->first();
        $this->assertTrue($user->hasRole('keuangan'));
    }

    public function test_admin_tidak_bisa_menonaktifkan_diri_sendiri(): void
    {
        $this->actingAs($this->admin)->put(route('pengguna.update', $this->admin), [
            'name' => $this->admin->name, 'username' => 'admin',
            'email' => $this->admin->email, 'roles' => ['admin'], 'is_aktif' => '0',
        ])->assertSessionHas('gagal');

        $this->assertTrue($this->admin->fresh()->is_aktif);
    }

    public function test_ubah_peran_pengguna(): void
    {
        $user = User::factory()->create(['username' => 'dsn01']);
        $user->assignRole('dosen');

        $this->actingAs($this->admin)->put(route('pengguna.update', $user), [
            'name' => $user->name, 'username' => 'dsn01', 'email' => $user->email,
            'roles' => ['dosen', 'dosen_pa'], 'is_aktif' => '1',
        ])->assertSessionHas('sukses');

        $this->assertTrue($user->fresh()->hasRole('dosen_pa'));
    }

    public function test_baak_tidak_bisa_kelola_pengguna(): void
    {
        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->get(route('pengguna.index'))->assertForbidden();
    }

    public function test_halaman_audit_menampilkan_log(): void
    {
        // aksi teraudit: buat dosen
        Dosen::create(['nama' => 'Ahmad Uji', 'jenis_kelamin' => 'L']);

        $this->actingAs($this->admin)->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Jejak Perubahan Data')
            ->assertSee('dosen');

        // filter tabel
        $this->actingAs($this->admin)->get(route('audit.index', ['tabel' => 'dosen']))
            ->assertOk()
            ->assertSee('create');
    }

    public function test_halaman_jadwal_mahasiswa_dan_dosen(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $prodi->id, 'kode' => 'K2024', 'nama' => 'K2024',
            'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $kelas = KelasKuliah::create([
            'periode_id' => $periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $prodi->id, 'nama' => 'A', 'kuota' => 30,
        ]);
        $kelas->jadwal()->create(['hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30']);

        $akunDosen = User::factory()->create();
        $akunDosen->assignRole('dosen');
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $akunDosen->id]);
        $kelas->dosen()->create(['dosen_id' => $dosen->id, 'sks_diampu' => 3]);

        $akunMhs = User::factory()->create();
        $akunMhs->assignRole('mahasiswa');
        $mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $akunMhs->id,
        ]);
        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id, 'periode_id' => $periode->id,
            'status' => 'disetujui', 'sks_maks' => 20,
        ]);
        $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);

        $this->actingAs($akunMhs)->get(route('jadwal.index'))
            ->assertOk()->assertSee('Senin')->assertSee('Pengantar Ekonomi');

        $this->actingAs($akunDosen)->get(route('jadwal-mengajar.index'))
            ->assertOk()->assertSee('Senin')->assertSee('Pengantar Ekonomi');
    }
}
