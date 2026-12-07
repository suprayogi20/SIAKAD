@extends('layouts.app')

@section('title', 'Dashboard Akreditasi')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Akreditasi')

@php
    $labelStatus = [
        'aktif' => ['Aktif', '#1A4F8A'], 'cuti' => ['Cuti', '#F47920'],
        'nonaktif' => ['Nonaktif', '#8594A6'], 'lulus' => ['Lulus', '#2B8759'],
        'drop_out' => ['Drop Out', '#C0392B'], 'undur_diri' => ['Undur Diri', '#8594A6'],
        'pindah' => ['Pindah', '#8594A6'], 'meninggal' => ['Meninggal', '#8594A6'],
    ];
    $warnaPct = fn ($pct, $baik = 70) => $pct === null ? '#8594A6' : ($pct >= $baik ? '#2B8759' : ($pct >= $baik - 20 ? '#F47920' : '#C0392B'));
    $totalMkAktif = $mkAktif->count();
@endphp

@section('content')
    <x-page-header kicker="Akademik · Monitoring" title="Dashboard" em="Akreditasi">
        <span class="pill pill-info">{{ $cakupan }} · {{ $periode?->kode ?? 'tanpa periode aktif' }}</span>
    </x-page-header>

    <div class="card" style="padding: 16px 20px; margin-bottom: 22px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;"><b>Bukan dokumen LKPS resmi.</b> Halaman ini rangkuman metrik yang bisa dihitung dari data SIAKAD, dikelompokkan per nomor kriteria BAN-PT, untuk memantau kesiapan akreditasi. Kriteria yang datanya tidak ada di SIAKAD (VMTS, tata pamong &amp; kerjasama, penelitian, pengabdian masyarakat) ditandai di bagian bawah — perlu dilengkapi manual atau dari sistem lain.</div>
    </div>

    {{-- Kriteria 3 — Mahasiswa --}}
    <div class="card" style="overflow: hidden; margin-bottom: 20px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kriteria 3 — Mahasiswa</h3>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0;">
            <div style="padding: 18px 20px; display: flex; flex-direction: column; gap: 14px; border-right: 1px solid #EEECE4;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Mahasiswa Aktif</div><div class="mono" style="font-size: 22px; font-weight: 700;">{{ number_format($totalAktif) }}</div></div>
                    <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Angkatan Aktif</div><div class="mono" style="font-size: 22px; font-weight: 700;">{{ $jumlahAngkatan }}</div></div>
                </div>
                <div style="font-size: 11.5px; color: #8594A6; padding-top: 8px; border-top: 1px solid #F5F3EC;">Animo pendaftaran &amp; prestasi mahasiswa: <b>tidak tersedia</b> (modul PMB belum aktif; prestasi tidak dicatat SIAKAD).</div>
            </div>
            <div style="padding: 18px 20px;">
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 10px;">Distribusi Status ({{ number_format($totalMahasiswa) }} total)</div>
                @forelse ($perStatus as $status => $jumlah)
                    @php [$label, $warna] = $labelStatus[$status] ?? [ucfirst($status), '#8594A6']; @endphp
                    <div style="margin-bottom: 8px;">
                        <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 3px;"><span>{{ $label }}</span><span class="mono">{{ $jumlah }}</span></div>
                        <div style="height: 5px; border-radius: 3px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; width: {{ $totalMahasiswa ? round($jumlah / $totalMahasiswa * 100) : 0 }}%; background: {{ $warna }};"></span></div>
                    </div>
                @empty
                    <div style="color: #8594A6; font-size: 12.5px;">Belum ada data.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Kriteria 4 — Sumber Daya Manusia --}}
    <div class="card" style="overflow: hidden; margin-bottom: 20px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kriteria 4 — Sumber Daya Manusia</h3>
        </div>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 18px 20px; border-bottom: 1px solid #EEECE4;">
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Dosen Aktif</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $totalDosenAktif }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">DTPS (Dosen Tetap)</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $dtpsCount }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Rasio Mahasiswa:DTPS</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $rasioDtps ? "1:{$rasioDtps}" : '—' }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">% Doktor (S3)</div><div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($pctDoktor, 50) }};">{{ $pctDoktor }}%</div></div>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0;">
            <div style="padding: 16px 20px; border-right: 1px solid #EEECE4;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span style="font-size: 11.5px; color: #5B6B7E;">Jabatan Fungsional</span>
                    <span style="font-size: 11.5px; color: {{ $warnaPct($pctGuruBesarLektorKepala, 30) }}; font-weight: 600;">{{ $pctGuruBesarLektorKepala }}% Lektor Kepala/Guru Besar</span>
                </div>
                @foreach ($jabatanLabel as $jab)
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px;"><span>{{ $jab }}</span><span class="mono">{{ $jabatanFungsional[$jab] ?? 0 }}</span></div>
                @endforeach
                @if ($jabatanFungsional['Belum Ada Jabatan'] ?? 0)
                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: #8594A6;"><span>Belum Ada Jabatan</span><span class="mono">{{ $jabatanFungsional['Belum Ada Jabatan'] }}</span></div>
                @endif
            </div>
            <div style="padding: 16px 20px;">
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 10px;">Pendidikan Terakhir</div>
                @foreach (['S2', 'S3'] as $jenjang)
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px;"><span>{{ $jenjang }}</span><span class="mono">{{ $pendidikanTerakhir[$jenjang] ?? 0 }}</span></div>
                @endforeach
                @if ($pendidikanTerakhir['Belum Diisi'] ?? 0)
                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: #8594A6;"><span>Belum Diisi</span><span class="mono">{{ $pendidikanTerakhir['Belum Diisi'] }}</span></div>
                @endif
            </div>
        </div>
    </div>

    {{-- Kriteria 5 — Sarana & Prasarana --}}
    <div class="card" style="overflow: hidden; margin-bottom: 20px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kriteria 5 — Sarana &amp; Prasarana</h3>
            <div style="font-size: 11.5px; color: #8594A6; margin-top: 2px;">Hanya ruang kelas — data anggaran/keuangan institusi tidak tersedia di SIAKAD</div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; padding: 18px 20px;">
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Total Ruang Aktif</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $totalRuang }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Total Kapasitas</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ number_format($totalKapasitasRuang) }} kursi</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Ruang Terpakai (Prodi Ini)</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $ruangTerpakaiProdi }} / {{ $totalRuang }}</div></div>
        </div>
    </div>

    {{-- Kriteria 6 — Pendidikan --}}
    <div class="card" style="overflow: hidden; margin-bottom: 20px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kriteria 6 — Pendidikan</h3>
        </div>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 18px 20px;">
            <div>
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">MK dengan CPMK (OBE)</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($totalMkAktif ? round($mkPunyaObe / $totalMkAktif * 100) : null) }};">{{ $mkPunyaObe }} / {{ $totalMkAktif }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">MK dengan RPS Lengkap</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($totalMkAktif ? round($mkRpsLengkap / $totalMkAktif * 100) : null) }};">{{ $mkRpsLengkap }} / {{ $totalMkAktif }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Realisasi Perkuliahan</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($pctRealisasiPerkuliahan) }};">{{ $pctRealisasiPerkuliahan !== null ? $pctRealisasiPerkuliahan.'%' : '—' }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Rata-rata Skor EDOM</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $rataEdom !== null ? $warnaPct($rataEdom / 5 * 100) : '#8594A6' }};">{{ $rataEdom !== null ? number_format($rataEdom, 2).' / 5' : '—' }}</div>
            </div>
        </div>
        <div style="padding: 0 20px 16px; font-size: 11.5px; color: #8594A6;">{{ $kurikulumAktif->count() }} kurikulum aktif · Suasana akademik &amp; integrasi penelitian/PkM ke pembelajaran: tidak tersedia.</div>
    </div>

    {{-- Kriteria 9 — Luaran & Capaian Tridarma --}}
    <div class="card" style="overflow: hidden; margin-bottom: 20px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kriteria 9 — Luaran &amp; Capaian Tridarma</h3>
        </div>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; padding: 18px 20px; border-bottom: 1px solid #EEECE4;">
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">IPK Rata Lulusan</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $ipkRataLulusan ?? '—' }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Total Lulusan Ditetapkan</div><div class="mono" style="font-size: 20px; font-weight: 700;">{{ $yudisiumScoped->count() }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Respons Tracer Study</div><div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($ringkasanTracer->pctResponRate, 50) }};">{{ $ringkasanTracer->pctResponRate !== null ? $ringkasanTracer->pctResponRate.'%' : '—' }}</div></div>
            <div><div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Bekerja/Wiraswasta</div><div class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaPct($ringkasanTracer->pctBekerja) }};">{{ $ringkasanTracer->pctBekerja !== null ? $ringkasanTracer->pctBekerja.'%' : '—' }}</div></div>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0;">
            <div style="padding: 18px 20px; border-right: 1px solid #EEECE4;">
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 10px;">Distribusi Predikat Kelulusan</div>
                @forelse ($predikatDist as $predikat => $jumlah)
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px;"><span>{{ $predikat }}</span><span class="mono">{{ $jumlah }}</span></div>
                @empty
                    <div style="color: #8594A6; font-size: 12.5px;">Belum ada lulusan ditetapkan.</div>
                @endforelse
            </div>
            <div style="padding: 18px 20px;">
                <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 4px;">Tracer study — {{ $ringkasanTracer->sudahMengisi }} dari {{ $ringkasanTracer->totalLulusan }} lulusan mengisi</div>
                <div style="font-size: 11.5px; color: #8594A6; margin-top: 8px;">Kesesuaian bidang tinggi: <b>{{ $ringkasanTracer->pctKesesuaianTinggi !== null ? $ringkasanTracer->pctKesesuaianTinggi.'%' : '—' }}</b> · Masa tunggu rata-rata: <b>{{ $ringkasanTracer->rataTungguBulan ?? '—' }} bulan</b></div>
                <div style="font-size: 11.5px; color: #8594A6; margin-top: 8px;">Publikasi ilmiah &amp; prestasi lulusan: tidak tersedia di SIAKAD.</div>
                <a href="{{ route('akademik.tracer-study.index') }}" style="font-size: 12px; font-weight: 600; color: #1A4F8A; display: inline-block; margin-top: 8px;">Lihat rekap lengkap →</a>
            </div>
        </div>
    </div>

    {{-- Kriteria di luar cakupan --}}
    <div class="card" style="padding: 18px 20px;">
        <h3 style="font-size: 14px; font-weight: 600; margin: 0 0 10px;">Kriteria di Luar Cakupan SIAKAD</h3>
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; font-size: 12.5px; color: #5B6B7E;">
            <div>• <b>Kriteria 1 — VMTS:</b> dokumen kebijakan institusi, bukan data transaksional.</div>
            <div>• <b>Kriteria 2 — Tata Pamong &amp; Kerjasama:</b> struktur organisasi, SOP, MoU tidak dicatat di SIAKAD.</div>
            <div>• <b>Kriteria 7 — Penelitian:</b> perlu sistem manajemen riset terpisah (mis. SISTER).</div>
            <div>• <b>Kriteria 8 — Pengabdian Masyarakat:</b> tidak ada modul PkM di SIAKAD.</div>
        </div>
    </div>
@endsection
