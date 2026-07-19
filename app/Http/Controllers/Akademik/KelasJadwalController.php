<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\KelasJadwal;
use App\Models\KelasKuliah;
use App\Services\JadwalService;
use Illuminate\Http\Request;

class KelasJadwalController extends Controller
{
    use MembatasiCakupanProdi;

    public function __construct(private JadwalService $jadwalService) {}

    public function store(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);

        $data = $request->validate([
            'hari' => ['required', 'integer', 'min:1', 'max:7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang_id' => ['nullable', 'exists:ruang,id'],
        ]);

        if ($kelas->is_terkunci) {
            return back()->with('gagal', 'Kelas sudah dikunci.');
        }

        if ($kelas->mode_kuliah !== 'online' && empty($data['ruang_id'])) {
            return back()->with('gagal', 'Kelas offline/campuran harus memiliki ruang.');
        }

        $konflik = $this->jadwalService->cekBentrok(
            $kelas, (int) $data['hari'], $data['jam_mulai'], $data['jam_selesai'], $data['ruang_id'] ?? null
        );

        if ($konflik) {
            return back()->with('gagal', implode(' ', $konflik));
        }

        $kelas->jadwal()->create($data);

        return back()->with('sukses', 'Jadwal berhasil ditambahkan.');
    }

    public function destroy(KelasKuliah $kelas, KelasJadwal $jadwal)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);

        if ($kelas->is_terkunci) {
            return back()->with('gagal', 'Kelas sudah dikunci.');
        }

        abort_unless($jadwal->kelas_kuliah_id === $kelas->id, 404);

        $jadwal->delete();

        return back()->with('sukses', 'Jadwal dihapus.');
    }
}
