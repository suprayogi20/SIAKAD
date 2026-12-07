@extends('layouts.app')

@section('title', 'CPMK & RPS — '.$mataKuliah->kode)
@section('crumb-mid', 'Mata Kuliah')
@section('crumb-now', $mataKuliah->kode)

@section('content')
    <x-page-header kicker="Akademik · {{ $mataKuliah->kurikulum->programStudi->nama }} · {{ $mataKuliah->kode }}" title="{{ $mataKuliah->nama }}" em="">
        <a href="{{ route('akademik.mata-kuliah.index', ['kurikulum_id' => $mataKuliah->kurikulum_id]) }}" class="btn-secondary">← Kembali ke Mata Kuliah</a>
    </x-page-header>

    {{-- CPMK --}}
    <div class="card" style="overflow: hidden; margin-bottom: 22px;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">CPMK — Capaian Pembelajaran Mata Kuliah</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Turunan CPL yang dibebankan ke mata kuliah ini</div>
            </div>
            <button class="btn-primary" data-form="#modal-cpmk" data-judul="Tambah CPMK">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah CPMK
            </button>
        </div>

        @if ($mataKuliah->cpmk->isEmpty())
            <div style="padding: 50px 24px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada CPMK untuk mata kuliah ini.</div>
        @else
            <div style="overflow-x: auto;">
                <table class="tbl">
                    <thead><tr><th>Kode</th><th>Deskripsi</th><th>Dipetakan ke CPL</th><th class="th-kanan">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($mataKuliah->cpmk as $cpmk)
                            <tr>
                                <td class="mono" style="font-size: 12px; color: #5B6B7E; vertical-align: top;">{{ $cpmk->kode }}</td>
                                <td style="max-width: 360px; vertical-align: top;">{{ $cpmk->deskripsi }}</td>
                                <td style="max-width: 280px;">
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 8px;">
                                        @forelse ($cpmk->cpl as $c)
                                            <span class="pill pill-info mono" style="display: inline-flex; align-items: center; gap: 5px;">
                                                {{ $c->kode }} · {{ rtrim(rtrim(number_format((float) $c->pivot->bobot, 1), '0'), '.') }}%
                                                <button type="button" class="btn-hapus" style="padding: 0; border: none; background: none; font-size: 11px;"
                                                        data-hapus="{{ route('akademik.cpmk.cpl.hapus', [$mataKuliah, $cpmk, $c]) }}" data-nama="pemetaan {{ $cpmk->kode }} → {{ $c->kode }}">×</button>
                                            </span>
                                        @empty
                                            <span style="font-size: 12px; color: #8594A6;">Belum dipetakan</span>
                                        @endforelse
                                    </div>
                                    @if ($cpl->isNotEmpty())
                                        <button class="btn-secondary" style="padding: 5px 10px; font-size: 11.5px;" data-form="#modal-peta"
                                                data-judul="Petakan {{ $cpmk->kode }} ke CPL" data-action="{{ route('akademik.cpmk.cpl.tambah', [$mataKuliah, $cpmk]) }}" data-method="POST">+ Petakan ke CPL</button>
                                    @endif
                                </td>
                                <td class="td-kanan" style="vertical-align: top;">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                        <button class="btn-ubah" data-form="#modal-cpmk" data-judul="Ubah CPMK"
                                                data-action="{{ route('akademik.cpmk.update', [$mataKuliah, $cpmk]) }}" data-method="PUT"
                                                data-f-kode="{{ $cpmk->kode }}" data-f-deskripsi="{{ $cpmk->deskripsi }}">Ubah</button>
                                        <button class="btn-hapus" data-hapus="{{ route('akademik.cpmk.destroy', [$mataKuliah, $cpmk]) }}" data-nama="CPMK {{ $cpmk->kode }}">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- RPS --}}
    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">RPS — Rencana Pembelajaran Semester</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Rencana per pertemuan, terhubung ke CPMK</div>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('akademik.mata-kuliah.rps-cetak', $mataKuliah) }}" class="btn-secondary" target="_blank">Cetak RPS</a>
                <button class="btn-primary" data-form="#modal-rps" data-judul="Tambah Pertemuan">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Pertemuan
                </button>
            </div>
        </div>

        @if ($mataKuliah->rps->isEmpty())
            <div style="padding: 50px 24px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada rencana pertemuan untuk mata kuliah ini.</div>
        @else
            <div style="overflow-x: auto;">
                <table class="tbl">
                    <thead><tr><th>Mgg</th><th>CPMK</th><th>Bahan Kajian</th><th>Metode</th><th>Bobot</th><th class="th-kanan">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($mataKuliah->rps as $r)
                            <tr>
                                <td class="mono">{{ $r->pertemuan_ke }}</td>
                                <td class="mono" style="color: #5B6B7E;">{{ $r->cpmk?->kode ?? '—' }}</td>
                                <td style="max-width: 320px;">{{ $r->bahan_kajian }}</td>
                                <td style="font-size: 12.5px; color: #5B6B7E;">{{ $r->metode_pembelajaran ?? '—' }}</td>
                                <td class="mono">{{ $r->bobot_penilaian !== null ? rtrim(rtrim(number_format((float) $r->bobot_penilaian, 1), '0'), '.').'%' : '—' }}</td>
                                <td class="td-kanan">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                        <button class="btn-ubah" data-form="#modal-rps" data-judul="Ubah Pertemuan {{ $r->pertemuan_ke }}"
                                                data-action="{{ route('akademik.rps.update', [$mataKuliah, $r]) }}" data-method="PUT"
                                                data-f-pertemuan-ke="{{ $r->pertemuan_ke }}" data-f-cpmk-id="{{ $r->cpmk_id }}"
                                                data-f-bahan-kajian="{{ $r->bahan_kajian }}" data-f-metode-pembelajaran="{{ $r->metode_pembelajaran }}"
                                                data-f-pengalaman-belajar="{{ $r->pengalaman_belajar }}" data-f-indikator-penilaian="{{ $r->indikator_penilaian }}"
                                                data-f-bobot-penilaian="{{ $r->bobot_penilaian }}" data-f-referensi="{{ $r->referensi }}">Ubah</button>
                                        <button class="btn-hapus" data-hapus="{{ route('akademik.rps.destroy', [$mataKuliah, $r]) }}" data-nama="pertemuan {{ $r->pertemuan_ke }}">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-modal-form id="modal-cpmk" title="Tambah CPMK" :action="route('akademik.cpmk.store', $mataKuliah)">
        <x-field label="Kode" name="kode" :required="true" placeholder="mis. CPMK1" />
        <x-textarea label="Deskripsi" name="deskripsi" :required="true" :span="true" rows="3" />
    </x-modal-form>

    <x-modal-form id="modal-peta" title="Petakan ke CPL" :action="url()->current()" lebar="480px">
        <x-select label="CPL" name="cpl_id" :required="true" :span="true">
            <option value="">— Pilih CPL —</option>
            @foreach ($cpl as $c)
                <option value="{{ $c->id }}">{{ $c->kode }} — {{ \Illuminate\Support\Str::limit($c->deskripsi, 60) }}</option>
            @endforeach
        </x-select>
        <x-field label="Bobot Kontribusi (%)" name="bobot" type="number" :required="true" :span="true" placeholder="mis. 50" />
    </x-modal-form>

    <x-modal-form id="modal-rps" title="Tambah Pertemuan" :action="route('akademik.rps.store', $mataKuliah)" lebar="640px">
        <x-field label="Pertemuan Ke" name="pertemuan_ke" type="number" :required="true" placeholder="1–16" />
        <x-select label="CPMK Terkait" name="cpmk_id">
            <option value="">— Tidak spesifik —</option>
            @foreach ($mataKuliah->cpmk as $cpmk)
                <option value="{{ $cpmk->id }}">{{ $cpmk->kode }}</option>
            @endforeach
        </x-select>
        <x-textarea label="Bahan Kajian" name="bahan_kajian" :required="true" :span="true" rows="2" />
        <x-field label="Metode Pembelajaran" name="metode_pembelajaran" placeholder="mis. Ceramah, diskusi, studi kasus" />
        <x-field label="Bobot Penilaian (%)" name="bobot_penilaian" type="number" placeholder="opsional" />
        <x-textarea label="Pengalaman Belajar" name="pengalaman_belajar" :span="true" rows="2" />
        <x-textarea label="Indikator Penilaian" name="indikator_penilaian" :span="true" rows="2" />
        <x-field label="Referensi" name="referensi" :span="true" placeholder="opsional" />
    </x-modal-form>
@endsection
