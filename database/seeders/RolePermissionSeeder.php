<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran & permission SIAKAD. Permission = gerbang per modul;
 * pembatasan lingkup data (prodi sendiri, kelas sendiri, data sendiri)
 * ditegakkan di Policy, bukan di sini.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Master data & konfigurasi
            'master.lihat', 'master.kelola',
            'pengaturan.kelola',
            // Kurikulum & mata kuliah
            'kurikulum.lihat', 'kurikulum.kelola',
            // Mahasiswa
            'mahasiswa.lihat', 'mahasiswa.kelola', 'mahasiswa.impor', 'mahasiswa.ubah-status',
            // Kelas & jadwal
            'kelas.lihat', 'kelas.kelola',
            // KRS
            'krs.isi', 'krs.setujui', 'krs.kelola',
            // Nilai
            'nilai.input', 'nilai.lihat-semua', 'nilai.kunci', 'nilai.setujui-perubahan',
            // Keuangan
            'keuangan.lihat', 'keuangan.kelola',
            // Pelaporan PDDIKTI
            'feeder.sinkron',
            // Tugas akhir & kelulusan
            'ta.kelola', 'yudisium.kelola',
            // EDOM (evaluasi dosen oleh mahasiswa)
            'edom.kelola',
            // Pengumuman
            'pengumuman.kelola',
            // Laporan & sistem
            'laporan.akademik',
            'dashboard.eksekutif',
            'user.kelola',
            'audit.lihat',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $roles = [
            'admin' => $permissions, // semua
            'baak' => [
                'master.lihat', 'master.kelola', 'pengaturan.kelola',
                'kurikulum.lihat',
                'mahasiswa.lihat', 'mahasiswa.kelola', 'mahasiswa.impor', 'mahasiswa.ubah-status',
                'kelas.lihat', 'kelas.kelola',
                'krs.kelola',
                'nilai.lihat-semua', 'nilai.kunci', 'nilai.setujui-perubahan',
                'ta.kelola', 'yudisium.kelola',
                'laporan.akademik',
                'edom.kelola',
                'pengumuman.kelola',
            ],
            'kaprodi' => [
                'master.lihat',
                'kurikulum.lihat', 'kurikulum.kelola',
                'mahasiswa.lihat',
                'kelas.lihat', 'kelas.kelola',
                'nilai.lihat-semua',
                'ta.kelola',
                'laporan.akademik',
                'dashboard.eksekutif',
            ],
            'dekan' => [
                'master.lihat',
                'kurikulum.lihat',
                'mahasiswa.lihat',
                'kelas.lihat',
                'nilai.lihat-semua',
                'laporan.akademik',
                'dashboard.eksekutif',
            ],
            'dosen' => [
                'kelas.lihat',
                'mahasiswa.lihat',
                'nilai.input',
            ],
            'dosen_pa' => [
                'mahasiswa.lihat',
                'krs.setujui',
            ],
            'mahasiswa' => [
                'krs.isi',
            ],
            'keuangan' => [
                'mahasiswa.lihat',
                'keuangan.lihat', 'keuangan.kelola',
            ],
            'operator_pddikti' => [
                'mahasiswa.lihat',
                'kelas.lihat',
                'nilai.lihat-semua',
                'laporan.akademik',
                'feeder.sinkron',
            ],
            'pimpinan' => [
                'master.lihat',
                'mahasiswa.lihat',
                'nilai.lihat-semua',
                'keuangan.lihat',
                'laporan.akademik',
                'dashboard.eksekutif',
            ],
        ];

        foreach ($roles as $role => $perms) {
            Role::findOrCreate($role)->syncPermissions($perms);
        }

        // Akun admin awal — WAJIB ganti password saat pertama produksi
        $admin = User::firstOrCreate(
            ['email' => 'admin@siakad.test'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => env('SEED_ADMIN_PASSWORD', 'ganti-password-ini'),
                'is_aktif' => true,
            ]
        );
        $admin->syncRoles(['admin']);
    }
}
