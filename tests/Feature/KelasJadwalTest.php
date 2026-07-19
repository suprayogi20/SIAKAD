<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Gedung;
use App\Models\KelasKuliah;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasJadwalTest extends TestCase
{
    use RefreshDatabase;

    private User $kaprodi;

    private Periode $periode;

    private ProgramStudi $prodi;

    private MataKuliah $mk;

    private Dosen $dosen;

    private Ruang $ruang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);

        $this->kaprodi = User::factory()->create(['program_studi_id' => $this->prodi->id]);
        $this->kaprodi->assignRole('kaprodi');
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $this->mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->periode = Periode::create([
            'kode' => '20261', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'is_aktif' => true,
        ]);
        $this->dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L']);
        $gedung = Gedung::create(['kode' => 'GA', 'nama' => 'Gedung A']);
        $this->ruang = Ruang::create([
            'gedung_id' => $gedung->id, 'kode' => 'GA-101', 'nama' => 'R101',
            'kapasitas' => 40, 'jenis' => 'kelas',
        ]);
    }

    private function buatKelas(string $nama = 'A', int $kuota = 30): KelasKuliah
    {
        return KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $this->mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => $nama, 'kuota' => $kuota,
        ]);
    }

    public function test_buka_kelas_dan_nama_duplikat_ditolak(): void
    {
        $data = [
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $this->mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30,
            'mode_kuliah' => 'offline',
        ];

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.store'), $data)
            ->assertSessionHas('sukses');

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.store'), $data)
            ->assertSessionHasErrors('nama');
    }

    public function test_plotting_dosen_dan_batas_total_sks(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->kaprodi)
            ->post(route('akademik.kelas.dosen.tambah', $kelas), [
                'dosen_id' => $this->dosen->id, 'sks_diampu' => 2,
            ])->assertSessionHas('sukses');

        // dosen sama dua kali → ditolak
        $this->actingAs($this->kaprodi)
            ->post(route('akademik.kelas.dosen.tambah', $kelas), [
                'dosen_id' => $this->dosen->id, 'sks_diampu' => 1,
            ])->assertSessionHas('gagal');

        // melebihi sisa SKS MK (3 - 2 = 1, minta 2) → ditolak
        $dosen2 = Dosen::create(['nama' => 'Budi', 'jenis_kelamin' => 'L']);
        $this->actingAs($this->kaprodi)
            ->post(route('akademik.kelas.dosen.tambah', $kelas), [
                'dosen_id' => $dosen2->id, 'sks_diampu' => 2,
            ])->assertSessionHas('gagal');
    }

    public function test_jadwal_bentrok_ruang_ditolak(): void
    {
        $kelasA = $this->buatKelas('A');
        $kelasB = $this->buatKelas('B');

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasA), [
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30', 'ruang_id' => $this->ruang->id,
        ])->assertSessionHas('sukses');

        // overlap 10:00 < 10:30 di ruang sama → bentrok
        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasB), [
            'hari' => 1, 'jam_mulai' => '10:00', 'jam_selesai' => '12:30', 'ruang_id' => $this->ruang->id,
        ])->assertSessionHas('gagal');

        // jam tidak overlap → aman
        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasB), [
            'hari' => 1, 'jam_mulai' => '10:30', 'jam_selesai' => '13:00', 'ruang_id' => $this->ruang->id,
        ])->assertSessionHas('sukses');
    }

    public function test_jadwal_bentrok_dosen_ditolak(): void
    {
        $gedung = Gedung::first();
        $ruang2 = Ruang::create([
            'gedung_id' => $gedung->id, 'kode' => 'GA-102', 'nama' => 'R102',
            'kapasitas' => 40, 'jenis' => 'kelas',
        ]);

        $kelasA = $this->buatKelas('A');
        $kelasB = $this->buatKelas('B');
        $kelasA->dosen()->create(['dosen_id' => $this->dosen->id, 'sks_diampu' => 3]);
        $kelasB->dosen()->create(['dosen_id' => $this->dosen->id, 'sks_diampu' => 3]);

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasA), [
            'hari' => 2, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30', 'ruang_id' => $this->ruang->id,
        ])->assertSessionHas('sukses');

        // ruang beda tapi dosen sama & jam overlap → bentrok dosen
        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasB), [
            'hari' => 2, 'jam_mulai' => '09:00', 'jam_selesai' => '11:30', 'ruang_id' => $ruang2->id,
        ])->assertSessionHas('gagal');

        // hari beda → aman
        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelasB), [
            'hari' => 3, 'jam_mulai' => '09:00', 'jam_selesai' => '11:30', 'ruang_id' => $ruang2->id,
        ])->assertSessionHas('sukses');
    }

    public function test_kuota_melebihi_kapasitas_ruang_ditolak(): void
    {
        $kelas = $this->buatKelas('A', 60); // ruang kapasitas 40

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelas), [
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30', 'ruang_id' => $this->ruang->id,
        ])->assertSessionHas('gagal');
    }

    public function test_kelas_offline_wajib_ruang(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->kaprodi)->post(route('akademik.kelas.jadwal.tambah', $kelas), [
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30',
        ])->assertSessionHas('gagal');
    }
}
