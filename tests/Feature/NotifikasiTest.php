<?php

namespace Tests\Feature;

use App\Console\Commands\KirimPengingatCommand;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Tagihan;
use App\Models\User;
use App\Notifications\NilaiTerbit;
use App\Notifications\PengingatKrs;
use App\Notifications\PengumumanBaru;
use App\Notifications\TagihanJatuhTempo;
use Database\Seeders\KonfigurasiSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $baak;

    private User $akunDosen;

    private User $akunMahasiswa;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private Periode $periode;

    private KelasKuliah $kelas;

    private KrsDetail $detail;

    private ProgramStudi $prodi;

    private Kurikulum $kurikulum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, KonfigurasiSeeder::class]);

        $this->baak = User::factory()->create();
        $this->baak->assignRole('baak');

        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Ekonomi']);
        $this->prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id, 'kode_pddikti' => '61201',
            'nama' => 'Manajemen', 'jenjang' => 'S1',
        ]);
        $this->kurikulum = Kurikulum::create([
            'program_studi_id' => $this->prodi->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);
        $kurikulum = $this->kurikulum;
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
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024, 'tanggal_masuk' => '2024-09-01', 'user_id' => $this->akunMahasiswa->id,
        ]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id, 'kode' => 'EKO101', 'nama' => 'Pengantar Ekonomi',
            'sks_total' => 3, 'jenis' => 'wajib', 'metode_penilaian' => 'huruf',
        ]);
        $this->kelas = KelasKuliah::create([
            'periode_id' => $this->periode->id, 'mata_kuliah_id' => $mk->id,
            'program_studi_id' => $this->prodi->id, 'nama' => 'A', 'kuota' => 30, 'jumlah_peserta' => 1,
        ]);
        $this->kelas->dosen()->create(['dosen_id' => $this->dosen->id, 'sks_diampu' => 3]);

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id, 'periode_id' => $this->periode->id,
            'status' => 'disetujui', 'sks_maks' => 20,
        ]);
        $this->detail = $krs->detail()->create(['kelas_kuliah_id' => $this->kelas->id, 'status' => 'aktif']);
    }

    public function test_mahasiswa_ditolak_kelola_pengumuman(): void
    {
        $this->actingAs($this->akunMahasiswa)
            ->post(route('master.pengumuman.store'), ['judul' => 'Uji', 'isi' => 'Isi uji'])
            ->assertForbidden();
    }

    public function test_baak_publikasi_pengumuman_mengirim_notifikasi(): void
    {
        $lainMhs = User::factory()->create();
        $lainMhs->assignRole('mahasiswa');

        $this->actingAs($this->baak)->post(route('master.pengumuman.store'), [
            'judul' => 'Libur Nasional', 'isi' => 'Perkuliahan diliburkan.', 'target_role' => 'mahasiswa', 'is_aktif' => 1,
        ])->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengumuman', ['judul' => 'Libur Nasional', 'target_role' => 'mahasiswa']);

        // Terkirim ke SEMUA mahasiswa (target_role), bukan ke dosen
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->akunMahasiswa->id, 'type' => PengumumanBaru::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $lainMhs->id, 'type' => PengumumanBaru::class,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $this->akunDosen->id, 'type' => PengumumanBaru::class,
        ]);
    }

    public function test_pengumuman_aktif_tampil_di_dashboard_sasaran(): void
    {
        Pengumuman::create([
            'judul' => 'Info KRS', 'isi' => 'Segera ajukan KRS Anda.',
            'target_role' => 'mahasiswa', 'is_aktif' => true, 'dibuat_oleh' => $this->baak->id,
        ]);
        Pengumuman::create([
            'judul' => 'Rapat Dosen', 'isi' => 'Rapat internal dosen.',
            'target_role' => 'dosen', 'is_aktif' => true, 'dibuat_oleh' => $this->baak->id,
        ]);

        $this->actingAs($this->akunMahasiswa)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Info KRS')
            ->assertDontSee('Rapat Dosen');
    }

    public function test_notifikasi_bisa_ditandai_dibaca(): void
    {
        $this->akunMahasiswa->notify(new PengumumanBaru(Pengumuman::create([
            'judul' => 'Tes', 'isi' => 'Isi tes', 'is_aktif' => true, 'dibuat_oleh' => $this->baak->id,
        ])));
        $notif = $this->akunMahasiswa->notifications()->first();
        $this->assertNull($notif->read_at);

        $this->actingAs($this->akunMahasiswa)->get(route('notifikasi.baca', $notif->id))
            ->assertRedirect();

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_publikasi_nilai_mengirim_notifikasi_ke_peserta(): void
    {
        Notification::fake();

        $this->actingAs($this->akunDosen)->post(route('nilai.komponen', $this->kelas), [
            'komponen' => [['nama' => 'UAS', 'bobot' => 100]],
        ]);
        $komponen = $this->kelas->komponenNilai()->first();
        $this->actingAs($this->akunDosen)->post(route('nilai.simpan', $this->kelas), [
            'nilai' => [$this->detail->id => [$komponen->id => 80]],
        ]);

        $this->actingAs($this->akunDosen)->post(route('nilai.publikasi', $this->kelas))
            ->assertSessionHas('sukses');

        Notification::assertSentTo($this->akunMahasiswa, NilaiTerbit::class);
    }

    public function test_pengingat_krs_terkirim_ke_yang_belum_ajukan_dan_tidak_dobel(): void
    {
        // Mahasiswa ini SUDAH ajukan KRS (lihat setUp) — seharusnya tidak dapat pengingat.
        $belumAjukan = User::factory()->create();
        $belumAjukan->assignRole('mahasiswa');
        Mahasiswa::create([
            'nim' => '24612010002', 'nama' => 'Budi', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2006-01-01', 'nama_ibu' => 'Ibu Budi',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id, 'angkatan' => 2024,
            'tanggal_masuk' => '2024-09-01', 'user_id' => $belumAjukan->id, 'status' => 'aktif',
        ]);

        KalenderAkademik::create([
            'periode_id' => $this->periode->id, 'kegiatan' => 'krs',
            'mulai' => now()->subDays(3), 'selesai' => now()->addHours(12),
        ]);

        $this->artisan(KirimPengingatCommand::class)->assertExitCode(0);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $belumAjukan->id, 'type' => PengingatKrs::class,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $this->akunMahasiswa->id, 'type' => PengingatKrs::class,
        ]);

        // Jalankan lagi — tidak boleh kirim dobel ke mahasiswa yang sama
        $this->artisan(KirimPengingatCommand::class);
        $this->assertSame(1, \DB::table('notifications')->where('type', PengingatKrs::class)->count());
    }

    public function test_pengingat_tagihan_terkirim_dan_tidak_dobel(): void
    {
        $tagihan = Tagihan::create([
            'nomor' => 'TGH-20261-24612010001', 'mahasiswa_id' => $this->mahasiswa->id,
            'periode_id' => $this->periode->id, 'total' => 5000000, 'status' => 'belum_bayar',
            'jatuh_tempo' => now()->addDays(2),
        ]);

        $this->artisan(KirimPengingatCommand::class);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->akunMahasiswa->id, 'type' => TagihanJatuhTempo::class,
        ]);

        $this->artisan(KirimPengingatCommand::class);
        $this->assertSame(1, \DB::table('notifications')
            ->where('type', TagihanJatuhTempo::class)
            ->where('notifiable_id', $this->akunMahasiswa->id)
            ->count());
    }
}
