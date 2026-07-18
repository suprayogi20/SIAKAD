<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\JenisBiaya;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\User;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private Periode $periode;

    private ProgramStudi $prodi;

    private Kurikulum $kurikulum;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, KonfigurasiSeeder::class]);

        $this->petugas = User::factory()->create();
        $this->petugas->assignRole('keuangan');

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $this->kurikulum = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01',
        ]);
    }

    private function buatTarifSpp(int $umum = 5000000, ?int $khususProdi = null): JenisBiaya
    {
        $spp = JenisBiaya::create(['kode' => 'SPP', 'nama' => 'SPP Semester']);
        Tarif::create(['jenis_biaya_id' => $spp->id, 'nominal' => $umum]);
        if ($khususProdi) {
            Tarif::create(['jenis_biaya_id' => $spp->id, 'program_studi_id' => $this->prodi->id, 'nominal' => $khususProdi]);
        }

        return $spp;
    }

    private function generate(): void
    {
        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.generate'), [
            'periode_id' => $this->periode->id,
            'jatuh_tempo' => now()->addMonth()->toDateString(),
        ]);
    }

    public function test_generate_tagihan_memakai_tarif_paling_spesifik(): void
    {
        $this->buatTarifSpp(umum: 5000000, khususProdi: 6500000);

        $this->generate();

        $tagihan = Tagihan::where('mahasiswa_id', $this->mahasiswa->id)->first();
        $this->assertNotNull($tagihan);
        $this->assertSame(6500000, (int) $tagihan->total); // tarif prodi menang
        $this->assertSame("TGH-20261-{$this->mahasiswa->nim}", $tagihan->nomor);
    }

    public function test_generate_ulang_tidak_membuat_dobel(): void
    {
        $this->buatTarifSpp();
        $this->generate();
        $this->generate();

        $this->assertSame(1, Tagihan::where('mahasiswa_id', $this->mahasiswa->id)->count());
    }

    public function test_pembayaran_penuh_melunasi_dan_sebagian_berstatus_sebagian(): void
    {
        $this->buatTarifSpp(umum: 1000000);
        $this->generate();
        $tagihan = Tagihan::first();

        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.bayar', $tagihan), [
            'nominal' => 400000, 'metode' => 'transfer', 'tanggal' => now()->toDateString(),
        ])->assertSessionHas('sukses');
        $this->assertSame('sebagian', $tagihan->fresh()->status);

        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.bayar', $tagihan), [
            'nominal' => 600000, 'metode' => 'tunai', 'tanggal' => now()->toDateString(),
        ])->assertSessionHas('sukses');
        $this->assertSame('lunas', $tagihan->fresh()->status);

        // melebihi sisa ditolak
        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.bayar', $tagihan), [
            'nominal' => 1, 'metode' => 'tunai', 'tanggal' => now()->toDateString(),
        ])->assertSessionHas('gagal');
    }

    public function test_potongan_mengurangi_total(): void
    {
        $this->buatTarifSpp(umum: 1000000);
        $this->generate();
        $tagihan = Tagihan::first();

        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.potongan', $tagihan), [
            'nama' => 'Beasiswa Prestasi', 'nominal' => 250000,
        ])->assertSessionHas('sukses');

        $tagihan->refresh();
        $this->assertSame(750000, (int) $tagihan->total);
        $this->assertDatabaseHas('tagihan_detail', ['tagihan_id' => $tagihan->id, 'nominal' => -250000]);
    }

    public function test_krs_diblokir_saat_menunggak_dan_terbuka_setelah_lunas(): void
    {
        KalenderAkademik::create([
            'periode_id' => $this->periode->id, 'kegiatan' => 'krs',
            'mulai' => now()->subDay(), 'selesai' => now()->addDays(7),
        ]);
        $mk = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30,
        ]);

        $akun = User::factory()->create();
        $akun->assignRole('mahasiswa');
        $this->mahasiswa->update(['user_id' => $akun->id]);

        $this->buatTarifSpp(umum: 1000000);
        $this->generate();

        // menunggak → KRS diblokir
        $this->actingAs($akun)->post(route('krs.ambil'), ['kelas_kuliah_id' => $kelas->id])
            ->assertSessionHas('gagal');

        // lunasi → KRS terbuka
        $tagihan = Tagihan::first();
        $this->actingAs($this->petugas)->post(route('keuangan.tagihan.bayar', $tagihan), [
            'nominal' => 1000000, 'metode' => 'transfer', 'tanggal' => now()->toDateString(),
        ]);

        $this->actingAs($akun)->post(route('krs.ambil'), ['kelas_kuliah_id' => $kelas->id])
            ->assertSessionHas('sukses');
    }

    public function test_mahasiswa_melihat_tagihannya(): void
    {
        $akun = User::factory()->create();
        $akun->assignRole('mahasiswa');
        $this->mahasiswa->update(['user_id' => $akun->id]);

        $this->buatTarifSpp(umum: 1000000);
        $this->generate();

        $this->actingAs($akun)->get(route('tagihan-saya.index'))
            ->assertOk()
            ->assertSee('SPP Semester')
            ->assertSee('Belum Bayar');
    }

    public function test_baak_tidak_bisa_akses_keuangan(): void
    {
        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->get(route('keuangan.tagihan.index'))->assertForbidden();
    }

    public function test_halaman_keuangan_terbuka(): void
    {
        $this->buatTarifSpp();
        $this->generate();

        $this->actingAs($this->petugas)->get(route('keuangan.tarif.index'))->assertOk()->assertSee('SPP');
        $this->actingAs($this->petugas)->get(route('keuangan.tagihan.index'))->assertOk()->assertSee('Siti Rahma');
        $this->actingAs($this->petugas)->get(route('keuangan.tagihan.show', Tagihan::first()))->assertOk()->assertSee('Rincian Tagihan');
    }
}
