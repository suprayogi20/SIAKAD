@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('crumb-mid', 'Beranda')
@section('crumb-now', 'Dashboard Eksekutif')

@php
    $labelStatus = [
        'aktif' => ['Aktif', '#1A4F8A'], 'cuti' => ['Cuti', '#F47920'],
        'nonaktif' => ['Nonaktif', '#8594A6'], 'lulus' => ['Lulus', '#2B8759'],
        'drop_out' => ['Drop Out', '#C0392B'], 'undur_diri' => ['Undur Diri', '#8594A6'],
        'pindah' => ['Pindah', '#8594A6'], 'meninggal' => ['Meninggal', '#8594A6'],
    ];
@endphp

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 20px; flex-wrap: wrap;">
        <div>
            <div class="kicker">— Ringkasan Institusi</div>
            <h1 style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1.15; margin: 5px 0;">Dashboard <span class="serif" style="color: #1A4F8A;">Eksekutif</span></h1>
            <div style="font-size: 13px; color: #5B6B7E;">Cakupan: {{ $cakupan }} · {{ $periode ? 'Semester '.ucfirst($periode->semester).' '.$periode->tahun_ajaran : 'tanpa periode aktif' }}</div>
        </div>
        <span class="pill pill-info">Hanya lihat — data ringkasan</span>
    </div>

    @if ($quickActions->isNotEmpty())
        <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
            @foreach ($quickActions as $qa)
                <a href="{{ route($qa['route']) }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 15px; border-radius: 9px; font-size: 13px; font-weight: 600; background: #fff; border: 1px solid #E4E2DB; color: #0E1F33; text-decoration: none;">
                    <span style="width: 24px; height: 24px; border-radius: 7px; background: {{ $qa['bg'] }}; color: {{ $qa['fg'] }}; display: grid; place-items: center; flex: none;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width: 13px; height: 13px;">{!! $qa['path'] !!}</svg>
                    </span>{{ $qa['label'] }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- KPI utama --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 16px;">
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Mahasiswa Aktif</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ number_format($totalAktif, 0, ',', '.') }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">mhs</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $totalMahasiswa ? min(100, round($totalAktif / $totalMahasiswa * 100)) : 0 }}%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $angkatan->count() }} angkatan{{ $prodiTunggal ? '' : ' · '.$totalProdi.' prodi' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Total Lulusan</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ number_format($totalLulus, 0, ',', '.') }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">orang</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #2B8759;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Seluruh kohor</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Dosen Aktif</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ number_format($totalDosen, 0, ',', '.') }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">orang</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 70%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $rasioDosen ? "Rasio 1:{$rasioDosen}" : '—' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">IPK Rata-rata</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $ipkRata ? number_format($ipkRata, 2) : '—' }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">/ 4.00</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $ipkRata ? round($ipkRata / 4 * 100) : 0 }}%; background: #F47920;"></span></div>
            <div style="font-size: 12px; color: {{ $ipkDelta === null ? '#5B6B7E' : ($ipkDelta >= 0 ? '#2B8759' : '#C0392B') }}; font-weight: 500;">
                @if ($ipkDelta === null) Belum ada pembanding @else {{ $ipkDelta >= 0 ? '▲' : '▼' }} {{ number_format(abs($ipkDelta), 2) }} vs semester lalu @endif
            </div>
        </div>
    </div>

    {{-- KPI sekunder --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">
        <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Rerata Masa Studi</div>
            <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $rerataMasaStudi ?? '—' }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $rerataMasaStudi ? 'tahun' : '' }}</span></div>
        </div>
        <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Lulus Tepat Waktu</div>
            <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $lulusTepatWaktuPct ?? '—' }}</span><span style="font-size: 12px; color: #2B8759; font-weight: 500;">{{ $lulusTepatWaktuPct !== null ? '%' : '' }}</span></div>
        </div>
        <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Akreditasi {{ $prodiTunggal ? 'Program' : 'Prodi Unggul' }}</div>
            <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $akreditasi['value'] }}</span><span style="font-size: 12px; color: #2B8759; font-weight: 500;">{{ $akreditasi['sub'] }}</span></div>
        </div>
        <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Mahasiswa Berisiko</div>
            <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $risks->count() }}</span><span style="font-size: 12px; color: {{ $risks->isNotEmpty() ? '#DD650F' : '#5B6B7E' }}; font-weight: 500;">perlu perhatian</span></div>
        </div>
    </div>

    {{-- Mahasiswa per Angkatan/Prodi + Distribusi Status --}}
    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; margin-bottom: 20px;">
        <div class="card" style="overflow: hidden;">
            @if ($prodiTunggal)
                <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mahasiswa per Angkatan</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Status keaktifan tiap angkatan</div></div>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead><tr style="text-align: right; color: #8594A6; font-size: 11px; text-transform: uppercase; letter-spacing: .05em;">
                        <th style="text-align: left; padding: 10px 20px; font-weight: 600; background: #FCFBF7;">Angkatan</th>
                        <th style="padding: 10px 20px; font-weight: 600; background: #FCFBF7;">Aktif</th>
                        <th style="padding: 10px 20px; font-weight: 600; background: #FCFBF7;">Cuti</th>
                        <th style="padding: 10px 20px; font-weight: 600; background: #FCFBF7;">Lulus</th>
                        <th style="padding: 10px 20px; font-weight: 600; background: #FCFBF7;">Total</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($angkatan as $a)
                            <tr style="border-bottom: 1px solid #EEECE4;">
                                <td style="padding: 11px 20px; font-weight: 500;">{{ $a->angkatan }}</td>
                                <td class="mono" style="padding: 11px 20px; text-align: right;">{{ $a->aktif }}</td>
                                <td class="mono" style="padding: 11px 20px; text-align: right; color: #DD650F;">{{ $a->cuti }}</td>
                                <td class="mono" style="padding: 11px 20px; text-align: right; color: #2B8759;">{{ $a->lulus }}</td>
                                <td class="mono" style="padding: 11px 20px; text-align: right; font-weight: 600;">{{ $a->total }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mahasiswa per Program Studi</h3></div>
                <table class="tbl">
                    <thead><tr><th>Program Studi</th><th>Aktif</th><th>Lulus</th><th>Total</th></tr></thead>
                    <tbody>
                        @forelse ($perProdi as $p)
                            <tr>
                                <td style="font-weight: 600;">{{ $p->nama }} <span class="mono" style="color: #8594A6; font-size: 11px;">{{ $p->jenjang }}</span></td>
                                <td class="mono" style="color: #2B8759; font-weight: 600;">{{ number_format($p->aktif, 0, ',', '.') }}</td>
                                <td class="mono" style="color: #1A4F8A;">{{ number_format($p->lulus, 0, ',', '.') }}</td>
                                <td class="mono">{{ number_format($p->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card" style="padding: 20px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 4px;">Distribusi Status</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 16px;">Seluruh mahasiswa terdaftar</div>
            @forelse ($perStatus as $status => $jumlah)
                @php [$label, $warna] = $labelStatus[$status] ?? [ucfirst($status), '#8594A6']; @endphp
                <div style="margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; font-size: 12.5px; margin-bottom: 6px;"><span style="font-weight: 500;">{{ $label }}</span><span class="mono" style="color: #5B6B7E;">{{ $jumlah }} · {{ $totalMahasiswa ? round($jumlah / $totalMahasiswa * 100) : 0 }}%</span></div>
                    <div style="height: 7px; border-radius: 4px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 4px; width: {{ $totalMahasiswa ? round($jumlah / $totalMahasiswa * 100) : 0 }}%; background: {{ $warna }};"></span></div>
                </div>
            @empty
                <div style="color: #8594A6; font-size: 13px;">Belum ada data.</div>
            @endforelse
        </div>
    </div>

    {{-- Sebaran IPK + Beban Dosen --}}
    <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 20px; margin-bottom: 20px;">
        <div class="card" style="padding: 20px;">
            <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Sebaran IPK</h3>
                <span style="font-size: 12px; color: #2B8759; font-weight: 600;">Rata-rata {{ $ipkRata ? number_format($ipkRata, 2) : '—' }}</span>
            </div>
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 16px;">Mahasiswa aktif per rentang IPK</div>
            <div style="display: flex; align-items: flex-end; gap: 10px; height: 90px;">
                @foreach ($ipkDist as $b)
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 7px; height: 100%; justify-content: flex-end;">
                        <div class="mono" style="font-size: 10.5px; color: #5B6B7E;">{{ $b->count }}</div>
                        <div style="width: 100%; border-radius: 5px 5px 0 0; background: {{ $b->warna }}; height: {{ $b->tinggi }}px;"></div>
                        <div class="mono" style="font-size: 10px; color: #8594A6;">{{ $b->label }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Beban Mengajar Dosen</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">SKS &amp; status semester ini</div></div>
                @if (auth()->user()->can('kelas.kelola'))
                    <a href="{{ route('akademik.beban-dosen') }}" style="font-size: 12px; font-weight: 500;">Detail →</a>
                @endif
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                <tbody>
                    @forelse ($bebanDosen as $d)
                        <tr style="border-bottom: 1px solid #EEECE4;">
                            <td style="padding: 11px 20px; font-weight: 500;">{{ $d->nama }}</td>
                            <td class="mono" style="padding: 11px 12px; text-align: right; white-space: nowrap;">{{ $d->sks }} SKS</td>
                            <td style="padding: 11px 20px; text-align: right;"><span class="pill" style="background: {{ $d->warna }}22; color: {{ $d->warna }};">{{ $d->tag }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada dosen aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Progres TA + Mahasiswa Berisiko --}}
    <div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 20px;">
        <div class="card" style="padding: 20px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Progres Tugas Akhir</h3>
                @if (auth()->user()->can('ta.kelola'))
                    <a href="{{ route('akademik.ta.index') }}" style="font-size: 12px; font-weight: 500;">Detail →</a>
                @endif
            </div>
            <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px;">
                @foreach ($taFunnel as $f)
                    <div style="text-align: center;">
                        <div style="height: 56px; border-radius: 10px; display: grid; place-items: center; font-size: 20px; font-weight: 700; color: #fff; background: {{ $f->warna }};">{{ $f->count }}</div>
                        <div style="font-size: 11px; color: #5B6B7E; margin-top: 8px; line-height: 1.3;">{{ $f->label }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mahasiswa Berisiko</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Perlu perhatian akademik</div></div>
            <div style="padding: 4px 20px 12px;">
                @forelse ($risks as $r)
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px 0; border-top: 1px solid #EEECE4;">
                        <span style="flex: none; width: 9px; height: 9px; border-radius: 50%; background: {{ $r->warna }};"></span>
                        <div style="flex: 1; min-width: 0;"><div style="font-size: 13px; font-weight: 600;">{{ $r->nama }}</div><div style="font-size: 11.5px; color: #5B6B7E;">{{ $r->reason }}</div></div>
                        <span class="pill" style="background: {{ $r->warna }}22; color: {{ $r->warna }};">{{ $r->tag }}</span>
                    </div>
                @empty
                    <div style="padding: 20px 0; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada mahasiswa berisiko terdeteksi.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Tren Mahasiswa Baru --}}
    <div class="card" style="padding: 20px; margin-bottom: {{ $keuangan ? '20px' : '0' }};">
        <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Tren Mahasiswa Baru</h3>
            @if ($intakeDelta !== null)
                <span style="font-size: 12px; color: {{ $intakeDelta >= 0 ? '#2B8759' : '#C0392B' }}; font-weight: 600;">{{ $intakeDelta >= 0 ? '▲' : '▼' }} {{ abs($intakeDelta) }}% vs tahun lalu</span>
            @endif
        </div>
        <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 18px;">Jumlah mahasiswa baru per tahun angkatan</div>
        @if ($intakeTrend->isEmpty())
            <div style="padding: 24px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada data angkatan.</div>
        @else
            <div style="display: flex; align-items: flex-end; gap: 14px; height: 100px;">
                @foreach ($intakeTrend as $t)
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 7px; height: 100%; justify-content: flex-end;">
                        <div class="mono" style="font-size: 11px; color: #5B6B7E;">{{ $t->count }}</div>
                        <div style="width: 100%; border-radius: 5px 5px 0 0; background: {{ $t->warna }}; height: {{ $t->tinggi }}px;"></div>
                        <div class="mono" style="font-size: 11px; color: #8594A6;">{{ $t->label }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- keuangan (bila berwenang) --}}
    @if ($keuangan)
        <div class="card" style="padding: 20px 22px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 16px;">Penerimaan Keuangan · {{ $periode->kode }}</h3>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Nilai Tagihan</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">Rp {{ number_format($keuangan['nilai'], 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Terbayar</div>
                    <div class="num" style="font-size: 19px; font-weight: 700; color: #2B8759;">Rp {{ number_format($keuangan['terbayar'], 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Persentase Lunas</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">{{ $keuangan['total_tagihan'] ? round($keuangan['lunas'] / $keuangan['total_tagihan'] * 100) : 0 }}%</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Tagihan Lunas</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">{{ number_format($keuangan['lunas'], 0, ',', '.') }} / {{ number_format($keuangan['total_tagihan'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endif
@endsection
