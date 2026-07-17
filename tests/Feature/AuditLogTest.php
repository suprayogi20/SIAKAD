<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(): Mahasiswa
    {
        $fakultas = Fakultas::create(['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi dan Bisnis']);
        $prodi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'kode_pddikti' => '61201',
            'nama' => 'Manajemen',
            'jenjang' => 'S1',
        ]);
        $kurikulum = Kurikulum::create([
            'program_studi_id' => $prodi->id,
            'kode' => 'K2024',
            'nama' => 'Kurikulum 2024',
            'tahun_mulai' => 2024,
            'sks_lulus' => 144,
        ]);

        return Mahasiswa::create([
            'nim' => '24612010001',
            'nama' => 'Siti Rahma',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2006-03-15',
            'nama_ibu' => 'Aminah',
            'program_studi_id' => $prodi->id,
            'kurikulum_id' => $kurikulum->id,
            'angkatan' => 2024,
            'tanggal_masuk' => '2024-09-01',
        ]);
    }

    public function test_perubahan_mahasiswa_tercatat_di_audit_log(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'create',
            'tabel' => 'mahasiswa',
            'record_id' => $mahasiswa->id,
        ]);

        $mahasiswa->update(['nama' => 'Siti Rahma Putri']);

        $log = AuditLog::where('tabel', 'mahasiswa')
            ->where('aksi', 'update')
            ->where('record_id', $mahasiswa->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('Siti Rahma', $log->data_lama['nama']);
        $this->assertSame('Siti Rahma Putri', $log->data_baru['nama']);
    }

    public function test_nik_terenkripsi_di_database(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $mahasiswa->update(['nik' => '3201234567890001']);

        $mentah = \DB::table('mahasiswa')->where('id', $mahasiswa->id)->value('nik');

        $this->assertNotSame('3201234567890001', $mentah);
        $this->assertSame('3201234567890001', $mahasiswa->fresh()->nik);
    }

    public function test_dosen_teraudit(): void
    {
        $dosen = Dosen::create([
            'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L',
            'nidn' => '0412089001',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'create',
            'tabel' => 'dosen',
            'record_id' => $dosen->id,
        ]);
    }
}
