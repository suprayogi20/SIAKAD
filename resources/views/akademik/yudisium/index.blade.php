@extends('layouts.app')

@section('title', 'Yudisium & Wisuda')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Yudisium & Wisuda')

@section('content')
    <x-page-header kicker="Akademik · Kelulusan" title="Yudisium &" em="Wisuda" />

    {{-- kandidat --}}
    <div class="card" style="overflow: hidden; margin-bottom: 22px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kandidat Yudisium</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Mahasiswa dengan tugas akhir selesai — sistem memeriksa SKS, IPK, tanggungan, dan status</div>
        </div>
        @if ($kandidat->isEmpty())
            <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada kandidat saat ini.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Mahasiswa</th><th>Prodi</th><th>Syarat Kelulusan</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($kandidat as $k)
                        <tr>
                            <td>
                                <div style="font-weight: 600;">{{ $k->mahasiswa->nama }}</div>
                                <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $k->mahasiswa->nim }}</div>
                            </td>
                            <td>{{ $k->mahasiswa->programStudi->nama }}</td>
                            <td>
                                @foreach ($k->cek['syarat'] as $syarat)
                                    <div style="display: flex; align-items: center; gap: 7px; font-size: 12.5px; padding: 1px 0;">
                                        <span style="color: {{ $syarat['terpenuhi'] ? '#2B8759' : '#C0392B' }}; font-weight: 700;">{{ $syarat['terpenuhi'] ? '✓' : '✗' }}</span>
                                        <span>{{ $syarat['label'] }}</span>
                                        <span class="mono" style="color: #8594A6; font-size: 11.5px;">{{ $syarat['keterangan'] }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="td-kanan">
                                @if ($k->cek['layak'])
                                    <form method="post" action="{{ route('akademik.yudisium.usulkan', $k->mahasiswa) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary" style="padding: 8px 14px; font-size: 12.5px;">Usulkan Yudisium</button>
                                    </form>
                                @else
                                    <span class="pill pill-danger">Belum layak</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- daftar yudisium --}}
    <x-tabel title="Daftar Yudisium" :paginator="$daftarYudisium">
        <x-slot:head>
            <th>Mahasiswa</th><th>IPK</th><th>SKS</th><th>Predikat</th><th>SK / Tanggal</th><th>Wisuda / Ijazah</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($daftarYudisium as $y)
            <tr>
                <td>
                    <div style="font-weight: 600;">{{ $y->mahasiswa->nama }}</div>
                    <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $y->mahasiswa->nim }} · {{ $y->mahasiswa->programStudi->nama }}</div>
                </td>
                <td class="mono" style="font-weight: 600;">{{ number_format($y->ipk_final, 2) }}</td>
                <td class="mono">{{ $y->total_sks }}</td>
                <td><span class="pill {{ $y->predikat === 'Dengan Pujian' ? 'pill-warn' : 'pill-info' }}">{{ $y->predikat }}</span></td>
                <td style="font-size: 12px;">
                    @if ($y->status === 'ditetapkan')
                        <div class="mono">{{ $y->nomor_sk }}</div>
                        <div class="mono" style="color: #8594A6;">{{ $y->tanggal_yudisium->format('d/m/Y') }}</div>
                    @else
                        <span class="pill pill-warn">Diusulkan</span>
                    @endif
                </td>
                <td style="font-size: 12px;">
                    @if ($y->tanggal_wisuda)
                        <div class="mono">{{ $y->tanggal_wisuda->format('d/m/Y') }}</div>
                        <div class="mono" style="color: #8594A6;">{{ $y->nomor_ijazah ?? 'PIN belum diisi' }}</div>
                    @else
                        <span style="color: #8594A6;">—</span>
                    @endif
                </td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        @if ($y->status === 'diusulkan')
                            <button class="btn-ubah" data-form="#modal-tetapkan" data-judul="Tetapkan Yudisium — {{ $y->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.yudisium.tetapkan', $y) }}" data-method="PATCH">Tetapkan SK</button>
                        @else
                            <button class="btn-ubah" style="background: #FEF1E6; color: #DD650F;" data-form="#modal-wisuda" data-judul="Wisuda & Ijazah — {{ $y->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.yudisium.wisuda', $y) }}" data-method="PATCH"
                                    data-f-tanggal-wisuda="{{ $y->tanggal_wisuda?->format('Y-m-d') }}" data-f-nomor-ijazah="{{ $y->nomor_ijazah }}">Wisuda/Ijazah</button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-tabel>

    <x-modal-form id="modal-tetapkan" title="Tetapkan Yudisium" subtitle="Status mahasiswa otomatis menjadi lulus." :action="'#'" lebar="460px">
        <x-field label="Nomor SK Yudisium" name="nomor_sk" :required="true" placeholder="mis. SK/YUD/001/2026" :span="true" />
        <x-field label="Tanggal Yudisium" name="tanggal_yudisium" type="date" :required="true" :span="true" />
    </x-modal-form>

    <x-modal-form id="modal-wisuda" title="Wisuda & Ijazah" subtitle="Nomor ijazah memakai PIN (Penomoran Ijazah Nasional)." :action="'#'" lebar="460px">
        <x-field label="Tanggal Wisuda" name="tanggal_wisuda" type="date" :required="true" :span="true" />
        <x-field label="Nomor Ijazah (PIN)" name="nomor_ijazah" placeholder="Opsional — bisa diisi kemudian" :span="true" />
    </x-modal-form>
@endsection
