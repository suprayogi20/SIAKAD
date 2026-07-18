<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\KrsService;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KrsTest extends TestCase
{
    use RefreshDatabase;

    private User $akunMahasiswa;

    private User $akunDosenPa;

    private Mahasiswa $mahasiswa;

    private Dosen $dosenPa;

    private Periode $periode;

    private Kurikulum $kurikulum;

    private ProgramStudi $prodi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, KonfigurasiSeeder::class]);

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
        KalenderAkademik::create([
            'periode_id' => $this->periode->id, 'kegiatan' => 'krs',
            'mulai' => now()->subDay(), 'selesai' => now()->addDays(7),
        ]);

        $this->akunDosenPa = User::factory()->create();
        $this->akunDosenPa->assignRole(['dosen', 'dosen_pa']);
        $this->dosenPa = Dosen::create(['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'user_id' => $this->akunDosenPa->id]);

        $this->akunMahasiswa = User::factory()->create();
        $this->akunMahasiswa->assignRole('mahasiswa');
        $this->mahasiswa = Mahasiswa::create([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'dosen_pa_id' => $this->dosenPa->id, 'angkatan' => 2024,
            'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);
    }

    private function buatKelas(string $kodeMk, int $sks = 3, string $namaKelas = 'A', int $kuota = 30): KelasKuliah
    {
        $mk = MataKuliah::firstOrCreate(
            ['kurikulum_id' => $this->kurikulum->id, 'kode' => $kodeMk],
            ['nama' => "MK {$kodeMk}", 'sks_total' => $sks, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf']
        );

        return KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => $namaKelas, 'kuota' => $kuota,
        ]);
    }

    private function ambil(KelasKuliah $kelas)
    {
        return $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.ambil'), ['kelas_kuliah_id' => $kelas->id]);
    }

    public function test_mahasiswa_bisa_ambil_kelas_dan_kuota_bertambah(): void
    {
        $kelas = $this->buatKelas('EKO101');

        $this->ambil($kelas)->assertSessionHas('sukses');

        $this->assertSame(1, $kelas->fresh()->jumlah_peserta);
        $this->assertDatabaseHas('krs_detail', ['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);
    }

    public function test_kuota_penuh_ditolak(): void
    {
        $kelas = $this->buatKelas('EKO101', kuota: 1);
        $kelas->update(['jumlah_peserta' => 1]);

        $this->ambil($kelas)->assertSessionHas('gagal');
        $this->assertDatabaseMissing('krs_detail', ['kelas_kuliah_id' => $kelas->id]);
    }

    public function test_melebihi_batas_sks_ditolak(): void
    {
        $krs = app(KrsService::class)->bukaKrs($this->mahasiswa, $this->periode);
        $krs->update(['sks_maks' => 5]);

        $this->ambil($this->buatKelas('EKO101', 3))->assertSessionHas('sukses');
        $this->ambil($this->buatKelas('EKO102', 3))->assertSessionHas('gagal'); // 3+3 > 5
    }

    public function test_mk_sama_dua_kelas_ditolak(): void
    {
        $kelasA = $this->buatKelas('EKO101', namaKelas: 'A');
        $kelasB = $this->buatKelas('EKO101', namaKelas: 'B');

        $this->ambil($kelasA)->assertSessionHas('sukses');
        $this->ambil($kelasB)->assertSessionHas('gagal');
    }

    public function test_bentrok_jadwal_ditolak(): void
    {
        $kelasA = $this->buatKelas('EKO101');
        $kelasA->jadwal()->create(['hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30']);
        $kelasB = $this->buatKelas('EKO102');
        $kelasB->jadwal()->create(['hari' => 1, 'jam_mulai' => '10:00', 'jam_selesai' => '12:30']);

        $this->ambil($kelasA)->assertSessionHas('sukses');
        $this->ambil($kelasB)->assertSessionHas('gagal');
    }

    public function test_prasyarat_belum_lulus_ditolak(): void
    {
        $dasar = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id, 'kode' => 'EKO100', 'nama' => 'Dasar',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $kelasLanjut = $this->buatKelas('EKO201');
        $kelasLanjut->mataKuliah->prasyarat()->attach($dasar->id, ['jenis' => 'lulus']);

        $this->ambil($kelasLanjut)->assertSessionHas('gagal');
    }

    public function test_di_luar_masa_krs_ditolak(): void
    {
        KalenderAkademik::query()->delete();
        $kelas = $this->buatKelas('EKO101');

        $this->ambil($kelas)->assertSessionHas('gagal');
    }

    public function test_batal_kelas_mengembalikan_kuota(): void
    {
        $kelas = $this->buatKelas('EKO101');
        $this->ambil($kelas);
        $detail = KrsDetail::first();

        $this->actingAs($this->akunMahasiswa)
            ->delete(route('krs.batal', $detail))
            ->assertSessionHas('sukses');

        $this->assertSame(0, $kelas->fresh()->jumlah_peserta);
    }

    public function test_alur_ajukan_setujui(): void
    {
        $kelas = $this->buatKelas('EKO101');
        $this->ambil($kelas);

        $this->actingAs($this->akunMahasiswa)->post(route('krs.ajukan'))->assertSessionHas('sukses');

        $krs = Krs::first();
        $this->assertSame('diajukan', $krs->status);

        // setelah diajukan, KRS terkunci
        $this->ambil($this->buatKelas('EKO102'))->assertSessionHas('gagal');

        // dosen PA menyetujui
        $this->actingAs($this->akunDosenPa)
            ->patch(route('perwalian.setujui', $krs))
            ->assertSessionHas('sukses');

        $this->assertSame('disetujui', $krs->fresh()->status);
    }

    public function test_alur_revisi(): void
    {
        $kelas = $this->buatKelas('EKO101');
        $this->ambil($kelas);
        $this->actingAs($this->akunMahasiswa)->post(route('krs.ajukan'));
        $krs = Krs::first();

        $this->actingAs($this->akunDosenPa)
            ->patch(route('perwalian.revisi', $krs), ['catatan_pa' => 'Kurangi SKS.'])
            ->assertSessionHas('sukses');

        $krs->refresh();
        $this->assertSame('revisi', $krs->status);
        $this->assertSame('Kurangi SKS.', $krs->catatan_pa);

        // mahasiswa bisa mengubah lagi setelah revisi
        $this->ambil($this->buatKelas('EKO102'))->assertSessionHas('sukses');
    }

    public function test_dosen_pa_lain_tidak_bisa_menyetujui(): void
    {
        $kelas = $this->buatKelas('EKO101');
        $this->ambil($kelas);
        $this->actingAs($this->akunMahasiswa)->post(route('krs.ajukan'));
        $krs = Krs::first();

        $akunLain = User::factory()->create();
        $akunLain->assignRole(['dosen', 'dosen_pa']);
        Dosen::create(['nama' => 'Dosen Lain', 'jenis_kelamin' => 'L', 'user_id' => $akunLain->id]);

        $this->actingAs($akunLain)
            ->patch(route('perwalian.setujui', $krs))
            ->assertForbidden();
    }

    public function test_halaman_krs_dan_perwalian_terbuka(): void
    {
        $this->buatKelas('EKO101');

        $this->actingAs($this->akunMahasiswa)->get(route('krs.index'))
            ->assertOk()
            ->assertSee('Kartu Rencana')
            ->assertSee('EKO101');

        $this->actingAs($this->akunDosenPa)->get(route('perwalian.index'))
            ->assertOk()
            ->assertSee('Siti Rahma');
    }
}
