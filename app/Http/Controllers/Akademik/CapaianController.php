<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Services\ObeService;

class CapaianController extends Controller
{
    use MembatasiCakupanProdi;

    public function index(ObeService $obe)
    {
        $kurikulum = $this->batasiProdi(Kurikulum::query())
            ->with('programStudi')->where('is_aktif', true)
            ->orderBy('program_studi_id')->orderByDesc('tahun_mulai')
            ->get();

        $kurikulumId = (int) (request('kurikulum_id') ?: $kurikulum->first()?->id);
        $kurikulumTerpilih = $kurikulum->firstWhere('id', $kurikulumId);
        $kurikulumId = $kurikulumTerpilih?->id;

        $periodeId = request('periode_id');
        $periode = $periodeId ? Periode::find($periodeId) : null;

        $capaian = $kurikulumTerpilih ? $obe->dashboardKurikulum($kurikulumTerpilih, $periode) : collect();

        return view('akademik.capaian.index', [
            'kurikulum' => $kurikulum,
            'kurikulumId' => $kurikulumId,
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
            'capaian' => $capaian,
            'target' => (float) Pengaturan::nilai('target_ketercapaian_cpl', 70),
        ]);
    }
}
