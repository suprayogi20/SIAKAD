<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smoke test: semua halaman admin harus render tanpa error. */
class HalamanAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_index_admin_terbuka(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::where('username', 'admin')->first();

        foreach ([
            'master.fakultas.index',
            'master.program-studi.index',
            'master.periode.index',
            'master.kalender-akademik.index',
            'master.ruang.index',
            'master.dosen.index',
            'akademik.kurikulum.index',
            'akademik.mata-kuliah.index',
            'akademik.mahasiswa.index',
            'akademik.mahasiswa.impor',
            'akademik.kelas.index',
            'akademik.beban-dosen',
        ] as $rute) {
            $this->actingAs($admin)->get(route($rute))->assertOk();
        }

        // gedung.index dialihkan ke halaman gabungan Gedung & Ruang
        $this->actingAs($admin)->get(route('master.gedung.index'))
            ->assertRedirect(route('master.ruang.index'));
    }
}
