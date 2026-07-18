@extends('layouts.app')

@section('title', 'Log Audit')
@section('crumb-mid', 'Sistem')
@section('crumb-now', 'Log Audit')

@php
    $warnaAksi = ['create' => 'pill-ok', 'update' => 'pill-info', 'delete' => 'pill-danger'];
@endphp

@section('content')
    <x-page-header kicker="Sistem · Keamanan" title="Log" em="Audit" />

    <x-tabel title="Jejak Perubahan Data" sub="Append-only — mencatat siapa mengubah apa dan kapan" :paginator="$log">
        <x-slot:filter>
            <input name="cari" value="{{ request('cari') }}" placeholder="Cari pengguna…" class="fld" style="max-width: 160px; padding: 9px 12px; font-size: 13px;">
            <select name="tabel" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Tabel</option>
                @foreach ($daftarTabel as $tabel)
                    <option value="{{ $tabel }}" @selected(request('tabel') === $tabel)>{{ $tabel }}</option>
                @endforeach
            </select>
            <select name="aksi" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Aksi</option>
                @foreach (['create', 'update', 'delete'] as $aksi)
                    <option value="{{ $aksi }}" @selected(request('aksi') === $aksi)>{{ $aksi }}</option>
                @endforeach
            </select>
            <input name="dari" type="date" value="{{ request('dari') }}" onchange="this.form.submit()" class="fld" style="max-width: 140px; padding: 8px 10px; font-size: 12px;">
        </x-slot:filter>
        <x-slot:head>
            <th style="width: 150px;">Waktu</th><th>Pengguna</th><th>Aksi</th><th>Tabel</th><th>Record</th><th>Perubahan</th>
        </x-slot:head>
        @foreach ($log as $baris)
            <tr>
                <td class="mono" style="font-size: 11.5px; color: #5B6B7E;">{{ $baris->created_at->translatedFormat('j M Y H:i:s') }}</td>
                <td>
                    <div style="font-weight: 600; font-size: 13px;">{{ $baris->user?->name ?? 'Sistem' }}</div>
                    @if ($baris->ip_address)<div class="mono" style="font-size: 10.5px; color: #8594A6;">{{ $baris->ip_address }}</div>@endif
                </td>
                <td><span class="pill {{ $warnaAksi[$baris->aksi] ?? 'pill-muted' }}">{{ $baris->aksi }}</span></td>
                <td class="mono" style="font-size: 12px;">{{ $baris->tabel }}</td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">#{{ $baris->record_id }}</td>
                <td style="max-width: 420px;">
                    <details>
                        <summary style="cursor: pointer; font-size: 12px; color: #1A4F8A; font-weight: 600;">Lihat detail</summary>
                        <div style="display: grid; gap: 6px; margin-top: 8px;">
                            @if ($baris->data_lama)
                                <div><div style="font-size: 10.5px; font-weight: 600; color: #C0392B; text-transform: uppercase; letter-spacing: .06em;">Sebelum</div>
                                <pre class="mono" style="margin: 2px 0 0; font-size: 11px; background: #FCF2F0; border: 1px solid #F0CFC9; border-radius: 8px; padding: 8px 10px; white-space: pre-wrap; word-break: break-all; max-height: 180px; overflow-y: auto;">{{ json_encode($baris->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>
                            @endif
                            @if ($baris->data_baru)
                                <div><div style="font-size: 10.5px; font-weight: 600; color: #2B8759; text-transform: uppercase; letter-spacing: .06em;">Sesudah</div>
                                <pre class="mono" style="margin: 2px 0 0; font-size: 11px; background: #F1FAF4; border: 1px solid #CDE9D6; border-radius: 8px; padding: 8px 10px; white-space: pre-wrap; word-break: break-all; max-height: 180px; overflow-y: auto;">{{ json_encode($baris->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>
                            @endif
                        </div>
                    </details>
                </td>
            </tr>
        @endforeach
    </x-tabel>
@endsection
