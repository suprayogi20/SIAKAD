<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\JadwalUjian;
use App\Models\KelasKuliah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalUjianController extends Controller
{
    use MembatasiCakupanProdi;

    public function store(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['uts', 'uas'])],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang_id' => ['nullable', 'exists:ruang,id'],
        ]);

        JadwalUjian::updateOrCreate(
            ['kelas_kuliah_id' => $kelas->id, 'jenis' => $data['jenis']],
            $data
        );

        return back()->with('sukses', 'Jadwal '.strtoupper($data['jenis'])." kelas {$kelas->mataKuliah->kode} {$kelas->nama} disimpan.");
    }

    public function destroy(KelasKuliah $kelas, JadwalUjian $ujian)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);
        abort_unless($ujian->kelas_kuliah_id === $kelas->id, 404);
        $ujian->delete();

        return back()->with('sukses', 'Jadwal ujian dihapus.');
    }
}
