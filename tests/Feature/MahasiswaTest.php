<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $baak;

    private ProgramStudi $prodi;

    private Kurikulum $kurikulum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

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
    }

    private function dataMahasiswa(array $override = []): array
    {
        return array_merge([
            'nim' => '24612010001', 'nama' => 'Siti Rahma', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15', 'nama_ibu' => 'Aminah',
            'program_studi_id' => $this->prodi->id, 'kurikulum_id' => $this->kurikulum->id,
            'angkatan' => 2024, 'jenis_pendaftaran' => 'baru', 'tanggal_masuk' => '2024-09-01',
        ], $override);
    }

    public function test_tambah_mahasiswa_otomatis_membuat_akun(): void
    {
        $this->actingAs($this->baak)
            ->post(route('akademik.mahasiswa.store'), $this->dataMahasiswa())
            ->assertSessionHas('sukses');

        $mahasiswa = Mahasiswa::where('nim', '24612010001')->first();
        $this->assertNotNull($mahasiswa->user_id);

        $akun = $mahasiswa->user;
        $this->assertSame('24612010001', $akun->username);
        $this->assertTrue($akun->hasRole('mahasiswa'));
        $this->assertTrue(\Hash::check('15032006', $akun->password)); // ddmmyyyy tanggal lahir
    }

    public function test_kurikulum_beda_prodi_ditolak(): void
    {
        $fakultasLain = Fakultas::create(['kode' => 'FTI', 'nama' => 'Teknologi']);
        $prodiLain = ProgramStudi::create([
            'fakultas_id' => $fakultasLain->id, 'kode_pddikti' => '55201',
            'nama' => 'Informatika', 'jenjang' => 'S1',
        ]);
        $kurikulumLain = Kurikulum::create([
            'program_studi_id' => $prodiLain->id, 'kode' => 'K2024',
            'nama' => 'Kurikulum 2024', 'tahun_mulai' => 2024, 'sks_lulus' => 144,
        ]);

        $this->actingAs($this->baak)
            ->post(route('akademik.mahasiswa.store'), $this->dataMahasiswa([
                'kurikulum_id' => $kurikulumLain->id,
            ]))->assertSessionHasErrors('kurikulum_id');
    }

    public function test_ubah_status_tercatat_di_log(): void
    {
        $this->actingAs($this->baak)->post(route('akademik.mahasiswa.store'), $this->dataMahasiswa());
        $mahasiswa = Mahasiswa::where('nim', '24612010001')->first();

        $this->actingAs($this->baak)
            ->patch(route('akademik.mahasiswa.status', $mahasiswa), [
                'status' => 'cuti', 'nomor_sk' => 'SK/001/2026', 'tanggal_sk' => '2026-07-01',
            ])->assertSessionHas('sukses');

        $this->assertSame('cuti', $mahasiswa->fresh()->status);
        $this->assertDatabaseHas('mahasiswa_status_log', [
            'mahasiswa_id' => $mahasiswa->id,
            'status_lama' => 'aktif', 'status_baru' => 'cuti', 'nomor_sk' => 'SK/001/2026',
        ]);
    }

    public function test_impor_csv_baris_valid_masuk_baris_salah_dilaporkan(): void
    {
        $header = 'nim,nama,nik,nisn,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,nama_ibu,nama_ayah,alamat,kelurahan,kecamatan,kota_kabupaten,provinsi,kode_pos,email,no_hp,asal_sekolah,kode_prodi,kode_kurikulum,angkatan,jalur_masuk,jenis_pendaftaran,tanggal_masuk,status,nidn_dosen_pa';
        $csv = $header."\n"
            .'24612010001,Siti Rahma,,,P,Bogor,2006-03-15,Islam,Aminah,,,,,,,,,,,61201,K2024,2024,reguler,baru,2024-09-01,aktif,'."\n"
            .'24612010002,Budi Santoso,,,L,Depok,2005-11-02,Islam,Fatimah,,,,,,,,,,,61201,K2024,2024,reguler,baru,2024-09-01,aktif,'."\n"
            .'24612010003,Salah Prodi,,,L,Bogor,2005-01-01,Islam,Ibu,,,,,,,,,,,99999,K2024,2024,reguler,baru,2024-09-01,aktif,';

        $respons = $this->actingAs($this->baak)->post(route('akademik.mahasiswa.impor.store'), [
            'berkas' => UploadedFile::fake()->createWithContent('mahasiswa.csv', $csv),
        ]);

        $hasil = session('hasil_impor');
        $this->assertSame(2, $hasil['berhasil']);
        $this->assertCount(1, $hasil['gagal']);
        $this->assertSame(4, $hasil['gagal'][0]['baris']);

        $this->assertDatabaseHas('mahasiswa', ['nim' => '24612010001']);
        $this->assertDatabaseHas('mahasiswa', ['nim' => '24612010002']);
        $this->assertDatabaseHas('users', ['username' => '24612010002']);
        $this->assertDatabaseMissing('mahasiswa', ['nama' => 'Salah Prodi']);
    }

    public function test_impor_nim_kosong_digenerate_otomatis(): void
    {
        $header = 'nim,nama,nik,nisn,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,nama_ibu,nama_ayah,alamat,kelurahan,kecamatan,kota_kabupaten,provinsi,kode_pos,email,no_hp,asal_sekolah,kode_prodi,kode_kurikulum,angkatan,jalur_masuk,jenis_pendaftaran,tanggal_masuk,status,nidn_dosen_pa';
        $csv = $header."\n"
            .',Tanpa Nim,,,L,Bogor,2006-05-05,Islam,Ibunda,,,,,,,,,,,61201,K2024,2026,reguler,baru,2026-09-01,aktif,';

        $this->actingAs($this->baak)->post(route('akademik.mahasiswa.impor.store'), [
            'berkas' => UploadedFile::fake()->createWithContent('mahasiswa.csv', $csv),
        ]);

        // format default {tahun2}{kode_prodi}{urut4} → 26 + 61201 + 0001
        $this->assertDatabaseHas('mahasiswa', ['nim' => '26612010001', 'nama' => 'Tanpa Nim']);
    }

    public function test_dosen_tidak_boleh_impor(): void
    {
        $dosen = User::factory()->create();
        $dosen->assignRole('dosen');

        $this->actingAs($dosen)
            ->post(route('akademik.mahasiswa.impor.store'), [])
            ->assertForbidden();
    }
}
