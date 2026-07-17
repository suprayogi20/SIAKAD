<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Pengaturan;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MahasiswaService
{
    /**
     * Buat mahasiswa beserta akun login-nya (username = NIM,
     * password awal = tanggal lahir format ddmmyyyy).
     */
    public function buatDenganAkun(array $data): Mahasiswa
    {
        return DB::transaction(function () use ($data) {
            $email = ($data['email'] ?? null)
                ?: $data['nim'].'@'.Pengaturan::nilai('email_mahasiswa_domain', 'student.tazkia.ac.id');

            $user = User::create([
                'name' => $data['nama'],
                'username' => $data['nim'],
                'email' => $email,
                'password' => Carbon::parse($data['tanggal_lahir'])->format('dmY'),
                'is_aktif' => true,
            ]);
            $user->assignRole('mahasiswa');

            return Mahasiswa::create($data + ['user_id' => $user->id]);
        });
    }

    /**
     * Generate NIM berdasarkan pola di pengaturan `format_nim`.
     * Token yang didukung: {tahun2}, {tahun4}, {kode_prodi}, {urutN}.
     */
    public function generateNim(ProgramStudi $prodi, int $angkatan): string
    {
        $format = Pengaturan::nilai('format_nim', '{tahun2}{kode_prodi}{urut4}');

        $prefix = str_replace(
            ['{tahun2}', '{tahun4}', '{kode_prodi}'],
            [substr((string) $angkatan, -2), (string) $angkatan, $prodi->kode_pddikti],
            $format
        );

        preg_match('/\{urut(\d)\}/', $prefix, $m);
        $lebarUrut = isset($m[1]) ? (int) $m[1] : 4;
        $prefix = preg_replace('/\{urut\d\}/', '', $prefix);

        $terakhir = Mahasiswa::withTrashed()
            ->where('nim', 'like', $prefix.'%')
            ->lockForUpdate()
            ->max('nim');

        $urut = $terakhir ? ((int) substr($terakhir, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $urut, $lebarUrut, '0', STR_PAD_LEFT);
    }
}
