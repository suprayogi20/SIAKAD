<?php

namespace Tests\Feature;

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
            ->assertSee('Selamat datang kembali')
            ->assertSee('NIM / NIDN / Email');
    }

    public function test_mahasiswa_melihat_dashboard_dengan_menu_krs(): void
    {
        $user = User::factory()->create(['name' => 'Siti Rahma', 'username' => '24612010001']);
        $user->assignRole('mahasiswa');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Assalamualaikum, Siti')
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

    public function test_pengguna_login_diarahkan_dari_root_ke_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('mahasiswa');

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }
}
