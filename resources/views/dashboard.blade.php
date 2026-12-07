@extends('layouts.app')

@section('title', 'Dashboard')
@section('crumb-mid', 'Beranda')
@section('crumb-now', 'Dashboard')

@php
    $user = auth()->user();
    $namaDepan = str($user->name)->before(' ');
    $isAdmin = $user->can('mahasiswa.kelola');
    $isMhs = isset($mhs);
    $isDsn = isset($dsn);
    $periode = $isAdmin ? $admin['periode'] : ($isMhs ? $mhs['periode'] : ($isDsn ? $dsn['periode'] : \App\Models\Periode::aktifSaatIni()));
    $labelPeriode = $periode ? 'Semester '.ucfirst($periode->semester).' '.$periode->tahun_ajaran : 'Periode belum diatur';

    if (! $isAdmin && ! $isMhs && ! $isDsn) {
        if ($user->can('nilai.input')) {
            $jumlahKelas = $user->dosen && $periode
                ? \App\Models\KelasDosen::where('dosen_id', $user->dosen->id)->whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))->count()
                : 0;
            $kpis = [
                ['Kelas Diampu', (string) $jumlahKelas, 'kelas', '#1A4F8A', 'Semester ini'],
                ['Mahasiswa Wali', $user->dosen ? (string) $user->dosen->mahasiswaWali()->count() : '0', 'mhs', '#1A4F8A', 'Perwalian aktif'],
                ['Nilai Belum Input', '—', '', '#F47920', 'Menyusul modul nilai'],
                ['Bimbingan Aktif', '—', '', '#1A4F8A', 'Menyusul modul TA'],
            ];
        } else {
            $akmTerakhir = $user->mahasiswa?->semester()->orderByDesc('periode_id')->first();
            $kpis = [
                ['IPK Kumulatif', $akmTerakhir ? number_format($akmTerakhir->ipk, 2) : '—', '/ 4.00', '#1A4F8A', $akmTerakhir ? 'Sampai '.$akmTerakhir->periode->kode : 'Belum ada riwayat'],
                ['SKS Ditempuh', $akmTerakhir ? (string) $akmTerakhir->sks_total : '—', $user->mahasiswa ? '/ '.$user->mahasiswa->kurikulum->sks_lulus : '', '#F47920', 'Menuju kelulusan'],
                ['IPS Terakhir', $akmTerakhir ? number_format($akmTerakhir->ips, 2) : '—', '', '#1A4F8A', 'Semester lalu'],
                ['Status', ucfirst($user->mahasiswa?->status ?? 'aktif'), '', '#2B8759', $labelPeriode],
            ];
        }
    }
@endphp

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 24px; flex-wrap: wrap;">
        <div>
            <div class="kicker">— Assalamualaikum, selamat datang</div>
            <h1 style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1.15; margin: 5px 0;">{{ $namaDepan }}, ini <span class="serif" style="color: #1A4F8A;">ringkasan</span> hari ini.</h1>
            <div style="font-size: 13px; color: #5B6B7E;">{{ now()->translatedFormat('l, j F Y') }} · {{ $labelPeriode }}</div>
        </div>
        <div style="display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E;"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            {{ $labelPeriode }}
            <span class="pill {{ $periode ? 'pill-ok' : 'pill-muted' }}">{{ $periode ? 'Aktif' : 'Belum diatur' }}</span>
        </div>
    </div>

    @if ($isAdmin)
        {{-- Aksi Cepat --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 22px;">
            @foreach ([
                ['Tambah Dosen', route('master.dosen.index'), '#EAF0F7', '#1A4F8A', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11h-6M19 8v6"/>'],
                ['Buka Periode Baru', route('master.periode.index'), '#FEF1E6', '#DD650F', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
                ['Impor Mahasiswa', route('akademik.mahasiswa.impor'), '#E6F3EC', '#2B8759', '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>'],
                ['Kelola Surat', route('akademik.dokumen.index'), '#F2EFE7', '#5B6B7E', '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15h6M9 11h6"/>'],
            ] as [$label, $href, $bg, $fg, $path])
                <a href="{{ $href }}" class="card" style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; text-decoration: none; color: inherit; transition: border-color .15s, transform .1s;">
                    <span style="width: 38px; height: 38px; border-radius: 9px; background: {{ $bg }}; color: {{ $fg }}; display: grid; place-items: center; flex: none;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" style="width: 18px; height: 18px;">{!! $path !!}</svg>
                    </span>
                    <span style="font-size: 13px; font-weight: 600;">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        {{-- KPI utama --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 16px;">
            @foreach ($admin['kpis'] as $k)
                <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $k['label'] }}</div>
                        <span style="width: 28px; height: 28px; border-radius: 7px; background: {{ $k['bg'] }}; color: {{ $k['fg'] }}; display: grid; place-items: center; flex: none;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width: 14px; height: 14px;">
                                @if ($k['ikon'] === 'orang-grup')<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                @elseif ($k['ikon'] === 'orang-plus')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11h-6M19 8v6"/>
                                @elseif ($k['ikon'] === 'kalender')<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                                @else<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                @endif
                            </svg>
                        </span>
                    </div>
                    <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1;">{{ $k['value'] }}</div>
                    <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $k['pct'] }}%; background: {{ $k['barColor'] }};"></span></div>
                    <div style="font-size: 12px; color: {{ $k['subColor'] }}; font-weight: 500;">{{ $k['sub'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- KPI sekunder --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
            @foreach ($admin['kpis2'] as $k)
                <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 14px 16px;">
                    <div style="font-size: 11.5px; color: #5B6B7E; font-weight: 500; margin-bottom: 6px;">{{ $k['label'] }}</div>
                    <div style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $k['value'] }}{{ $k['sufiks'] }}</div>
                    <div style="font-size: 11.5px; color: {{ $k['subColor'] }}; font-weight: 500; margin-top: 3px;">{{ $k['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px; margin-bottom: 20px;">
            {{-- Sebaran Prodi --}}
            <div class="card" style="overflow: hidden;">
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Sebaran Program Studi</h3>
                    <a href="{{ route('master.fakultas.index') }}" style="font-size: 12.5px; font-weight: 600; color: #1A4F8A; text-decoration: none;">Kelola →</a>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="text-align: left; color: #8594A6; font-size: 11px; text-transform: uppercase; letter-spacing: .05em;">
                            <th style="padding: 10px 20px; font-weight: 600;">Program Studi</th>
                            <th style="padding: 10px 12px; font-weight: 600; text-align: right;">Mhs</th>
                            <th style="padding: 10px 12px; font-weight: 600; text-align: right;">Dosen</th>
                            <th style="padding: 10px 20px; font-weight: 600; text-align: right;">Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($admin['prodiRows'] as $p)
                            <tr style="border-top: 1px solid #EEECE4;">
                                <td style="padding: 10px 20px; font-weight: 500;">{{ $p->nama }}</td>
                                <td class="mono" style="padding: 10px 12px; text-align: right;">{{ $p->mhs }}</td>
                                <td class="mono" style="padding: 10px 12px; text-align: right;">{{ $p->dosen }}</td>
                                <td class="mono" style="padding: 10px 20px; text-align: right;">{{ $p->kelas }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="padding: 24px 20px; text-align: center; color: #8594A6;">Belum ada program studi aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kapasitas Ruang --}}
            <div class="card" style="overflow: hidden;">
                <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kapasitas Ruang</h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Pemakaian per gedung, periode berjalan</div>
                </div>
                <div style="padding: 16px 20px; display: flex; flex-direction: column; gap: 14px;">
                    @forelse ($admin['roomUsage'] as $g)
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12.5px; margin-bottom: 5px;"><span style="font-weight: 500;">{{ $g->nama }}</span><span class="mono" style="color: #5B6B7E;">{{ $g->pct }}%</span></div>
                            <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 3px; width: {{ $g->pct }}%; background: {{ $g->warna }};"></span></div>
                        </div>
                    @empty
                        <div style="text-align: center; color: #8594A6; font-size: 13px; padding: 12px 0;">Belum ada gedung terdaftar.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            {{-- Antrean & Persetujuan --}}
            <div class="card" style="overflow: hidden;">
                <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Antrean &amp; Persetujuan</h3>
                </div>
                <div style="padding: 6px 0;">
                    @foreach ($admin['antrean'] as $q)
                        <div style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 20px; {{ ! $loop->last ? 'border-bottom: 1px solid #F5F3EC;' : '' }}">
                            <span style="width: 30px; height: 30px; border-radius: 8px; background: {{ $q['bg'] }}; color: {{ $q['fg'] }}; display: grid; place-items: center; flex: none;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width: 14px; height: 14px;">
                                    @if ($q['ikon'] === 'centang')<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                    @elseif ($q['ikon'] === 'berkas')<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15h6M9 11h6"/>
                                    @elseif ($q['ikon'] === 'topi')<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/>
                                    @else<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                    @endif
                                </svg>
                            </span>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 12.5px; font-weight: 600;">{{ $q['judul'] }}</div>
                                <div style="font-size: 11.5px; color: #5B6B7E; margin-top: 2px;">{{ $q['sub'] }}</div>
                            </div>
                            <span class="pill {{ $q['tagKelas'] }}" style="flex: none;">{{ $q['tag'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Progres Registrasi --}}
            <div class="card" style="padding: 20px; display: flex; flex-direction: column; gap: 14px;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Progres Pengisian KRS</h3>
                <div style="font-size: 36px; font-weight: 700; letter-spacing: -.02em; color: #1A4F8A;">{{ $admin['progres']['pct'] }}<span style="font-size: 18px;">%</span></div>
                <div style="font-size: 12.5px; color: #5B6B7E; line-height: 1.5;">{{ $admin['progres']['sub'] }}</div>
                <div style="display: flex; gap: 3px; height: 6px;">
                    @for ($i = 0; $i < 4; $i++)
                        <span style="flex: 1; border-radius: 3px; background: {{ $admin['progres']['pct'] >= ($i + 1) * 25 ? '#1A4F8A' : '#EEECE4' }};"></span>
                    @endfor
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: auto; padding-top: 8px; border-top: 1px solid #EEECE4;">
                    <div><div class="mono" style="font-size: 18px; font-weight: 600;">{{ $admin['progres']['kelasDibuka'] }}</div><div style="font-size: 11px; color: #8594A6;">Kelas dibuka</div></div>
                    <div><div class="mono" style="font-size: 18px; font-weight: 600; color: {{ $admin['progres']['krsTertunda'] ? '#DD650F' : '#2B8759' }};">{{ $admin['progres']['krsTertunda'] }}</div><div style="font-size: 11px; color: #8594A6;">KRS tertunda</div></div>
                </div>
            </div>

            {{-- Aktivitas Terbaru --}}
            <div class="card" style="overflow: hidden;">
                <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Aktivitas Terbaru</h3>
                </div>
                <div style="padding: 14px 20px; display: flex; flex-direction: column; gap: 14px;">
                    @forelse ($admin['aktivitas'] as $a)
                        <div style="display: flex; gap: 10px; align-items: flex-start;">
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ $a->warna }}; margin-top: 5px; flex: none;"></span>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 12.5px; line-height: 1.4;">{{ $a->teks }}</div>
                                <div style="font-size: 11px; color: #8594A6; margin-top: 2px;">{{ $a->waktu }}</div>
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; color: #8594A6; font-size: 13px; padding: 12px 0;">Belum ada aktivitas tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Kalender Akademik --}}
        <div class="card" style="overflow: hidden;">
            <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4; display: flex; align-items: center; justify-content: space-between;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kalender Akademik</h3>
                <a href="{{ route('master.kalender-akademik.index') }}" style="font-size: 12.5px; font-weight: 600; color: #1A4F8A; text-decoration: none;">Lihat semua →</a>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr);">
                @forelse ($admin['kalender'] as $ev)
                    <div style="display: flex; align-items: center; gap: 12px; padding: 16px 20px; {{ ! $loop->last ? 'border-right: 1px solid #EEECE4;' : '' }}">
                        <div style="width: 44px; height: 44px; border-radius: 9px; background: #F2EFE7; display: flex; flex-direction: column; align-items: center; justify-content: center; flex: none;">
                            <span style="font-size: 9px; font-weight: 700; color: #DD650F; text-transform: uppercase;">{{ $ev->bulan }}</span>
                            <span class="mono" style="font-size: 15px; font-weight: 700; line-height: 1;">{{ $ev->tanggal }}</span>
                        </div>
                        <div style="font-size: 12.5px; font-weight: 500; line-height: 1.35;">{{ $ev->judul }}</div>
                    </div>
                @empty
                    <div style="padding: 24px 20px; text-align: center; color: #8594A6; grid-column: 1 / -1;">Tidak ada agenda mendatang pada periode ini.</div>
                @endforelse
            </div>
        </div>
    @elseif ($isDsn)
        @include('dashboard._dosen')
    @elseif ($isMhs)
        @include('dashboard._mahasiswa')
    @else
        {{-- KPI --}}
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
            @foreach ($kpis as [$label, $nilai, $sufiks, $warnaBar, $sub])
                <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
                    <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $label }}</div>
                    <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $nilai }}@if($sufiks)<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">{{ $sufiks }}</span>@endif</div>
                    <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $nilai === '—' ? '8%' : '70%' }}; background: {{ $warnaBar }};"></span></div>
                    <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $sub }}</div>
                </div>
            @endforeach
        </div>

        {{-- panel bawah --}}
        <div style="display: grid; grid-template-columns: 1.55fr 1fr; gap: 20px;">
            <div class="card" style="overflow: hidden;">
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <div><h3 style="font-size: 15px; font-weight: 600; margin: 0; letter-spacing: -.01em;">Jadwal Hari Ini</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ now()->translatedFormat('l, j F') }}</div></div>
                </div>
                <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Jadwal akan tampil di sini setelah kelas &amp; KRS semester berjalan terisi.</div>
            </div>
            <div class="card" style="overflow: hidden;">
                <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Pengumuman</h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Informasi resmi terbaru</div>
                </div>
                <div style="padding: 4px 20px 14px;">
                    @include('partials.pengumuman-card')
                </div>
            </div>
        </div>
    @endif
@endsection
