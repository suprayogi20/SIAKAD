<?php

namespace App\Http\Controllers;

use App\Models\DokumenPengajuan;

class VerifikasiController extends Controller
{
    /** Halaman publik cek keaslian surat via kode/QR (tanpa login). */
    public function show(string $kode)
    {
        $dokumen = DokumenPengajuan::where('kode_verifikasi', $kode)
            ->where('status', 'disetujui')
            ->with('mahasiswa.programStudi')
            ->first();

        return view('verifikasi', ['dokumen' => $dokumen, 'kode' => $kode]);
    }
}
