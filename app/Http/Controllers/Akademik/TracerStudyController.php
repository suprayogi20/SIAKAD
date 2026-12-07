<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Services\TracerStudyService;

class TracerStudyController extends Controller
{
    use MembatasiCakupanProdi;

    public function index(TracerStudyService $tracer)
    {
        $ids = auth()->user()->cakupanProdiIds();

        return view('akademik.tracer-study.index', [
            'ringkasan' => $tracer->ringkasan($ids),
            'lulusan' => $tracer->daftarLulusan($ids),
        ]);
    }
}
