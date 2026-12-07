@php
    $mahasiswa = $user->mahasiswa;
    $ipk = $mhs['ipk'];
    $ipkDelta = $mhs['ipkDelta'];
    $sksPct = $mhs['sksLulus'] ? min(100, round($mhs['sksTotal'] / $mhs['sksLulus'] * 100)) : 0;
    $tagihan = $mhs['tagihan'];
    if (! $tagihan) {
        [$tagihanValue, $tagihanSuffix, $tagihanSub, $tagihanSubColor, $tagihanPct] = ['—', '', 'Belum ada tagihan periode ini', '#5B6B7E', 0];
    } elseif ($tagihan->status === 'lunas') {
        [$tagihanValue, $tagihanSuffix, $tagihanSub, $tagihanSubColor, $tagihanPct] = ['Lunas', '', 'Terima kasih, tagihan telah lunas', '#2B8759', 100];
    } else {
        $bayarPct = $tagihan->total ? round($tagihan->totalDibayar() / $tagihan->total * 100) : 0;
        [$tagihanValue, $tagihanSuffix, $tagihanSub, $tagihanSubColor, $tagihanPct] = [
            $tagihan->status === 'sebagian' ? 'Sebagian' : 'Belum', $tagihan->status === 'sebagian' ? '' : 'bayar',
            'Jatuh tempo '.$tagihan->jatuh_tempo->translatedFormat('j M Y'), '#DD650F', max(10, $bayarPct),
        ];
    }
@endphp

<div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
    @foreach ([
        ['Isi KRS', route('krs.index'), '#EAF0F7', '#1A4F8A', '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>'],
        ['Lihat Jadwal', route('jadwal.index'), '#FEF1E6', '#DD650F', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
        ['Bayar SPP', route('tagihan-saya.index'), '#E6F3EC', '#2B8759', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>'],
        ['Ajukan Surat', route('surat.index'), '#F2EFE7', '#5B6B7E', '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>'],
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
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">IPK Kumulatif</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $ipk ? number_format($ipk, 2) : '—' }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">/ 4.00</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $ipk ? round($ipk / 4 * 100) : 0 }}%; background: #1A4F8A;"></span></div>
        <div style="font-size: 12px; color: {{ $ipkDelta === null ? '#5B6B7E' : ($ipkDelta >= 0 ? '#2B8759' : '#C0392B') }}; font-weight: 500;">
            @if ($ipkDelta === null) Belum ada riwayat sebelumnya @else {{ $ipkDelta >= 0 ? '▲' : '▼' }} {{ number_format(abs($ipkDelta), 2) }} vs semester lalu @endif
        </div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">SKS Ditempuh</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $mhs['sksTotal'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">/ {{ $mhs['sksLulus'] }}</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $sksPct }}%; background: #1A4F8A;"></span></div>
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $sksPct }}% menuju kelulusan</div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Kehadiran</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $mhs['kehadiranPct'] }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">%</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $mhs['kehadiranPct'] }}%; background: #F47920;"></span></div>
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $mhs['totalPresensi'] > 0 ? "{$mhs['hadir']} dari {$mhs['totalPresensi']} pertemuan" : 'Belum ada presensi tercatat' }}</div>
    </div>
    <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Tagihan SPP</div>
        <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $tagihanValue }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">{{ $tagihanSuffix }}</span></div>
        <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $tagihanPct }}%; background: #F47920;"></span></div>
        <div style="font-size: 12px; color: {{ $tagihanSubColor }}; font-weight: 500;">{{ $tagihanSub }}</div>
    </div>
</div>

{{-- KPI sekunder --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">IPS Terakhir</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $mhs['ipsTerakhir'] ? number_format($mhs['ipsTerakhir'], 2) : '—' }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $mhs['periodeIps']?->kode ?? '' }}</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Peringkat Angkatan</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $mhs['rank'] ? '#'.$mhs['rank'] : '—' }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">dari {{ $mhs['totalPeer'] }} mhs</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Perkiraan Lulus</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $mhs['semesterLagi'] > 0 ? $mhs['semesterLagi'] : '0' }}</span><span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $mhs['semesterLagi'] > 0 ? 'semester lagi' : 'SKS terpenuhi' }}</span></div>
    </div>
    <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 12px; padding: 15px 18px;">
        <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 8px;">Progres Skripsi</div>
        <div style="display: flex; align-items: baseline; gap: 6px;"><span style="font-size: 20px; font-weight: 600; letter-spacing: -.01em;">{{ $mhs['progresTa'] ?? '—' }}{{ $mhs['progresTa'] !== null ? '%' : '' }}</span><span style="font-size: 12px; color: #DD650F; font-weight: 500;">{{ $mhs['ta'] ? '· '.ucfirst($mhs['ta']->status) : 'Belum diajukan' }}</span></div>
    </div>
</div>

{{-- Jadwal + Progres --}}
<div style="display: grid; grid-template-columns: 1.55fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Jadwal Kuliah Hari Ini</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $mhs['jadwalHariIni']->count() }} kelas{{ $mhs['jadwalHariIni']->contains('live', true) ? ' · 1 sedang berlangsung' : '' }}</div></div>
            <a href="{{ route('jadwal.index') }}" style="font-size: 12px; font-weight: 500;">Lihat semua →</a>
        </div>
        <div style="padding: 6px 20px 16px;">
            @forelse ($mhs['jadwalHariIni'] as $s)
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
            <span style="font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #5B6B7E;">Progres Kelulusan</span>
            <span class="mono" style="font-size: 12px; color: #5B6B7E;">{{ mb_strtoupper(now()->translatedFormat('D')) }} · {{ now()->translatedFormat('d M') }}</span>
        </div>
        <div style="font-size: 46px; font-weight: 600; line-height: 1; letter-spacing: -.025em; margin-bottom: 6px;">{{ $mhs['sksTotal'] }}<span style="color: #8594A6; font-size: 22px; font-weight: 500;"> / {{ $mhs['sksLulus'] }}</span></div>
        <div style="font-size: 13px; color: #5B6B7E; margin-bottom: 18px;">
            @if ($mhs['semesterLagi'] > 0) Perkiraan lulus: {{ $mhs['semesterLagi'] }} semester lagi. {{ $mhs['sisaSks'] }} SKS tersisa.
            @else Seluruh SKS kelulusan telah terpenuhi. @endif
        </div>
        <div style="display: flex; gap: 4px; margin-bottom: 18px;">
            @for ($i = 0; $i < 4; $i++)
                <div style="flex: 1; height: 8px; border-radius: 4px; background: {{ $sksPct >= ($i + 1) * 25 ? '#1A4F8A' : '#EEECE4' }};"></div>
            @endfor
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; padding-top: 18px; border-top: 1px solid #EEECE4;">
            <div><div style="font-size: 18px; font-weight: 600;">{{ $mhs['sksSemesterIni'] }}{{ $mhs['sksMaks'] ? ' / '.$mhs['sksMaks'] : '' }}</div><div style="font-size: 11px; color: #5B6B7E;">SKS semester ini</div></div>
            <div><div style="font-size: 18px; font-weight: 600;">{{ $mhs['rank'] ? '#'.$mhs['rank'].' / '.$mhs['totalPeer'] : '—' }}</div><div style="font-size: 11px; color: #5B6B7E;">Peringkat angkatan</div></div>
        </div>
    </div>
</div>

{{-- Tren IPS + Kehadiran --}}
<div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="padding: 20px;">
        <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Tren IPS per Semester</h3>
            @if ($ipkDelta !== null)
                <span style="font-size: 12px; color: {{ $ipkDelta >= 0 ? '#2B8759' : '#C0392B' }}; font-weight: 600;">{{ $ipkDelta >= 0 ? '▲' : '▼' }} {{ number_format(abs($ipkDelta), 2) }}</span>
            @endif
        </div>
        <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 16px;">IPK kumulatif {{ $ipk ? number_format($ipk, 2) : '—' }}</div>
        @if ($mhs['tren']->isEmpty())
            <div style="padding: 24px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada riwayat IPS.</div>
        @else
            <div style="display: flex; align-items: flex-end; gap: 8px; height: 90px;">
                @foreach ($mhs['tren'] as $b)
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 7px; height: 100%; justify-content: flex-end;">
                        <div style="width: 100%; border-radius: 5px 5px 0 0; background: {{ $b->aktif ? '#F47920' : '#C7D2E3' }}; height: {{ $b->tinggi }}px;"></div>
                        <div class="mono" style="font-size: 10.5px; color: #8594A6;">{{ $b->label }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <div><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Rekap Kehadiran</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Minimal {{ $mhs['ambang'] }}% agar dapat mengikuti UAS</div></div>
            <a href="{{ route('absensi.index') }}" style="font-size: 12px; font-weight: 500;">Detail →</a>
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
            <tbody>
                @forelse ($mhs['rekapKehadiran'] as $at)
                    <tr style="border-bottom: 1px solid #EEECE4;">
                        <td style="padding: 11px 20px; font-weight: 500;">{{ $at->nama }}</td>
                        <td class="mono" style="padding: 11px 12px; text-align: right; color: #0E1F33; white-space: nowrap;">{{ $at->persen }}%</td>
                        <td style="padding: 11px 20px; text-align: right;"><span class="pill {{ $at->memenuhi ? 'pill-ok' : 'pill-warn' }}">{{ $at->memenuhi ? 'Aman' : 'Waspada' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="padding: 24px 20px; text-align: center; color: #8594A6;">Belum mengisi KRS semester ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tugas Akhir + Tagihan --}}
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
    <div class="card" style="padding: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Tugas Akhir / Skripsi</h3>
            <a href="{{ route('tugas-akhir.index') }}" style="font-size: 12px; font-weight: 500;">Kelola →</a>
        </div>
        @if ($mhs['ta'])
            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">
                <span style="width: 44px; height: 44px; border-radius: 11px; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center; font-weight: 700; font-size: 11px; text-align: center; line-height: 1.2;">{{ ucfirst($mhs['ta']->status) }}</span>
                <div><div style="font-size: 14px; font-weight: 600;">{{ $mhs['ta']->judul }}</div><div style="font-size: 12px; color: #5B6B7E;">Pembimbing: {{ $mhs['ta']->pembimbing1?->nama ?? 'Belum ditentukan' }}</div></div>
            </div>
            <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden; margin-bottom: 10px;"><span style="display: block; height: 100%; width: {{ $mhs['progresTa'] }}%; background: #F47920; border-radius: 3px;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E;">
                @if ($mhs['bimbinganTerakhir']) Bimbingan terakhir: {{ $mhs['bimbinganTerakhir']->tanggal->translatedFormat('l, j F Y') }} — {{ \Illuminate\Support\Str::limit($mhs['bimbinganTerakhir']->topik, 60) }}
                @else Belum ada catatan bimbingan. @endif
            </div>
        @else
            <div style="padding: 20px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum mengajukan judul tugas akhir.</div>
        @endif
    </div>
    <div class="card" style="padding: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Tagihan &amp; Kartu Ujian</h3>
            <a href="{{ route('tagihan-saya.index') }}" style="font-size: 12px; font-weight: 500;">Bayar →</a>
        </div>
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border: 1px solid #EEECE4; border-radius: 10px; margin-bottom: 10px;">
            <div>
                <div style="font-size: 13.5px; font-weight: 600;">{{ $tagihan ? 'SPP '.ucfirst($periode->semester).' '.$periode->tahun_ajaran : 'Belum ada tagihan' }}</div>
                <div style="font-size: 12px; color: #5B6B7E;">{{ $tagihan ? 'Jatuh tempo '.$tagihan->jatuh_tempo->translatedFormat('j M Y') : '—' }}</div>
            </div>
            @if ($tagihan)
                <span class="pill {{ $tagihan->status === 'lunas' ? 'pill-ok' : 'pill-warn' }}">{{ ['belum_bayar' => 'Belum Bayar', 'sebagian' => 'Sebagian', 'lunas' => 'Lunas', 'dibatalkan' => 'Dibatalkan'][$tagihan->status] }}</span>
            @endif
        </div>
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border: 1px solid #EEECE4; border-radius: 10px;">
            <div><div style="font-size: 13.5px; font-weight: 600;">Kartu Ujian</div><div style="font-size: 12px; color: #5B6B7E;">{{ $mhs['tunggak'] ? 'Terbit setelah SPP lunas' : ($mhs['layakUjian'] ? 'Syarat kehadiran terpenuhi' : 'Kehadiran di bawah ambang') }}</div></div>
            <span class="pill {{ ! $mhs['tunggak'] && $mhs['layakUjian'] ? 'pill-ok' : 'pill-muted' }}">{{ ! $mhs['tunggak'] && $mhs['layakUjian'] ? 'Siap Dicetak' : 'Tertunda' }}</span>
        </div>
    </div>
</div>

{{-- Pengumuman + Tenggat --}}
<div style="display: grid; grid-template-columns: 1.55fr 1fr; gap: 20px;">
    <div class="card" style="overflow: hidden;">
        <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Pengumuman</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Informasi resmi terbaru</div>
        </div>
        <div style="padding: 4px 20px 14px;">
            @include('partials.pengumuman-card')
        </div>
    </div>
    <div class="card" style="overflow: hidden;">
        <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Tenggat Mendatang</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Agenda terdekat</div>
        </div>
        <div style="padding: 4px 20px 16px;">
            @forelse ($mhs['tenggat'] as $d)
                <div style="display: grid; grid-template-columns: 48px 1fr auto; gap: 14px; align-items: center; padding: 14px 0; border-top: 1px solid #EEECE4;">
                    <div class="mono" style="width: 48px; text-align: center; padding: 6px 0; border: 1px solid #E4E2DB; border-radius: 8px;"><div style="font-size: 9px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #F47920;">{{ $d->bulan }}</div><div style="font-size: 18px; font-weight: 600; line-height: 1; letter-spacing: -.02em;">{{ $d->tanggalHari }}</div></div>
                    <div style="min-width: 0;"><div style="font-size: 13.5px; font-weight: 600; margin-bottom: 2px;">{{ $d->judul }}</div><div style="font-size: 12px; color: #5B6B7E;">{{ $d->sub }}</div></div>
                    <span class="pill pill-info" style="flex: none;">{{ $d->tag }}</span>
                </div>
            @empty
                <div style="padding: 26px 0; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada tenggat dalam waktu dekat.</div>
            @endforelse
        </div>
    </div>
</div>
