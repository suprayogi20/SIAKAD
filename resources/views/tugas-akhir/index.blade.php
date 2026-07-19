@extends('layouts.app')

@section('title', 'Tugas Akhir')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Tugas Akhir')

@php
    $labelStatus = [
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'],
        'bimbingan' => ['Bimbingan', 'pill-info'],
        'sidang' => ['Terjadwal Sidang', 'pill-warn'],
        'revisi' => ['Revisi', 'pill-danger'],
        'selesai' => ['Selesai', 'pill-ok'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Tugas Akhir" title="Tugas" em="Akhir">
        @if (! $ta)
            <button class="btn-primary" data-modal-open="#modal-ajukan">Ajukan Judul</button>
        @elseif (in_array($ta->status, ['bimbingan', 'revisi']))
            <button class="btn-primary" data-modal-open="#modal-bimbingan">Catat Bimbingan</button>
        @endif
    </x-page-header>

    @if (! $ta)
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">
            Anda belum mengajukan tugas akhir. Klik "Ajukan Judul" untuk memulai.
        </div>
    @else
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
            <div class="card" style="padding: 18px 20px; grid-column: span 2;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Judul ({{ ucfirst($ta->jenis) }})</div>
                <div style="font-weight: 600; line-height: 1.45;">{{ $ta->judul }}</div>
                <div style="margin-top: 8px;"><span class="pill {{ $labelStatus[$ta->status][1] }}">{{ $labelStatus[$ta->status][0] }}</span></div>
                @if ($ta->catatan)<div style="font-size: 12.5px; color: #C0392B; margin-top: 8px;">Catatan: {{ $ta->catatan }}</div>@endif
            </div>
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Pembimbing</div>
                <div style="font-size: 13.5px; font-weight: 600;">{{ $ta->pembimbing1?->nama ?? 'Belum ditetapkan' }}</div>
                @if ($ta->pembimbing2)<div style="font-size: 13px;">{{ $ta->pembimbing2->nama }}</div>@endif
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 10px;">Bimbingan tervalidasi: <b class="mono">{{ $ta->bimbingan->where('is_disetujui', true)->count() }}/{{ $minBimbingan }}</b></div>
            </div>
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Sidang</div>
                @if ($ta->jadwal_sidang)
                    <div class="mono" style="font-weight: 600; font-size: 13.5px;">{{ $ta->jadwal_sidang->translatedFormat('D, j M Y H:i') }}</div>
                    <div style="font-size: 12.5px; color: #5B6B7E;">{{ $ta->ruangSidang?->kode ?? '—' }} · Penguji: {{ collect([$ta->penguji1?->nama, $ta->penguji2?->nama])->filter()->implode(', ') ?: '—' }}</div>
                @else
                    <div style="font-size: 13px; color: #8594A6;">Belum dijadwalkan</div>
                @endif
                @if ($ta->nilai_huruf)
                    <div style="margin-top: 8px;"><span class="pill pill-ok mono">Nilai {{ $ta->nilai_huruf }} · {{ rtrim(rtrim(number_format((float) $ta->nilai_sidang, 2), '0'), '.') }}</span></div>
                @endif
            </div>
        </div>

        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Log Bimbingan</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Minimal {{ $minBimbingan }}× bimbingan tervalidasi untuk mendaftar sidang</div>
            </div>
            @if ($ta->bimbingan->isEmpty())
                <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada catatan bimbingan.</div>
            @else
                <table class="tbl">
                    <thead><tr><th>#</th><th>Tanggal</th><th>Topik</th><th>Status</th><th>Divalidasi Oleh</th></tr></thead>
                    <tbody>
                        @foreach ($ta->bimbingan as $i => $log)
                            <tr>
                                <td class="mono">{{ $i + 1 }}</td>
                                <td class="mono" style="font-size: 12px;">{{ $log->tanggal->format('d/m/Y') }}</td>
                                <td style="max-width: 420px;">{{ $log->topik }}</td>
                                <td><span class="pill {{ $log->is_disetujui ? 'pill-ok' : 'pill-warn' }}">{{ $log->is_disetujui ? 'Tervalidasi' : 'Menunggu' }}</span></td>
                                <td style="font-size: 12.5px;">{{ $log->dosen?->nama ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    <x-modal-form id="modal-ajukan" title="Ajukan Judul Tugas Akhir" subtitle="Judul akan ditinjau prodi sebelum pembimbing ditetapkan." :action="route('tugas-akhir.store')" lebar="560px">
        <x-select label="Jenis" name="jenis" :required="true" :span="true">
            <option value="skripsi">Skripsi (S1)</option>
            <option value="tesis">Tesis (S2)</option>
            <option value="disertasi">Disertasi (S3)</option>
        </x-select>
        <x-textarea label="Judul" name="judul" :required="true" rows="2" />
        <x-textarea label="Judul (Inggris)" name="judul_en" rows="2" placeholder="Opsional" />
    </x-modal-form>

    @if ($ta && in_array($ta->status, ['bimbingan', 'revisi']))
        <x-modal-form id="modal-bimbingan" title="Catat Sesi Bimbingan" subtitle="Catatan menunggu validasi pembimbing." :action="route('tugas-akhir.bimbingan')" lebar="500px">
            <x-field label="Tanggal Bimbingan" name="tanggal" type="date" :required="true" :value="now()->toDateString()" :span="true" />
            <x-textarea label="Topik / Bahasan" name="topik" :required="true" placeholder="mis. Revisi bab 2 — kerangka teori…" />
        </x-modal-form>
    @endif
@endsection
