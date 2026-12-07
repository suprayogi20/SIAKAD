<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\CplRequest;
use App\Models\Cpl;
use App\Models\Kurikulum;

class CplController extends Controller
{
    use MembatasiCakupanProdi;

    private const URUTAN_DOMAIN = ['sikap', 'pengetahuan', 'keterampilan_umum', 'keterampilan_khusus'];

    public function index()
    {
        $kurikulum = $this->batasiProdi(Kurikulum::query())
            ->with('programStudi')->where('is_aktif', true)
            ->orderBy('program_studi_id')->orderByDesc('tahun_mulai')
            ->get();

        $kurikulumId = (int) (request('kurikulum_id') ?: $kurikulum->first()?->id);
        if (! $kurikulum->contains('id', $kurikulumId)) {
            $kurikulumId = $kurikulum->first()?->id;
        }

        $cplPerDomain = $kurikulumId
            ? Cpl::where('kurikulum_id', $kurikulumId)->withCount('cpmk')->get()
                ->sortBy(fn ($c) => array_search($c->domain, self::URUTAN_DOMAIN))
                ->groupBy('domain')
            : collect();

        return view('akademik.cpl.index', [
            'cplPerDomain' => $cplPerDomain,
            'kurikulum' => $kurikulum,
            'kurikulumId' => $kurikulumId,
        ]);
    }

    private function pastikanBolehKurikulum(int $kurikulumId): void
    {
        $this->pastikanBolehProdi((int) Kurikulum::findOrFail($kurikulumId)->program_studi_id);
    }

    public function store(CplRequest $request)
    {
        $this->pastikanBolehKurikulum((int) $request->input('kurikulum_id'));
        Cpl::create($request->validated());

        return back()->with('sukses', 'CPL berhasil ditambahkan.');
    }

    public function update(CplRequest $request, Cpl $cpl)
    {
        $this->pastikanBolehKurikulum($cpl->kurikulum_id);
        $cpl->update($request->validated());

        return back()->with('sukses', 'CPL berhasil diperbarui.');
    }

    public function destroy(Cpl $cpl)
    {
        $this->pastikanBolehKurikulum($cpl->kurikulum_id);

        if ($cpl->cpmk()->exists()) {
            return back()->with('gagal', 'CPL tidak bisa dihapus karena masih dipetakan ke CPMK.');
        }

        $cpl->delete();

        return back()->with('sukses', 'CPL berhasil dihapus.');
    }
}
