@extends('layouts.app')

@section('title', 'Tinjau KRS')
@section('crumb-mid', 'Perwalian')
@section('crumb-now', 'Tinjau KRS')

@php
    $hariLabel = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $statusKrs = [
        'draft' => ['Draft', 'pill-muted'],
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'],
        'disetujui' => ['Disetujui', 'pill-ok'],
        'revisi' => ['Perlu Revisi', 'pill-danger'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Perwalian · {{ $krs->periode->kode }}" :title="$krs->mahasiswa->nama" em="">
        <a href="{{ route('perwalian.index') }}" class="btn-secondary">← Kembali</a>
        @if ($krs->status === 'diajukan')
            <button class="btn-secondary" style="color: #C0392B; border-color: #F0CFC9;" data-modal-open="#modal-revisi">Minta Revisi</button>
            <form method="post" action="{{ route('perwalian.setujui', $krs) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn-primary">Setujui KRS ✓</button>
            </form>
        @endif
    </x-page-header>

    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Mahasiswa</div>
            <div style="font-weight: 600;">{{ $krs->mahasiswa->nama }}</div>
            <div class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $krs->mahasiswa->nim }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Program Studi</div>
            <div style="font-weight: 600;">{{ $krs->mahasiswa->programStudi->nama }}</div>
            <div style="font-size: 12px; color: #5B6B7E;">Angkatan {{ $krs->mahasiswa->angkatan }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Total SKS</div>
            <div style="font-size: 22px; font-weight: 600;"><span class="mono">{{ $totalSks }}</span><span style="font-size: 14px; color: #8594A6;"> / {{ $krs->sks_maks }} maks</span></div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Status</div>
            <span class="pill {{ $statusKrs[$krs->status][1] }}" style="font-size: 12px;">{{ $statusKrs[$krs->status][0] }}</span>
            @if ($krs->diajukan_pada)
                <div style="font-size: 11.5px; color: #8594A6; margin-top: 6px;">Diajukan {{ $krs->diajukan_pada->translatedFormat('j M Y H:i') }}</div>
            @endif
        </div>
    </div>

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mata Kuliah Diambil</h3>
        </div>
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Jadwal</th><th>Pengampu</th></tr></thead>
            <tbody>
                @forelse ($krs->detail as $d)
                    <tr>
                        <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->kelasKuliah->mataKuliah->kode }}</td>
                        <td style="font-weight: 600;">{{ $d->kelasKuliah->mataKuliah->nama }}</td>
                        <td><span class="pill pill-info mono">{{ $d->kelasKuliah->nama }}</span></td>
                        <td class="mono">{{ $d->kelasKuliah->mataKuliah->sks_total }}</td>
                        <td class="mono" style="font-size: 12px;">
                            @forelse ($d->kelasKuliah->jadwal as $j)
                                <div>{{ $hariLabel[$j->hari] }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }} <span style="color:#8594A6;">{{ $j->ruang?->kode ?? 'Online' }}</span></div>
                            @empty — @endforelse
                        </td>
                        <td style="font-size: 12.5px;">{{ $d->kelasKuliah->dosen->map(fn ($kd) => $kd->dosen->nama)->implode(', ') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align: center; color: #8594A6; padding: 30px;">KRS kosong.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($krs->catatan_pa)
        <div class="card" style="padding: 18px 20px; margin-top: 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Catatan Perwalian Sebelumnya</div>
            <div style="font-size: 13.5px;">{{ $krs->catatan_pa }}</div>
        </div>
    @endif

    {{-- modal revisi --}}
    <div id="modal-revisi" class="modal-backdrop" style="align-items: center;">
        <div class="modal-card" style="max-width: 480px;">
            <div style="padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 19px; font-weight: 600; margin: 0 0 4px;">Minta Revisi KRS</h3>
                <p style="margin: 0; font-size: 13px; color: #5B6B7E;">KRS dikembalikan ke mahasiswa beserta catatan Anda.</p>
            </div>
            <form method="post" action="{{ route('perwalian.revisi', $krs) }}">
                @csrf @method('PATCH')
                <div style="padding: 20px 24px;">
                    <label class="lbl">Catatan revisi <span class="wajib">*</span></label>
                    <textarea name="catatan_pa" rows="4" required class="fld" placeholder="mis. Kurangi beban SKS, prioritaskan MK mengulang…">{{ old('catatan_pa') }}</textarea>
                    @error('catatan_pa')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                    <button type="button" data-modal-close class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-danger">Kembalikan untuk Revisi</button>
                </div>
            </form>
        </div>
    </div>
@endsection
