@php
    $kelasPct = min(100, round($dsn['jumlahKelas'] / 6 * 100));
    $waliPct = min(100, round($dsn['mahasiswaWaliCount'] / 20 * 100));
    $nilaiPct = $dsn['jumlahKelas'] ? round($dsn['kelasBelumInput'] / $dsn['jumlahKelas'] * 100) : 0;
    $bimbinganPct = min(100, round($dsn['bimbinganAktif'] / 12 * 100));
    $progresNilaiPct = $dsn['jumlahKelas'] ? round($dsn['kelasLengkap'] / $dsn['jumlahKelas'] * 100) : 0;
@endphp

<div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
    @foreach ([
        ['Input Nilai', route('nilai.index'), '#FEF1E6', '#DD650F', '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>'],
        ['Lihat Jadwal', route('jadwal-mengajar.index'), '#EAF0F7', '#1A4F8A', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
        ['Perwalian', route('perwalian.index'), '#F2EFE7', '#5B6B7E', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'],
        ['Bimbingan TA', route('bimbingan.index'), '#E6F3EC', '#2B8759', '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>'],
    ] as [$label, $href, $bg, $fg, $path])
        <a href="{{ $href }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 15px; border-radius: 9px; font-size: 13px; font-weight: 600; background: #fff; border: 1px solid #E4E2DB; color: #0E1F33; text-decoration: none; transition: border-color .15s;">
            <span style="width: 24px; height: 24px; border-radius: 7px; background: {{ $bg }}; color: {{ $fg }}; display: grid; place-items: center; flex: none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width: 13px; height: 13px;">{!! $path !!}</svg>
            </span>{{ $label }}
        </a>
    @endforeach
</div>

{{-- KPI utama --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 16px;">
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Kelas Diampu</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $dsn['jumlahKelas'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">kelas</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $kelasPct }}%; background: #1A4F8A;"></span></div>
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Semester ini</div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Mahasiswa Wali</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $dsn['mahasiswaWaliCount'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">mhs</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $waliPct }}%; background: #1A4F8A;"></span></div>
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Perwalian aktif</div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Nilai Belum Input</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $dsn['kelasBelumInput'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">kelas</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $nilaiPct }}%; background: #F47920;"></span></div>
        <div style="font-size: 12px; color: {{ $dsn['kelasBelumInput'] ? '#DD650F' : '#2B8759' }}; font-weight: 500;">{{ $dsn['kelasBelumInput'] ? 'Perlu tindakan' : 'Semua kelas lengkap' }}</div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Bimbingan Aktif</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $dsn['bimbinganAktif'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">mhs</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $bimbinganPct }}%; background: #1A4F8A;"></span></div>
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Skripsi &amp; TA</div>
    </div>
</div>

{{-- KPI sekunder --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Total Mahasiswa Diampu</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $dsn['totalMahasiswaDiampu'] }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">di {{ $dsn['jumlahKelas'] }} kelas</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Rerata Kehadiran Kelas</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $dsn['rerataKehadiran'] }}</span><span style="font-size: 12px; color: #2B8759; font-weight: 500;">%</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Beban SKS Mengajar</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ rtrim(rtrim(number_format((float) $dsn['bebanSks'], 1), '0'), '.') }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">SKS / semester</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">KRS Wali Tertunda</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $dsn['krsWaliTertunda'] }}</span><span style="font-size: 12px; color: {{ $dsn['krsWaliTertunda'] ? '#DD650F' : '#5B6B7E' }}; font-weight: 500;">menunggu persetujuan</span></div>
    </div>
</div>

{{-- Jadwal + Progres Nilai --}}
<div style="display: grid; grid-template-columns: 1.55fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Jadwal Mengajar Hari Ini</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $dsn['jadwalHariIni']->count() }} kelas{{ $dsn['jadwalHariIni']->contains('live', true) ? ' · 1 sedang berlangsung' : '' }}</div></div>
            <a href="{{ route('jadwal-mengajar.index') }}" style="font-size: 12px; font-weight: 500;">Lihat semua →</a>
        </div>
        <div style="padding: 6px 20px 16px;">
            @forelse ($dsn['jadwalHariIni'] as $s)
                <div style="display: flex; gap: 16px; align-items: center; padding: 14px 0; border-top: 1px solid #EEECE4; {{ $s->live ? 'margin: 0 -12px; padding-left: 12px; padding-right: 12px; background: linear-gradient(to right, #FEF1E6, transparent 80%); border-radius: 8px; border-top-color: transparent;' : '' }}">
                    <div class="mono" style="width: 62px; flex: none; font-size: 12px; color: #5B6B7E; line-height: 1.4;"><span style="display: block; color: #0E1F33; font-weight: 500; font-size: 13px;">{{ $s->mulai }}</span>{{ $s->selesai }}</div>
                    <div style="flex: 1; min-width: 0;"><div style="font-size: 14px; font-weight: 600; margin-bottom: 2px;">{{ $s->judul }}</div><div style="font-size: 12px; color: #5B6B7E;">{{ $s->meta }}</div></div>
                    <span style="flex: none; font-size: 10px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; padding: 4px 9px; border-radius: 999px; background: {{ $s->bg }}; color: {{ $s->fg }};">{{ $s->tag }}</span>
                </div>
            @empty
                <div style="padding: 26px 0; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada kelas terjadwal hari ini.</div>
            @endforelse
        </div>
    </div>
    <div class="card" style="padding: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
            <span style="font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #5B6B7E;">Progres Input Nilai</span>
            <span class="mono" style="font-size: 12px; color: #5B6B7E;">{{ mb_strtoupper(now()->translatedFormat('D')) }} · {{ now()->translatedFormat('d M') }}</span>
        </div>
        <div style="font-size: 46px; font-weight: 600; line-height: 1; letter-spacing: -.025em; margin-bottom: 6px;">{{ $dsn['kelasLengkap'] }}<span style="color: #8594A6; font-size: 22px; font-weight: 500;"> / {{ $dsn['jumlahKelas'] }} kelas</span></div>
        <div style="font-size: 13px; color: #5B6B7E; margin-bottom: 18px;">
            @if ($dsn['jumlahKelas'] === 0) Belum ada kelas diampu semester ini.
            @elseif ($dsn['kelasBelumInput'] === 0) Seluruh komponen nilai sudah lengkap untuk semua kelas.
            @else Komponen nilai lengkap untuk {{ $dsn['kelasLengkap'] }} kelas — {{ $dsn['kelasBelumInput'] }} kelas masih perlu diinput. @endif
        </div>
        <div style="display: flex; gap: 4px; margin-bottom: 18px;">
            @for ($i = 0; $i < 4; $i++)
                <div style="flex: 1; height: 8px; border-radius: 4px; background: {{ $progresNilaiPct >= ($i + 1) * 25 ? '#1A4F8A' : ($progresNilaiPct > $i * 25 ? '#F47920' : '#EEECE4') }};"></div>
            @endfor
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; padding-top: 18px; border-top: 1px solid #EEECE4;">
            <div><div style="font-size: 18px; font-weight: 600;">{{ $dsn['totalMahasiswaDiampu'] }}</div><div style="font-size: 11px; color: #5B6B7E;">Total mahasiswa</div></div>
            <div><div style="font-size: 18px; font-weight: 600;">{{ $dsn['rerataKehadiran'] }}%</div><div style="font-size: 11px; color: #5B6B7E;">Rerata kehadiran</div></div>
        </div>
    </div>
</div>

{{-- Kelas Diampu + Perwalian --}}
<div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kelas yang Diampu</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Rerata kehadiran per kelas</div></div>
            <a href="{{ route('nilai.index') }}" style="font-size: 12px; font-weight: 500;">Kelola →</a>
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
            <tbody>
                @forelse ($dsn['kelasKehadiran'] as $c)
                    <tr style="border-bottom: 1px solid #EEECE4;">
                        <td style="padding: 11px 20px; font-weight: 500;">{{ $c->nama }}</td>
                        <td class="mono" style="padding: 11px 12px; text-align: right; color: #0E1F33; white-space: nowrap;">{{ $c->persen }}%</td>
                        <td style="padding: 11px 20px; text-align: right;"><span class="pill {{ $c->persen >= $dsn['ambang'] ? 'pill-ok' : 'pill-warn' }}">{{ $c->persen >= $dsn['ambang'] ? 'Aman' : 'Waspada' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="padding: 24px 20px; text-align: center; color: #8594A6;">Belum ada kelas diampu semester ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Perwalian</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Perlu persetujuan KRS</div></div>
            <a href="{{ route('perwalian.index') }}" style="font-size: 12px; font-weight: 500;">Lihat →</a>
        </div>
        <div style="padding: 4px 20px 14px;">
            @forelse ($dsn['perwalian'] as $p)
                <div style="display: flex; align-items: center; gap: 12px; padding: 12px 0; border-top: 1px solid #EEECE4;">
                    <span style="flex: none; width: 30px; height: 30px; border-radius: 50%; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center; font-weight: 600; font-size: 11px;">{{ $p->inisial }}</span>
                    <div style="flex: 1; min-width: 0;"><div style="font-size: 13px; font-weight: 600;">{{ $p->nama }}</div><div style="font-size: 11.5px; color: #8594A6;">{{ $p->nim }}</div></div>
                    <span class="pill" style="background: {{ $p->bg }}; color: {{ $p->fg }};">{{ $p->tag }}</span>
                </div>
            @empty
                <div style="padding: 20px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada mahasiswa perwalian.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Bimbingan TA + Pengumuman --}}
<div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Bimbingan Tugas Akhir</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $dsn['bimbinganAktif'] }} mahasiswa bimbingan aktif</div></div>
            <a href="{{ route('bimbingan.index') }}" style="font-size: 12px; font-weight: 500;">Kelola →</a>
        </div>
        <div style="padding: 4px 20px 14px;">
            @forelse ($dsn['bimbingan'] as $b)
                <div style="display: flex; align-items: center; gap: 14px; padding: 12px 0; border-top: 1px solid #EEECE4;">
                    <span style="flex: none; width: 40px; height: 40px; border-radius: 10px; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center; font-weight: 700; font-size: 10.5px; text-align: center;">{{ $b->tahap }}</span>
                    <div style="flex: 1; min-width: 0;"><div style="font-size: 13.5px; font-weight: 600;">{{ $b->nama }}</div><div style="font-size: 12px; color: #5B6B7E;">{{ \Illuminate\Support\Str::limit($b->judul, 45) }}</div></div>
                    <span class="pill" style="background: {{ $b->bg }}; color: {{ $b->fg }};">{{ $b->tag }}</span>
                </div>
            @empty
                <div style="padding: 20px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada bimbingan tugas akhir aktif.</div>
            @endforelse
        </div>
    </div>
    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Pengumuman</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Informasi resmi terbaru</div>
        </div>
        <div style="padding: 4px 20px 14px;">
            @include('partials.pengumuman-card')
        </div>
    </div>
</div>

{{-- Tenggat --}}
<div class="card" style="overflow: hidden;">
    <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Perlu Tindakan</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Tenggat 14 hari ke depan</div></div>
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0;">
        @forelse ($dsn['tenggat'] as $d)
            <div style="display: flex; gap: 12px; align-items: center; padding: 16px 20px; {{ ! $loop->first ? 'border-left: 1px solid #EEECE4;' : '' }}">
                <div class="mono" style="width: 44px; text-align: center; padding: 5px 0; border: 1px solid #E4E2DB; border-radius: 8px; flex: none;"><div style="font-size: 9px; font-weight: 600; text-transform: uppercase; color: #F47920;">{{ $d->bulan }}</div><div style="font-size: 16px; font-weight: 600;">{{ $d->tanggalHari }}</div></div>
                <div style="flex: 1; min-width: 0;"><div style="font-size: 13px; font-weight: 600; margin-bottom: 2px;">{{ $d->judul }}</div><div style="font-size: 11.5px; color: #5B6B7E;">{{ $d->sub }}</div></div>
            </div>
        @empty
            <div style="padding: 24px 20px; text-align: center; color: #8594A6; grid-column: 1 / -1;">Tidak ada tenggat dalam waktu dekat.</div>
        @endforelse
    </div>
</div>
