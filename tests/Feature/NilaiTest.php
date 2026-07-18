<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NilaiTest extends TestCase
{
    use RefreshDatabase;

    private User $akunDosen;

    private User $akunMahasiswa;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private Periode $periode;

    private KelasKuliah $kelas;

    private KrsDetail $detail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, KonfigurasiSeeder::class]);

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

        $this->akunDosen = User::factory()->create();
        $this->akunDosen->assignRole('dosen');
        $this->dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $this->akunDosen->id]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 1,
        ]);
        $this->kelas->dosen()->create(['dosen_id' => $this->dosen->id, 'sks_diampu' => 3]);

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id, 'periode_id' => $this->periode->id,
            'status' => 'disetujui', 'sks_maks' => 20,
        ]);
        $this->detail = $krs->detail()->create(['kelas_kuliah_id' => $this->kelas->id, 'status' => 'aktif']);
    }

    private function aturKomponen(): void
    {
        $this->actingAs($this->akunDosen)->post(route('nilai.komponen', $this->kelas), [
            'komponen' => [
                ['nama' => 'Tugas', 'bobot' => 30],
                ['nama' => 'UTS', 'bobot' => 30],
                ['nama' => 'UAS', 'bobot' => 40],
            ],
        ]);
    }

    public function test_bobot_tidak_100_ditolak(): void
    {
        $this->actingAs($this->akunDosen)->post(route('nilai.komponen', $this->kelas), [
            'komponen' => [['nama' => 'Tugas', 'bobot' => 50], ['nama' => 'UAS', 'bobot' => 40]],
        ])->assertSessionHas('gagal');
    }

    public function test_dosen_non_pengampu_ditolak(): void
    {
        $lain = User::factory()->create();
        $lain->assignRole('dosen');
        Dosen::create(['nama' => 'Lain', 'jenis_kelamin' => 'L', 'user_id' => $lain->id]);

        $this->actingAs($lain)->get(route('nilai.show', $this->kelas))->assertForbidden();
    }

    public function test_input_dan_publikasi_menghitung_nilai_akhir_dan_akm(): void
    {
        $this->aturKomponen();
        $komponen = $this->kelas->komponenNilai()->orderBy('urutan')->get();

        $this->actingAs($this->akunDosen)->post(route('nilai.simpan', $this->kelas), [
            'nilai' => [$this->detail->id => [
                $komponen[0]->id => 90, // Tugas 30%
                $komponen[1]->id => 80, // UTS 30%
                $komponen[2]->id => 85, // UAS 40%
            ]],
        ])->assertSessionHas('sukses');

        $this->actingAs($this->akunDosen)->post(route('nilai.publikasi', $this->kelas))
            ->assertSessionHas('sukses');

        $this->detail->refresh();
        // 90*0.3 + 80*0.3 + 85*0.4 = 85 → A (85–100, mutu 4.00)
        $this->assertSame('85.00', (string) $this->detail->nilai_angka);
        $this->assertSame('A', $this->detail->nilai_huruf);
        $this->assertSame('lulus', $this->detail->nilai_status);

        $akm = $this->mahasiswa->semester()->where('periode_id', $this->periode->id)->first();
        $this->assertNotNull($akm);
        $this->assertSame('4.00', (string) $akm->ips);
        $this->assertSame('4.00', (string) $akm->ipk);
        $this->assertSame(3, $akm->sks_semester);
        $this->assertSame(3, $akm->sks_total);
    }

    public function test_nilai_terkunci_tidak_bisa_diubah(): void
    {
        $this->aturKomponen();
        $this->detail->update(['nilai_terkunci' => true]);
        $komponen = $this->kelas->komponenNilai()->first();

        $this->actingAs($this->akunDosen)->post(route('nilai.simpan', $this->kelas), [
            'nilai' => [$this->detail->id => [$komponen->id => 50]],
        ]);

        $this->assertDatabaseMissing('nilai_komponen', ['krs_detail_id' => $this->detail->id]);

        // komponen juga tidak bisa diubah
        $this->actingAs($this->akunDosen)->post(route('nilai.komponen', $this->kelas), [
            'komponen' => [['nama' => 'UAS', 'bobot' => 100]],
        ])->assertSessionHas('gagal');
    }

    public function test_baak_bisa_kunci_nilai(): void
    {
        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->post(route('akademik.kelas.kunci-nilai', $this->kelas))
            ->assertSessionHas('sukses');

        $this->assertTrue($this->detail->fresh()->nilai_terkunci);
    }

    public function test_mahasiswa_melihat_khs_dan_transkrip(): void
    {
        $this->aturKomponen();
        $komponen = $this->kelas->komponenNilai()->orderBy('urutan')->get();
        $this->actingAs($this->akunDosen)->post(route('nilai.simpan', $this->kelas), [
            'nilai' => [$this->detail->id => [
                $komponen[0]->id => 70, $komponen[1]->id => 70, $komponen[2]->id => 70,
            ]],
        ]);
        $this->actingAs($this->akunDosen)->post(route('nilai.publikasi', $this->kelas));

        $this->actingAs($this->akunMahasiswa)->get(route('khs.index'))
            ->assertOk()
            ->assertSee('EKO101')
            ->assertSee('Transkrip Sementara')
            ->assertSee('B'); // 70 → B
    }

    public function test_halaman_kelas_saya_terbuka(): void
    {
        $this->actingAs($this->akunDosen)->get(route('nilai.index'))
            ->assertOk()
            ->assertSee('EKO101')
            ->assertSee('Kelola Nilai');
    }
}
