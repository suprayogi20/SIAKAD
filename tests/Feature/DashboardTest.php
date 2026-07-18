<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Selamat datang di')
            ->assertSee('NIM / NIDN / Email');
    }

    public function test_mahasiswa_melihat_dashboard_dengan_menu_krs(): void
    {
        $user = User::factory()->create(['name' => 'Siti Rahma', 'username' => '24612010001']);
        $user->assignRole('mahasiswa');

        // Menu personal hanya muncul untuk akun yang tertaut ke data mahasiswa
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Siti, ini')
            ->assertSee('KRS')
            ->assertDontSee('Log Audit');
    }

    public function test_admin_melihat_menu_sistem(): void
    {
        $admin = User::where('username', 'admin')->first();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Log Audit')
            ->assertSee('Pengguna')
            ->assertSee('Master Data');
    }

    public function test_admin_tanpa_tautan_tidak_melihat_menu_personal(): void
    {
        $admin = User::where('username', 'admin')->first();

        // Admin punya semua permission, tapi menu personal mahasiswa/dosen
        // tidak muncul karena akunnya tidak tertaut ke data tersebut
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Kelas Saya & Input Nilai')
            ->assertDontSee('Perwalian')
            ->assertDontSee('Nilai & Transkrip');
    }

    public function test_pengguna_login_diarahkan_dari_root_ke_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('mahasiswa');

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }
}
