@extends('layouts.app')

@section('title', 'KRS')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'KRS')

@php
    $hariLabel = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $statusKrs = [
        'draft' => ['Draft', 'pill-muted'],
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'],
        'disetujui' => ['Disetujui', 'pill-ok'],
        'revisi' => ['Perlu Revisi', 'pill-danger'],
    ];
    $bolehUbah = $krs && in_array($krs->status, ['draft', 'revisi']) && $masaKrs;
@endphp

@section('content')
    <x-page-header kicker="Akademik · Rencana Studi" title="Kartu Rencana" em="Studi">
        @if ($bolehUbah && $detail->isNotEmpty())
            <form method="post" action="{{ route('krs.ajukan') }}">
                @csrf
                <button type="submit" class="btn-primary">Ajukan KRS →</button>
            </form>
        @endif
    </x-page-header>

    @if (! $periode)
        <div class="card" style="padding: 40px; text-align: center; color: #8594A6;">Belum ada periode akademik aktif. Hubungi BAAK.</div>
    @else
        {{-- ringkasan --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Periode</div>
                <div class="mono" style="font-size: 22px; font-weight: 600;">{{ $periode->kode }}</div>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 4px;">{{ ucfirst($periode->semester) }} {{ $periode->tahun_ajaran }}</div>
            </div>
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">SKS Diambil</div>
                <div style="font-size: 22px; font-weight: 600;"><span class="mono">{{ $totalSks }}</span><span style="font-size: 14px; color: #8594A6;"> / {{ $krs->sks_maks }}</span></div>
                <div style="height: 4px; border-radius: 2px; background: #EEECE4; margin-top: 10px; overflow: hidden;"><span style="display: block; height: 100%; width: {{ $krs->sks_maks ? min(100, round($totalSks / $krs->sks_maks * 100)) : 0 }}%; background: #F47920; border-radius: 2px;"></span></div>
            </div>
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Status KRS</div>
                <span class="pill {{ $statusKrs[$krs->status][1] }}" style="font-size: 12px;">{{ $statusKrs[$krs->status][0] }}</span>
                @if ($krs->catatan_pa)
                    <div style="font-size: 12px; color: #C0392B; margin-top: 8px; line-height: 1.4;">Catatan PA: {{ $krs->catatan_pa }}</div>
                @endif
            </div>
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Masa KRS</div>
                <span class="pill {{ $masaKrs ? 'pill-ok' : 'pill-danger' }}" style="font-size: 12px;">{{ $masaKrs ? 'Sedang Dibuka' : 'Ditutup' }}</span>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 8px;">Dosen PA: {{ auth()->user()->mahasiswa?->dosenPa?->nama ?? 'Belum ditentukan' }}</div>
            </div>
        </div>

        {{-- kelas diambil --}}
        <div class="card" style="overflow: hidden; margin-bottom: 22px;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mata Kuliah Diambil</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $detail->count() }} mata kuliah · {{ $totalSks }} SKS</div>
            </div>
            @if ($detail->isEmpty())
                <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada mata kuliah — pilih dari katalog di bawah.</div>
            @else
                <table class="tbl">
                    <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Jadwal</th><th>Pengampu</th>@if($bolehUbah)<th class="th-kanan">Aksi</th>@endif</tr></thead>
                    <tbody>
                        @foreach ($detail as $d)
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
                                @if ($bolehUbah)
                                    <td class="td-kanan">
                                        <form method="post" action="{{ route('krs.batal', $d) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-hapus">Batal</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{-- katalog penawaran --}}
        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Katalog Kelas Ditawarkan</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Kurikulum {{ auth()->user()->mahasiswa?->kurikulum?->nama }}</div>
            </div>
            @if ($penawaran->isEmpty())
                <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada kelas yang ditawarkan pada periode ini.</div>
            @else
                <table class="tbl">
                    <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Smt</th><th>Jadwal</th><th>Kuota</th>@if($bolehUbah)<th class="th-kanan">Aksi</th>@endif</tr></thead>
                    <tbody>
                        @foreach ($penawaran as $kelas)
                            @php
                                $sudahDiambil = $detail->contains(fn ($d) => $d->kelas_kuliah_id === $kelas->id);
                                $mkDiambil = $detail->contains(fn ($d) => $d->kelasKuliah->mata_kuliah_id === $kelas->mata_kuliah_id);
                                $penuh = $kelas->jumlah_peserta >= $kelas->kuota;
                            @endphp
                            <tr @if($sudahDiambil) style="background: #F1FAF4;" @endif>
                                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $kelas->mataKuliah->kode }}</td>
                                <td>
                                    <div style="font-weight: 600;">{{ $kelas->mataKuliah->nama }}</div>
                                    @if ($kelas->mataKuliah->prasyarat->isNotEmpty())
                                        <div style="font-size: 11px; color: #8594A6;">Prasyarat: {{ $kelas->mataKuliah->prasyarat->map(fn ($p) => $p->kode.($p->pivot->nilai_minimal ? ' ≥'.$p->pivot->nilai_minimal : ''))->implode(', ') }}</div>
                                    @endif
                                </td>
                                <td><span class="pill pill-info mono">{{ $kelas->nama }}</span></td>
                                <td class="mono">{{ $kelas->mataKuliah->sks_total }}</td>
                                <td class="mono">{{ $kelas->mataKuliah->semester_paket ?? '—' }}</td>
                                <td class="mono" style="font-size: 12px;">
                                    @forelse ($kelas->jadwal as $j)
                                        <div>{{ $hariLabel[$j->hari] }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}</div>
                                    @empty — @endforelse
                                </td>
                                <td>
                                    <span class="pill {{ $penuh ? 'pill-danger' : 'pill-ok' }} mono">{{ $kelas->jumlah_peserta }}/{{ $kelas->kuota }}</span>
                                </td>
                                @if ($bolehUbah)
                                    <td class="td-kanan">
                                        @if ($sudahDiambil)
                                            <span class="pill pill-ok">✓ Diambil</span>
                                        @elseif ($mkDiambil)
                                            <span class="pill pill-muted" title="MK sama sudah diambil di kelas lain">Kelas lain</span>
                                        @elseif ($penuh)
                                            <span class="pill pill-danger">Penuh</span>
                                        @else
                                            <form method="post" action="{{ route('krs.ambil') }}">
                                                @csrf
                                                <input type="hidden" name="kelas_kuliah_id" value="{{ $kelas->id }}">
                                                <button type="submit" class="btn-ubah">+ Ambil</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
