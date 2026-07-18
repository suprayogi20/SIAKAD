<?php

namespace App\Http\Controllers\Sistem;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditController extends Controller
{
    public function index()
    {
        return view('sistem.audit.index', [
            'log' => AuditLog::with('user')
                ->when(request('tabel'), fn ($q, $tabel) => $q->where('tabel', $tabel))
                ->when(request('aksi'), fn ($q, $aksi) => $q->where('aksi', $aksi))
                ->when(request('cari'), fn ($q, $cari) => $q->whereHas('user', fn ($w) => $w
                    ->where('name', 'ilike', "%{$cari}%")->orWhere('username', 'like', "%{$cari}%")))
                ->when(request('dari'), fn ($q, $dari) => $q->where('created_at', '>=', $dari))
                ->when(request('sampai'), fn ($q, $sampai) => $q->where('created_at', '<=', $sampai.' 23:59:59'))
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString(),
            'daftarTabel' => AuditLog::distinct()->orderBy('tabel')->pluck('tabel'),
        ]);
    }
}
