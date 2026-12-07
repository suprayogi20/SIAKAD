<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PengumumanRequest;
use App\Models\Pengumuman;
use App\Models\ProgramStudi;
use App\Notifications\PengumumanBaru;
use Illuminate\Support\Facades\Notification;

class PengumumanController extends Controller
{
    public function index()
    {
        return view('master.pengumuman.index', [
            'pengumumanList' => Pengumuman::with(['programStudi', 'dibuatOleh'])
                ->latest()
                ->paginate(20),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(PengumumanRequest $request)
    {
        $pengumuman = Pengumuman::create($request->validated() + ['dibuat_oleh' => $request->user()->id]);

        if ($pengumuman->is_aktif) {
            $pengumuman->audiens()->chunkById(200, function ($users) use ($pengumuman) {
                Notification::send($users, new PengumumanBaru($pengumuman));
            });
        }

        return back()->with('sukses', 'Pengumuman berhasil dipublikasikan.');
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman)
    {
        $pengumuman->update($request->validated());

        return back()->with('sukses', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $pengumuman->delete();

        return back()->with('sukses', 'Pengumuman berhasil dihapus.');
    }
}
