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

class DashboardEksekutifTest extends TestCase
{
    use RefreshDatabase;

    private ProgramStudi $prodiFeb;

    private ProgramStudi $prodiFst;

    private Fakultas $feb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->feb = Fakultas::create(['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi']);
        $fst = Fakultas::create(['kode' => 'FST', 'nama' => 'Fakultas Teknologi']);

        $this->prodiFeb = ProgramStudi::create(['fakultas_id' => $this->feb->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $this->prodiFst = ProgramStudi::create(['fakultas_id' => $fst->id, 'kode_pddikti' => '55201', 'nama' => 'Informatika', 'jenjang' => 'S1']);

        $kFeb = Kurikulum::create(['program_studi_id' => $this->prodiFeb->id, 'kode' => 'KF', 'nama' => 'K', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        $kFst = Kurikulum::create(['program_studi_id' => $this->prodiFst->id, 'kode' => 'KT', 'nama' => 'K', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);

        foreach (range(1, 3) as $i) {
            Mahasiswa::create(['nim' => "24FEB00{$i}", 'nama' => "Mhs FEB {$i}", 'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu', 'program_studi_id' => $this->prodiFeb->id,
                'kurikulum_id' => $kFeb->id, 'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'status' => 'aktif']);
        }
        Mahasiswa::create(['nim' => '24FST001', 'nama' => 'Mhs FST 1', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu', 'program_studi_id' => $this->prodiFst->id,
            'kurikulum_id' => $kFst->id, 'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'status' => 'aktif']);
    }

    public function test_pimpinan_melihat_seluruh_universitas(): void
    {
        $pimpinan = User::factory()->create();
        $pimpinan->assignRole('pimpinan');

        $this->actingAs($pimpinan)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Seluruh Universitas')
            ->assertSee('Manajemen')
            ->assertSee('Informatika');
    }

    public function test_dekan_hanya_melihat_fakultasnya(): void
    {
        $dekan = User::factory()->create(['fakultas_id' => $this->feb->id]);
        $dekan->assignRole('dekan');

        $this->actingAs($dekan)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Fakultas Ekonomi')
            ->assertSee('Manajemen')
            ->assertDontSee('Informatika');
    }

    public function test_mahasiswa_mendapat_dashboard_personal_bukan_eksekutif(): void
    {
        $u = User::factory()->create();
        $u->assignRole('mahasiswa');

        // Dashboard tunggal: mahasiswa dapat dashboard personal, bukan ringkasan eksekutif
        $this->actingAs($u)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ringkasan Institusi');
    }

    public function test_dashboard_pimpinan_adalah_ringkasan_eksekutif(): void
    {
        $pimpinan = User::factory()->create();
        $pimpinan->assignRole('pimpinan');

        // Tidak ada menu terpisah — dashboard utama pimpinan LANGSUNG eksekutif
        $this->actingAs($pimpinan)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Institusi')
            ->assertSee('Dashboard Eksekutif');
    }

    public function test_admin_tetap_dashboard_operasional(): void
    {
        $admin = User::where('username', 'admin')->first();

        // Admin punya mahasiswa.kelola → dashboard operasional, bukan eksekutif
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ringkasan Institusi');
    }
}
