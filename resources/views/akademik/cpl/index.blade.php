@extends('layouts.app')

@section('title', 'Capaian Pembelajaran Lulusan')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'CPL')

@php
    $labelDomain = [
        'sikap' => 'Sikap (S)', 'pengetahuan' => 'Pengetahuan (P)',
        'keterampilan_umum' => 'Keterampilan Umum (KU)', 'keterampilan_khusus' => 'Keterampilan Khusus (KK)',
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · OBE" title="Capaian" em="Pembelajaran Lulusan">
        @if ($kurikulumId)
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah CPL">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah CPL
            </button>
        @endif
    </x-page-header>

    @if ($kurikulum->isEmpty())
        <div class="card" style="padding: 60px 24px; text-align: center;">
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada kurikulum aktif</div>
            <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Tambahkan kurikulum terlebih dahulu sebelum mendefinisikan CPL.</p>
            <a href="{{ route('akademik.kurikulum.index') }}" class="btn-primary">Kelola Kurikulum</a>
        </div>
    @else
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Daftar CPL</h3>
                <form method="get" style="display: flex; gap: 8px; align-items: center;">
                    <select name="kurikulum_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                        @foreach ($kurikulum as $k)
                            <option value="{{ $k->id }}" @selected($kurikulumId === $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($cplPerDomain->isEmpty())
                <div style="padding: 60px 24px; text-align: center;">
                    <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada CPL</div>
                    <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Tambahkan CPL untuk kurikulum ini sebagai dasar pemetaan CPMK per mata kuliah.</p>
                    <button class="btn-primary" data-form="#modal-form" data-judul="Tambah CPL">Tambah CPL</button>
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table class="tbl">
                        <thead><tr><th>Kode</th><th>Deskripsi</th><th>CPMK Terpetakan</th><th class="th-kanan">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($cplPerDomain as $domain => $daftar)
                                <tr>
                                    <td colspan="4" style="padding: 9px 20px; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #5B6B7E; background: #FCFBF7;">
                                        {{ $labelDomain[$domain] ?? ucfirst($domain) }}
                                    </td>
                                </tr>
                                @foreach ($daftar as $cpl)
                                    <tr>
                                        <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $cpl->kode }}</td>
                                        <td style="max-width: 480px;">{{ $cpl->deskripsi }}</td>
                                        <td class="mono">{{ $cpl->cpmk_count }}</td>
                                        <td class="td-kanan">
                                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                                <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah CPL"
                                                        data-action="{{ route('akademik.cpl.update', $cpl) }}" data-method="PUT"
                                                        data-f-kurikulum-id="{{ $cpl->kurikulum_id }}" data-f-kode="{{ $cpl->kode }}"
                                                        data-f-domain="{{ $cpl->domain }}" data-f-deskripsi="{{ $cpl->deskripsi }}">Ubah</button>
                                                <button class="btn-hapus" data-hapus="{{ route('akademik.cpl.destroy', $cpl) }}" data-nama="{{ $cpl->kode }}">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <x-modal-form title="Tambah CPL" subtitle="Capaian Pembelajaran Lulusan sesuai domain SN-Dikti." :action="route('akademik.cpl.store')">
            <x-select label="Kurikulum" name="kurikulum_id" :required="true" :span="true">
                @foreach ($kurikulum as $k)
                    <option value="{{ $k->id }}" @selected(old('kurikulum_id', $kurikulumId) == $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
                @endforeach
            </x-select>
            <x-field label="Kode" name="kode" :required="true" placeholder="mis. S1, P2, KU3, KK4" />
            <x-select label="Domain" name="domain" :required="true">
                @foreach ($labelDomain as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('domain') === $nilai)>{{ $label }}</option>
                @endforeach
            </x-select>
            <x-textarea label="Deskripsi" name="deskripsi" :required="true" :span="true" rows="3" />
        </x-modal-form>
    @endif
@endsection
