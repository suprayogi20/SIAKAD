@extends('layouts.app')

@section('title', 'Pertanyaan EDOM')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Pertanyaan EDOM')

@section('content')
    <x-page-header kicker="Master Data · EDOM" title="Bank" em="Pertanyaan EDOM">
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Pertanyaan">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Pertanyaan
        </button>
    </x-page-header>

    <div class="card" style="padding: 16px 20px; margin-bottom: 20px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;">Semua pertanyaan aktif memakai skala jawaban 1–5 (Sangat Kurang – Sangat Baik). Mahasiswa wajib menjawab seluruh pertanyaan aktif sebelum bisa melihat Nilai &amp; Transkrip.</div>
    </div>

    @if ($pertanyaan->isEmpty())
        <div class="card" style="padding: 60px 24px; text-align: center;">
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada pertanyaan EDOM</div>
            <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Mahasiswa belum diwajibkan mengisi EDOM sampai ada minimal satu pertanyaan aktif.</p>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Pertanyaan">Tambah Pertanyaan</button>
        </div>
    @else
        <div class="card" style="overflow: hidden;">
            <table class="tbl">
                <thead><tr><th style="width: 60px;">Urutan</th><th>Pertanyaan</th><th>Jawaban Masuk</th><th>Status</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pertanyaan as $p)
                        <tr>
                            <td class="mono">{{ $p->urutan }}</td>
                            <td style="font-weight: 500; max-width: 520px;">{{ $p->teks }}</td>
                            <td class="mono">{{ $p->jawaban_count }}</td>
                            <td><span class="pill {{ $p->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="td-kanan">
                                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                    <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Pertanyaan"
                                            data-action="{{ route('master.edom-pertanyaan.update', $p) }}" data-method="PUT"
                                            data-f-teks="{{ $p->teks }}" data-f-urutan="{{ $p->urutan }}" data-f-is-aktif="{{ $p->is_aktif ? 1 : 0 }}">Ubah</button>
                                    <button class="btn-hapus" data-hapus="{{ route('master.edom-pertanyaan.destroy', $p) }}" data-nama="pertanyaan ini">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-modal-form title="Tambah Pertanyaan" :action="route('master.edom-pertanyaan.store')" lebar="560px">
        <x-textarea label="Teks Pertanyaan" name="teks" :required="true" :span="true" rows="3" placeholder="mis. Dosen menyampaikan materi dengan jelas." />
        <x-field label="Urutan" name="urutan" type="number" placeholder="otomatis bila kosong" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Pertanyaan aktif</span> — ditanyakan ke mahasiswa.</x-checkbox>
    </x-modal-form>
@endsection
