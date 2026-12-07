@extends('layouts.app')

@section('title', 'Mata Kuliah')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Mata Kuliah')

@section('content')
    <x-page-header kicker="Akademik · Kurikulum" title="Mata" em="Kuliah">
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Mata Kuliah">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Mata Kuliah
        </button>
    </x-page-header>

    @if ($kurikulum->isEmpty())
        <div class="card" style="padding: 60px 24px; text-align: center;">
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada kurikulum aktif</div>
            <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Tambahkan kurikulum terlebih dahulu sebelum mengelola mata kuliah.</p>
            <a href="{{ route('akademik.kurikulum.index') }}" class="btn-primary">Kelola Kurikulum</a>
        </div>
    @else
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Daftar Mata Kuliah</h3>
                <form method="get" style="display: flex; gap: 8px; align-items: center; flex: 1; min-width: 240px; max-width: 520px; justify-content: flex-end;">
                    <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 260px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                        <input name="cari" value="{{ request('cari') }}" placeholder="Cari kode / nama MK…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
                    </div>
                    <select name="kurikulum_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                        @foreach ($kurikulum as $k)
                            <option value="{{ $k->id }}" @selected($kurikulumId === $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($mataKuliahPerSemester->isEmpty())
                <div style="padding: 60px 24px; text-align: center;">
                    <div style="width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; background: #F2EFE7; display: grid; place-items: center; color: #8594A6;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    </div>
                    <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Tidak ada data yang cocok</div>
                    <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Coba ubah kata kunci pencarian, atau tambahkan mata kuliah baru.</p>
                    <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Mata Kuliah">Tambah Mata Kuliah</button>
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table class="tbl">
                        <thead><tr>
                            <th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Smt</th><th>Jenis</th><th>Prasyarat</th><th class="th-kanan">Aksi</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($mataKuliahPerSemester as $semester => $daftar)
                                <tr>
                                    <td colspan="7" style="padding: 9px 20px; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #5B6B7E; background: #FCFBF7;">
                                        {{ $semester ? 'Semester '.$semester : 'Tanpa Semester' }}
                                        <span class="pill pill-muted mono" style="margin-left: 6px; text-transform: none; letter-spacing: normal;">{{ $daftar->count() }} MK</span>
                                    </td>
                                </tr>
                                @foreach ($daftar as $mk)
                                    <tr>
                                        <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $mk->kode }}</td>
                                        <td>
                                            <div style="font-weight: 600; font-size: 13.5px;">{{ $mk->nama }}</div>
                                            <div style="font-size: 11.5px; color: #8594A6;">{{ $mk->kurikulum->programStudi->nama }} · {{ $mk->kurikulum->kode }}</div>
                                        </td>
                                        <td class="mono">{{ $mk->sks_total }}</td>
                                        <td class="mono">{{ $mk->semester_paket ?? '—' }}</td>
                                        <td><span class="pill {{ $mk->jenis === 'wajib' ? 'pill-info' : 'pill-warn' }}">{{ str_replace('_', ' ', ucfirst($mk->jenis)) }}</span></td>
                                        <td style="font-size: 12px; color: #5B6B7E;">
                                            @forelse ($mk->prasyarat as $pra)
                                                <span class="pill pill-muted mono" style="margin: 1px;">{{ $pra->kode }}@if($pra->pivot->nilai_minimal) ≥{{ $pra->pivot->nilai_minimal }}@endif</span>
                                            @empty — @endforelse
                                        </td>
                                        <td class="td-kanan">
                                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                                <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Mata Kuliah"
                                                        data-action="{{ route('akademik.mata-kuliah.update', $mk) }}" data-method="PUT"
                                                        data-f-kurikulum-id="{{ $mk->kurikulum_id }}" data-f-kode="{{ $mk->kode }}" data-f-nama="{{ $mk->nama }}"
                                                        data-f-nama-en="{{ $mk->nama_en }}" data-f-sks-total="{{ $mk->sks_total }}" data-f-sks-tatap-muka="{{ $mk->sks_tatap_muka }}"
                                                        data-f-sks-praktikum="{{ $mk->sks_praktikum }}" data-f-sks-praktik-lapangan="{{ $mk->sks_praktik_lapangan }}"
                                                        data-f-sks-simulasi="{{ $mk->sks_simulasi }}" data-f-semester-paket="{{ $mk->semester_paket }}"
                                                        data-f-jenis="{{ $mk->jenis }}" data-f-metode-penilaian="{{ $mk->metode_penilaian }}" data-f-is-aktif="{{ $mk->is_aktif ? 1 : 0 }}">Ubah</button>
                                                <a href="{{ route('akademik.mata-kuliah.obe', $mk) }}" class="btn-secondary" style="padding: 6px 10px; font-size: 12px;">CPMK &amp; RPS</a>
                                                <button class="btn-hapus" data-hapus="{{ route('akademik.mata-kuliah.destroy', $mk) }}" data-nama="{{ $mk->kode }} {{ $mk->nama }}">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <x-modal-form title="Tambah Mata Kuliah" subtitle="Rincian SKS harus berjumlah sama dengan SKS total (atribut PDDIKTI)." :action="route('akademik.mata-kuliah.store')">
        <x-select label="Kurikulum" name="kurikulum_id" :required="true" :span="true">
            @foreach ($kurikulum as $k)
                <option value="{{ $k->id }}" @selected(old('kurikulum_id', $kurikulumId) == $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
            @endforeach
        </x-select>
        <x-field label="Kode MK" name="kode" :required="true" placeholder="mis. EKO101" />
        <x-field label="Semester Paket" name="semester_paket" type="number" placeholder="1–14" />
        <x-field label="Nama Mata Kuliah" name="nama" :required="true" :span="true" />
        <x-field label="Nama (Inggris)" name="nama_en" :span="true" />
        <x-field label="SKS Total" name="sks_total" type="number" :required="true" value="3" />
        <x-field label="SKS Tatap Muka" name="sks_tatap_muka" type="number" value="3" />
        <x-field label="SKS Praktikum" name="sks_praktikum" type="number" value="0" />
        <x-field label="SKS Praktik Lapangan" name="sks_praktik_lapangan" type="number" value="0" />
        <x-select label="Jenis" name="jenis" :required="true">
            @foreach (['wajib' => 'Wajib', 'pilihan' => 'Pilihan', 'wajib_peminatan' => 'Wajib Peminatan', 'tugas_akhir' => 'Tugas Akhir'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('jenis', 'wajib') === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-select label="Metode Penilaian" name="metode_penilaian" :required="true">
            <option value="huruf" @selected(old('metode_penilaian', 'huruf') === 'huruf')>Nilai Huruf (A–E)</option>
            <option value="lulus_gagal" @selected(old('metode_penilaian') === 'lulus_gagal')>Lulus / Tidak Lulus</option>
        </x-select>
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Mata kuliah aktif</span> — dapat ditawarkan.</x-checkbox>
    </x-modal-form>
@endsection
