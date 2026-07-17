<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_semua_peran_terpasang(): void
    {
        foreach ([
            'admin', 'baak', 'kaprodi', 'dosen', 'dosen_pa',
            'mahasiswa', 'keuangan', 'operator_pddikti', 'pimpinan',
        ] as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role]);
        }
    }

    public function test_mahasiswa_hanya_bisa_isi_krs(): void
    {
        $user = User::factory()->create();
        $user->assignRole('mahasiswa');

        $this->assertTrue($user->can('krs.isi'));
        $this->assertFalse($user->can('krs.setujui'));
        $this->assertFalse($user->can('nilai.input'));
        $this->assertFalse($user->can('mahasiswa.kelola'));
    }

    public function test_dosen_pa_bisa_setujui_krs(): void
    {
        $user = User::factory()->create();
        $user->assignRole(['dosen', 'dosen_pa']);

        $this->assertTrue($user->can('nilai.input'));
        $this->assertTrue($user->can('krs.setujui'));
        $this->assertFalse($user->can('nilai.kunci'));
    }

    public function test_admin_punya_semua_permission(): void
    {
        $admin = User::where('username', 'admin')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->can('user.kelola'));
        $this->assertTrue($admin->can('audit.lihat'));
        $this->assertTrue($admin->can('nilai.setujui-perubahan'));
    }
}
