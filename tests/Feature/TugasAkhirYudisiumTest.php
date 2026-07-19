<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Models\Yudisium;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TugasAkhirYudisiumTest extends TestCase
{
    use RefreshDatabase;

    private User $akunMahasiswa;

    private User $akunPembimbing;

    private User $baak;

    private Mahasiswa $mahasiswa;

    private Dosen $pembimbing;

    private Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, KonfigurasiSeeder::class]);

        $this->baak = User::factory()->create();
        $this->baak->assignRole('baak');

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);

        $this->akunPembimbing = User::factory()->create();
        $this->akunPembimbing->assignRole('dosen');
        $this->pembimbing = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $this->akunPembimbing->id]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '22612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2004-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2022, 'tanggal_masuk' => '2022-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);
    }

    private function taSiapSidang(): TugasAkhir
    {
        $this->actingAs($this->akunMahasiswa)->post(route('tugas-akhir.store'), [
            'jenis' => 'skripsi', 'judul' => 'Analisis Pembiayaan Syariah pada UMKM',
        ]);
        $ta = TugasAkhir::first();

        $this->actingAs($this->baak)->patch(route('akademik.ta.setujui', $ta), [
            'pembimbing1_id' => $this->pembimbing->id,
        ]);

        // 8 bimbingan tervalidasi
        for ($i = 1; $i <= 8; $i++) {
            $this->actingAs($this->akunMahasiswa)->post(route('tugas-akhir.bimbingan'), [
                'tanggal' => now()->subDays(9 - $i)->toDateString(), 'topik' => "Bimbingan ke-{$i}",
            ]);
        }
        foreach ($ta->bimbingan()->get() as $log) {
            $this->actingAs($this->akunPembimbing)->patch(route('bimbingan.validasi', $log));
        }

        return $ta->fresh();
    }

    public function test_alur_ta_lengkap_sampai_selesai(): void
    {
        $ta = $this->taSiapSidang();
        $this->assertSame('bimbingan', $ta->status);
        $this->assertSame(8, $ta->bimbingan()->where('is_disetujui', true)->count());

        $this->actingAs($this->baak)->patch(route('akademik.ta.sidang', $ta), [
            'jadwal_sidang' => now()->addWeek()->format('Y-m-d H:i:s'),
            'penguji1_id' => $this->pembimbing->id,
        ])->assertSessionHas('sukses');
        $this->assertSame('sidang', $ta->fresh()->status);

        $this->actingAs($this->baak)->patch(route('akademik.ta.hasil', $ta), [
            'nilai_sidang' => 88, 'keputusan' => 'selesai',
        ])->assertSessionHas('sukses');

        $ta->refresh();
        $this->assertSame('selesai', $ta->status);
        $this->assertSame('A', $ta->nilai_huruf); // 88 → A
    }

    public function test_sidang_ditolak_bila_bimbingan_kurang(): void
    {
        $this->actingAs($this->akunMahasiswa)->post(route('tugas-akhir.store'), [
            'jenis' => 'skripsi', 'judul' => 'Judul Uji',
        ]);
        $ta = TugasAkhir::first();
        $this->actingAs($this->baak)->patch(route('akademik.ta.setujui', $ta), [
            'pembimbing1_id' => $this->pembimbing->id,
        ]);

        $this->actingAs($this->baak)->patch(route('akademik.ta.sidang', $ta), [
            'jadwal_sidang' => now()->addWeek()->format('Y-m-d H:i:s'),
            'penguji1_id' => $this->pembimbing->id,
        ])->assertSessionHas('gagal');
    }

    public function test_pengajuan_dobel_ditolak(): void
    {
        $this->actingAs($this->akunMahasiswa)->post(route('tugas-akhir.store'), [
            'jenis' => 'skripsi', 'judul' => 'Judul Pertama',
        ])->assertSessionHas('sukses');

        $this->actingAs($this->akunMahasiswa)->post(route('tugas-akhir.store'), [
            'jenis' => 'skripsi', 'judul' => 'Judul Kedua',
        ])->assertSessionHas('gagal');
    }

    public function test_yudisium_menolak_yang_belum_layak_dan_meluluskan_yang_layak(): void
    {
        $ta = $this->taSiapSidang();
        $this->actingAs($this->baak)->patch(route('akademik.ta.sidang', $ta), [
            'jadwal_sidang' => now()->addWeek()->format('Y-m-d H:i:s'),
            'penguji1_id' => $this->pembimbing->id,
        ]);
        $this->actingAs($this->baak)->patch(route('akademik.ta.hasil', $ta), [
            'nilai_sidang' => 90, 'keputusan' => 'selesai',
        ]);

        // belum layak: SKS/IPK belum ada
        $this->actingAs($this->baak)->post(route('akademik.yudisium.usulkan', $this->mahasiswa))
            ->assertSessionHas('gagal');

        // penuhi syarat akademik (AKM kumulatif)
        MahasiswaSemester::create([
            'mahasiswa_id' => $this->mahasiswa->id, 'periode_id' => $this->periode->id,
            'status' => 'aktif', 'sks_semester' => 20, 'ips' => 3.8, 'sks_total' => 144, 'ipk' => 3.62,
        ]);

        $this->actingAs($this->baak)->post(route('akademik.yudisium.usulkan', $this->mahasiswa))
            ->assertSessionHas('sukses');

        $yudisium = Yudisium::first();
        $this->assertSame('Dengan Pujian', $yudisium->predikat); // IPK 3.62

        // tetapkan SK → status mahasiswa lulus
        $this->actingAs($this->baak)->patch(route('akademik.yudisium.tetapkan', $yudisium), [
            'nomor_sk' => 'SK/YUD/001/2026', 'tanggal_yudisium' => now()->toDateString(),
        ])->assertSessionHas('sukses');

        $this->assertSame('lulus', $this->mahasiswa->fresh()->status);
        $this->assertDatabaseHas('mahasiswa_status_log', [
            'mahasiswa_id' => $this->mahasiswa->id, 'status_baru' => 'lulus', 'nomor_sk' => 'SK/YUD/001/2026',
        ]);

        // wisuda + ijazah
        $this->actingAs($this->baak)->patch(route('akademik.yudisium.wisuda', $yudisium), [
            'tanggal_wisuda' => now()->addMonth()->toDateString(), 'nomor_ijazah' => 'PIN-123456',
        ])->assertSessionHas('sukses');

        $this->assertSame('PIN-123456', $yudisium->fresh()->nomor_ijazah);
    }

    public function test_halaman_ta_terbuka(): void
    {
        $this->taSiapSidang();

        $this->actingAs($this->akunMahasiswa)->get(route('tugas-akhir.index'))
            ->assertOk()->assertSee('Analisis Pembiayaan');

        $this->actingAs($this->akunPembimbing)->get(route('bimbingan.index'))
            ->assertOk()->assertSee('Siti Rahma');

        $this->actingAs($this->baak)->get(route('akademik.ta.index'))
            ->assertOk()->assertSee('Siti Rahma');

        $this->actingAs($this->baak)->get(route('akademik.yudisium.index'))
            ->assertOk()->assertSee('Kandidat Yudisium');
    }
}
