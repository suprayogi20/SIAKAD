<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CakupanKaprodiTest extends TestCase
{
    use RefreshDatabase;

    private ProgramStudi $prodiA;

    private ProgramStudi $prodiB;

    private Kurikulum $kurikulumA;

    private Kurikulum $kurikulumB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $feb = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $fst = Fakultas::create(['kode' => 'FST', 'nama' => 'Teknologi']);

        $this->prodiA = ProgramStudi::create(['fakultas_id' => $feb->id, 'kode_pddikti' => '61201', 'nama' => 'Manajemen', 'jenjang' => 'S1']);
        $this->prodiB = ProgramStudi::create(['fakultas_id' => $fst->id, 'kode_pddikti' => '55201', 'nama' => 'Informatika', 'jenjang' => 'S1']);

        $this->kurikulumA = Kurikulum::create(['program_studi_id' => $this->prodiA->id, 'kode' => 'KA', 'nama' => 'Kur A', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
        $this->kurikulumB = Kurikulum::create(['program_studi_id' => $this->prodiB->id, 'kode' => 'KB', 'nama' => 'Kur B', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);
    }

    private function kaprodi(ProgramStudi $prodi): User
    {
        $u = User::factory()->create(['program_studi_id' => $prodi->id]);
        $u->assignRole('kaprodi');

        return $u;
    }

    public function test_kaprodi_hanya_melihat_kurikulum_prodinya(): void
    {
        $this->actingAs($this->kaprodi($this->prodiA))
            ->get(route('akademik.kurikulum.index'))
            ->assertOk()
            ->assertSee('Kur A')
            ->assertDontSee('Kur B');
    }

    public function test_kaprodi_tidak_bisa_mengubah_kurikulum_prodi_lain(): void
    {
        // kaprodi prodi A mencoba hapus kurikulum prodi B → 403
        $this->actingAs($this->kaprodi($this->prodiA))
            ->delete(route('akademik.kurikulum.destroy', $this->kurikulumB))
            ->assertForbidden();
    }

    public function test_kaprodi_tidak_bisa_membuat_kurikulum_untuk_prodi_lain(): void
    {
        $this->actingAs($this->kaprodi($this->prodiA))
            ->post(route('akademik.kurikulum.store'), [
                'program_studi_id' => $this->prodiB->id,
                'kode' => 'KX', 'nama' => 'Nakal', 'tahun_mulai' => 2026, 'sks_lulus' => 144,
            ])->assertForbidden();
    }

    public function test_kaprodi_tanpa_cakupan_melihat_kosong(): void
    {
        $u = User::factory()->create(['program_studi_id' => null]);
        $u->assignRole('kaprodi');

        $this->actingAs($u)->get(route('akademik.kurikulum.index'))
            ->assertOk()
            ->assertDontSee('Kur A')
            ->assertDontSee('Kur B');
    }

    public function test_dekan_melihat_semua_prodi_di_fakultasnya(): void
    {
        $feb = Fakultas::where('kode', 'FEB')->first();
        $prodiA2 = ProgramStudi::create(['fakultas_id' => $feb->id, 'kode_pddikti' => '62201', 'nama' => 'Akuntansi', 'jenjang' => 'S1']);
        Kurikulum::create(['program_studi_id' => $prodiA2->id, 'kode' => 'KA2', 'nama' => 'Kur Akuntansi', 'tahun_mulai' => 2024, 'sks_lulus' => 144]);

        $dekan = User::factory()->create(['fakultas_id' => $feb->id]);
        $dekan->assignRole('kaprodi'); // pakai izin kurikulum.kelola; scoping via fakultas_id

        $this->actingAs($dekan)->get(route('akademik.kurikulum.index'))
            ->assertOk()
            ->assertSee('Kur A')          // prodi Manajemen (FEB)
            ->assertSee('Kur Akuntansi')  // prodi Akuntansi (FEB)
            ->assertDontSee('Kur B');     // prodi Informatika (FST) — beda fakultas
    }

    public function test_admin_melihat_semua_prodi(): void
    {
        $admin = User::where('username', 'admin')->first();

        $this->actingAs($admin)->get(route('akademik.kurikulum.index'))
            ->assertOk()
            ->assertSee('Kur A')
            ->assertSee('Kur B');
    }
}
