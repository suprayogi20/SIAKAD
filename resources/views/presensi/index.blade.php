@extends('layouts.app')

@section('title', 'Presensi & BAP')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Presensi & BAP')

@section('content')
    <x-page-header kicker="Pengajaran · {{ $kelas->periode->kode }}" :title="$kelas->mataKuliah->nama" em="{{ $kelas->nama }}">
        <a href="{{ route('nilai.index') }}" class="btn-secondary">← Kelas Saya</a>
        <button class="btn-primary" data-modal-open="#modal-pertemuan">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Catat Pertemuan
        </button>
    </x-page-header>

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Berita Acara Perkuliahan</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $pertemuan->count() }} / {{ $kelas->jumlah_pertemuan_rencana }} pertemuan · {{ $jumlahPeserta }} peserta</div>
        </div>
        @if ($pertemuan->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada pertemuan tercatat — klik "Catat Pertemuan" setelah kelas berlangsung.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Ke</th><th>Tanggal</th><th>Rencana (RPS)</th><th>Realisasi</th><th>Metode</th><th>Kehadiran</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pertemuan as $p)
                        <tr>
                            <td class="mono" style="font-weight: 600;">{{ $p->pertemuan_ke }}</td>
                            <td class="mono" style="font-size: 12px;">{{ $p->tanggal->format('d/m/Y') }}</td>
                            <td style="max-width: 260px; font-size: 12px; color: #5B6B7E;">{{ $rpsPerMinggu->get($p->pertemuan_ke)?->bahan_kajian ? str($rpsPerMinggu->get($p->pertemuan_ke)->bahan_kajian)->limit(80) : '— RPS belum diisi' }}</td>
                            <td style="max-width: 260px;">{{ str($p->materi)->limit(80) }}</td>
                            <td><span class="pill {{ $p->metode === 'online' ? 'pill-ok' : 'pill-info' }}">{{ ucfirst($p->metode) }}</span></td>
                            <td>
                                @if ($p->total_presensi > 0)
                                    <span class="pill {{ $p->hadir >= $p->total_presensi * 0.75 ? 'pill-ok' : 'pill-warn' }} mono">{{ $p->hadir }}/{{ $p->total_presensi }}</span>
                                @else
                                    <span class="pill pill-danger">Belum diisi</span>
                                @endif
                            </td>
                            <td class="td-kanan">
                                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                    <a href="{{ route('presensi.show', [$kelas, $p]) }}" class="btn-ubah">Isi Presensi</a>
                                    <button class="btn-hapus" data-hapus="{{ route('presensi.hapus', [$kelas, $p]) }}" data-nama="pertemuan ke-{{ $p->pertemuan_ke }}">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <x-modal-form id="modal-pertemuan" title="Catat Pertemuan" subtitle="Nomor pertemuan bertambah otomatis." :action="route('presensi.store', $kelas)" lebar="520px">
        @if ($rpsBerikutnya)
            <div class="col-penuh" style="background: #F2EFE7; border-radius: 8px; padding: 12px 14px; font-size: 12.5px; line-height: 1.5;">
                <div style="font-weight: 700; margin-bottom: 4px; color: #5B6B7E; text-transform: uppercase; font-size: 10.5px; letter-spacing: .05em;">Rencana RPS — Pertemuan {{ $pertemuanBerikutnya }}</div>
                <div>{{ $rpsBerikutnya->bahan_kajian }}</div>
                @if ($rpsBerikutnya->cpmk)<div style="margin-top: 4px; color: #5B6B7E;">CPMK: {{ $rpsBerikutnya->cpmk->kode }}</div>@endif
            </div>
        @else
            <div class="col-penuh" style="background: #FCFBF7; border: 1px dashed #E4E2DB; border-radius: 8px; padding: 12px 14px; font-size: 12px; color: #8594A6;">
                Belum ada rencana RPS untuk pertemuan {{ $pertemuanBerikutnya }} — kaprodi bisa menambahkannya di halaman Mata Kuliah.
            </div>
        @endif
        <x-field label="Tanggal" name="tanggal" type="date" :required="true" :value="now()->toDateString()" />
        <x-select label="Metode" name="metode" :required="true">
            <option value="offline">Offline / tatap muka</option>
            <option value="online">Online</option>
        </x-select>
        <x-textarea label="Materi / Bahasan (BAP)" name="materi" :required="true" placeholder="Materi yang diajarkan pada pertemuan ini…" />
    </x-modal-form>
@endsection
