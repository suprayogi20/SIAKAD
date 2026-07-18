@extends('layouts.app')

@section('title', 'Nilai & Transkrip')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Nilai & Transkrip')

@section('content')
    <x-page-header kicker="Akademik · Hasil Studi" title="Nilai &" em="Transkrip" />

    {{-- ringkasan kumulatif --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">IPK Kumulatif</div>
            <div class="mono" style="font-size: 26px; font-weight: 600;">{{ $akmTerakhir ? number_format($akmTerakhir->ipk, 2) : '—' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">SKS Lulus</div>
            <div style="font-size: 26px; font-weight: 600;"><span class="mono">{{ $sksLulus }}</span><span style="font-size: 14px; color: #8594A6;"> / {{ $mahasiswa->kurikulum->sks_lulus }}</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; margin-top: 8px; overflow: hidden;"><span style="display: block; height: 100%; width: {{ $mahasiswa->kurikulum->sks_lulus ? min(100, round($sksLulus / $mahasiswa->kurikulum->sks_lulus * 100)) : 0 }}%; background: #F47920; border-radius: 2px;"></span></div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">IPS Terakhir</div>
            <div class="mono" style="font-size: 26px; font-weight: 600;">{{ $akmTerakhir ? number_format($akmTerakhir->ips, 2) : '—' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Mata Kuliah Lulus</div>
            <div class="mono" style="font-size: 26px; font-weight: 600;">{{ $transkrip->where('detail.nilai_status', 'lulus')->count() }}</div>
        </div>
    </div>

    {{-- KHS per semester --}}
    <div class="card" style="overflow: hidden; margin-bottom: 22px;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kartu Hasil Studi</h3>
                @if ($akm)
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">IPS <b class="mono">{{ number_format($akm->ips, 2) }}</b> · {{ $akm->sks_semester }} SKS semester ini</div>
                @endif
            </div>
            @if ($semuaKrs->isNotEmpty())
                <form method="get">
                    <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                        @foreach ($semuaKrs as $krsItem)
                            <option value="{{ $krsItem->periode_id }}" @selected($krs && $krs->periode_id === $krsItem->periode_id)>{{ $krsItem->periode->kode }} — {{ ucfirst($krsItem->periode->semester) }} {{ $krsItem->periode->tahun_ajaran }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
        @if (! $krs || $krs->detail->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada riwayat studi.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Nilai</th><th>Mutu</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($krs->detail as $d)
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->kelasKuliah->mataKuliah->kode }}</td>
                            <td style="font-weight: 600;">{{ $d->kelasKuliah->mataKuliah->nama }}</td>
                            <td class="mono">{{ $d->kelasKuliah->mataKuliah->sks_total }}</td>
                            <td>
                                @if ($d->nilai_huruf)
                                    <span class="pill {{ $d->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }} mono">{{ $d->nilai_huruf }}</span>
                                @elseif ($d->nilai_status)
                                    <span class="pill {{ $d->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }}">{{ $d->nilai_status === 'lulus' ? 'Lulus' : 'Tidak Lulus' }}</span>
                                @else
                                    <span class="pill pill-muted">Belum keluar</span>
                                @endif
                            </td>
                            <td class="mono">{{ $d->nilai_mutu !== null ? number_format((float) $d->nilai_mutu, 2) : '—' }}</td>
                            <td style="font-size: 12px; color: #5B6B7E;">{{ $d->nilai_terkunci ? 'Final' : ($d->nilai_huruf || $d->nilai_status ? 'Terbit' : '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- transkrip --}}
    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Transkrip Sementara</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Nilai terbaik per mata kuliah · {{ $transkrip->count() }} mata kuliah</div>
        </div>
        @if ($transkrip->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada nilai yang terbit.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Nilai</th><th>Mutu</th><th>Periode</th></tr></thead>
                <tbody>
                    @foreach ($transkrip as $r)
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $r->mk->kode }}</td>
                            <td style="font-weight: 600;">{{ $r->mk->nama }}</td>
                            <td class="mono">{{ $r->mk->sks_total }}</td>
                            <td>
                                @if ($r->detail->nilai_huruf)
                                    <span class="pill {{ $r->detail->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }} mono">{{ $r->detail->nilai_huruf }}</span>
                                @else
                                    <span class="pill {{ $r->detail->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }}">{{ $r->detail->nilai_status === 'lulus' ? 'Lulus' : 'Tidak Lulus' }}</span>
                                @endif
                            </td>
                            <td class="mono">{{ $r->detail->nilai_mutu !== null ? number_format((float) $r->detail->nilai_mutu, 2) : '—' }}</td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $r->periode }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
