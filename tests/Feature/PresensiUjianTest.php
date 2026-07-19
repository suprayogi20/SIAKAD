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
use App\Models\Pertemuan;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresensiUjianTest extends TestCase
{
    use RefreshDatabase;

    private User $akunDosen;

    private User $akunMahasiswa;

    private KelasKuliah $kelas;

    private KrsDetail $detail;

    private Periode $periode;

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
        $dosen = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $this->akunDosen->id]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $prodi->id, 'nama' => 'A', 'kuota' => 30,
        ]);
        $this->kelas->dosen()->create(['dosen_id' => $dosen->id, 'sks_diampu' => 3]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);
        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id, 'periode_id' => $this->periode->id,
            'status' => 'disetujui', 'sks_maks' => 20,
        ]);
        $this->detail = $krs->detail()->create(['kelas_kuliah_id' => $this->kelas->id, 'status' => 'aktif']);
    }

    private function buatPertemuanDenganPresensi(string $status): Pertemuan
    {
        $this->actingAs($this->akunDosen)->post(route('presensi.store', $this->kelas), [
            'tanggal' => now()->toDateString(), 'materi' => 'Materi uji', 'metode' => 'offline',
        ]);
        $pertemuan = $this->kelas->pertemuan()->latest('pertemuan_ke')->first();

        $this->actingAs($this->akunDosen)->post(route('presensi.simpan', [$this->kelas, $pertemuan]), [
            'status' => [$this->detail->id => $status],
        ]);

        return $pertemuan;
    }

    public function test_dosen_membuat_pertemuan_dan_mengisi_presensi(): void
    {
        $this->buatPertemuanDenganPresensi('hadir');

        $this->assertDatabaseHas('pertemuan', ['kelas_kuliah_id' => $this->kelas->id, 'pertemuan_ke' => 1]);
        $this->assertDatabaseHas('presensi', ['krs_detail_id' => $this->detail->id, 'status' => 'hadir']);
        $this->assertSame(1, $this->kelas->dosen()->first()->realisasi_pertemuan);
    }

    public function test_dosen_non_pengampu_ditolak(): void
    {
        $lain = User::factory()->create();
        $lain->assignRole('dosen');
        Dosen::create(['nama' => 'Lain', 'jenis_kelamin' => 'L', 'user_id' => $lain->id]);

        $this->actingAs($lain)->get(route('presensi.index', $this->kelas))->assertForbidden();
    }

    public function test_persentase_kehadiran_terhitung(): void
    {
        $this->buatPertemuanDenganPresensi('hadir');
        $this->buatPertemuanDenganPresensi('hadir');
        $this->buatPertemuanDenganPresensi('alpa');
        $this->buatPertemuanDenganPresensi('hadir');

        $this->assertSame(75, $this->detail->fresh()->persentaseKehadiran());
    }

    public function test_baak_menjadwalkan_ujian(): void
    {
        $baak = User::factory()->create();
        $baak->assignRole('baak');

        $this->actingAs($baak)->post(route('akademik.kelas.ujian.simpan', $this->kelas), [
            'jenis' => 'uts', 'tanggal' => now()->addWeeks(2)->toDateString(),
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('jadwal_ujian', ['kelas_kuliah_id' => $this->kelas->id, 'jenis' => 'uts']);
    }

    public function test_kartu_ujian_menandai_kehadiran_di_bawah_ambang(): void
    {
        // 1 hadir dari 4 pertemuan = 25% < 75%
        $this->buatPertemuanDenganPresensi('hadir');
        $this->buatPertemuanDenganPresensi('alpa');
        $this->buatPertemuanDenganPresensi('alpa');
        $this->buatPertemuanDenganPresensi('alpa');

        $this->actingAs($this->akunMahasiswa)->get(route('absensi.index'))
            ->assertOk()
            ->assertSee('Di bawah ambang')
            ->assertSee('di bawah 75%');
    }

    public function test_kartu_ujian_layak_cetak_bila_memenuhi(): void
    {
        $this->buatPertemuanDenganPresensi('hadir');

        $this->actingAs($this->akunMahasiswa)->get(route('absensi.index'))
            ->assertOk()
            ->assertSee('Memenuhi')
            ->assertSee('Cetak Kartu Ujian');
    }
}
