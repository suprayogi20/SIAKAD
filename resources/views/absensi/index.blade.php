@extends('layouts.app')

@section('title', 'Absensi & Kartu Ujian')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Absensi & Kartu Ujian')

@section('content')
    <x-page-header kicker="Akademik · {{ $periode?->kode ?? 'Tanpa periode' }}" title="Absensi &" em="Kartu Ujian">
        @if ($layakCetak)
            <button class="btn-primary no-print" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                Cetak Kartu Ujian
            </button>
        @endif
    </x-page-header>

    @if (! $periode || $rekap->isEmpty())
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">Belum ada data kehadiran — pastikan KRS semester ini sudah terisi.</div>
    @else
        {{-- rekap kehadiran --}}
        <div class="card no-print" style="overflow: hidden; margin-bottom: 22px;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Rekap Kehadiran</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Syarat ikut ujian: minimal {{ $ambang }}% kehadiran</div>
            </div>
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Hadir</th><th>Persentase</th><th>Status Ujian</th></tr></thead>
                <tbody>
                    @foreach ($rekap as $r)
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $r->mk->kode }}</td>
                            <td style="font-weight: 600;">{{ $r->mk->nama }}</td>
                            <td class="mono">{{ $r->total > 0 ? "{$r->hadir}/{$r->total}" : 'belum ada catatan' }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="flex: 1; max-width: 120px; height: 5px; border-radius: 3px; background: #EEECE4; overflow: hidden;">
                                        <span style="display: block; height: 100%; width: {{ $r->persen }}%; background: {{ $r->memenuhi ? '#2B8759' : '#C0392B' }}; border-radius: 3px;"></span>
                                    </div>
                                    <span class="mono" style="font-size: 12.5px; font-weight: 600;">{{ $r->persen }}%</span>
                                </div>
                            </td>
                            <td><span class="pill {{ $r->memenuhi ? 'pill-ok' : 'pill-danger' }}">{{ $r->memenuhi ? 'Memenuhi' : 'Di bawah ambang' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- kartu ujian --}}
        <div class="card" style="overflow: hidden;" id="kartu-ujian">
            <div class="no-print" style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 12px; flex-wrap: wrap;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kartu Ujian</h3>
                <form method="get" style="display: flex; gap: 3px; background: #F2EFE7; padding: 3px; border-radius: 8px;">
                    <a href="{{ route('absensi.index', ['jenis' => 'uts']) }}" style="padding: 7px 13px; font-size: 12px; font-weight: 600; border-radius: 6px; {{ $jenis === 'uts' ? 'background:#fff;color:#1A4F8A;box-shadow:0 1px 2px rgba(0,0,0,.08);' : 'color:#5B6B7E;' }}">UTS</a>
                    <a href="{{ route('absensi.index', ['jenis' => 'uas']) }}" style="padding: 7px 13px; font-size: 12px; font-weight: 600; border-radius: 6px; {{ $jenis === 'uas' ? 'background:#fff;color:#1A4F8A;box-shadow:0 1px 2px rgba(0,0,0,.08);' : 'color:#5B6B7E;' }}">UAS</a>
                </form>
            </div>

            <div style="padding: 24px;">
                @if ($menunggak)
                    <div class="flash flash-gagal no-print"><span class="ikon">!</span><span style="flex: 1;">Kartu ujian tidak dapat dicetak — tagihan semester ini belum lunas.</span></div>
                @elseif (! $layakCetak)
                    <div class="flash flash-gagal no-print"><span class="ikon">!</span><span style="flex: 1;">Ada mata kuliah dengan kehadiran di bawah {{ $ambang }}% — hubungi dosen/BAAK.</span></div>
                @endif

                {{-- kop kartu --}}
                <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 16px; border-bottom: 2px solid #1A4F8A; margin-bottom: 16px;">
                    <span style="width: 46px; height: 46px; border-radius: 10px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 18px;">T</span>
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 16px;">KARTU UJIAN {{ strtoupper($jenis) }}</div>
                        <div style="font-size: 12.5px; color: #5B6B7E;">Universitas Islam Tazkia · {{ ucfirst($periode->semester) }} {{ $periode->tahun_ajaran }}</div>
                    </div>
                    <div style="text-align: right; font-size: 12.5px;">
                        <div style="font-weight: 700;">{{ $mahasiswa->nama }}</div>
                        <div class="mono" style="color: #5B6B7E;">{{ $mahasiswa->nim }} · {{ $mahasiswa->programStudi->nama }}</div>
                    </div>
                </div>

                <table class="tbl" style="border: 1px solid #EEECE4;">
                    <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Jadwal {{ strtoupper($jenis) }}</th><th>Ruang</th><th>Kehadiran</th><th>Paraf Pengawas</th></tr></thead>
                    <tbody>
                        @foreach ($rekap as $r)
                            <tr>
                                <td class="mono" style="font-size: 12px;">{{ $r->mk->kode }}</td>
                                <td style="font-weight: 600;">{{ $r->mk->nama }}</td>
                                <td class="mono" style="font-size: 12px;">
                                    @if ($r->ujian)
                                        {{ $r->ujian->tanggal->translatedFormat('D, d M Y') }} {{ substr($r->ujian->jam_mulai, 0, 5) }}–{{ substr($r->ujian->jam_selesai, 0, 5) }}
                                    @else
                                        <span style="color: #8594A6;">belum dijadwalkan</span>
                                    @endif
                                </td>
                                <td class="mono" style="font-size: 12px;">{{ $r->ujian?->ruang?->kode ?? '—' }}</td>
                                <td><span class="pill {{ $r->memenuhi ? 'pill-ok' : 'pill-danger' }}">{{ $r->persen }}%</span></td>
                                <td style="width: 100px;"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="display: flex; justify-content: space-between; margin-top: 20px; font-size: 12.5px; color: #5B6B7E;">
                    <div>Kartu wajib dibawa saat ujian beserta identitas mahasiswa.</div>
                    <div style="text-align: center;">
                        Bogor, {{ now()->translatedFormat('j F Y') }}<br><br><br>
                        <span style="border-top: 1px solid #5B6B7E; padding-top: 2px;">Biro Administrasi Akademik</span>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('styles')
<style>
    @media print {
        aside, #topbar, .no-print, .flash { display: none !important; }
        body { background: #fff; }
        .card { border: none !important; }
        [style*="grid-template-columns: 248px 1fr"] { display: block !important; }
    }
</style>
@endpush
