@extends('layouts.app')

@section('title', 'Fakultas')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Fakultas')

@php
    $rasioKeseluruhan = $totalDosenSemua ? round($totalMhsSemua / $totalDosenSemua) : 0;
    $avgProdi = $totalFakultas ? round($totalProdiSemua / $totalFakultas, 1) : 0;
@endphp

@push('styles')
    <style>
        .fakultas-layout { display: grid; grid-template-columns: 1fr; gap: 16px; align-items: start; }
        @media (min-width: 1680px) {
            .fakultas-layout { grid-template-columns: 1.9fr 1fr; }
        }
    </style>
@endpush

@section('content')
    <x-page-header kicker="Master Data · Kelembagaan" title="Data" em="Fakultas">
        <a href="{{ route('master.program-studi.index') }}" class="btn-secondary">Program Studi →</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Fakultas">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Fakultas
        </button>
    </x-page-header>

    {{-- KPI --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Total Fakultas</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalFakultas }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">unit</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Unit kelembagaan aktif</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Program Studi</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalProdiSemua }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">prodi</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Rerata {{ $avgProdi }} per fakultas</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Dosen Tetap</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalDosenSemua }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">orang</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Rasio keseluruhan 1 : {{ $rasioKeseluruhan }}</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Mahasiswa Aktif</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ number_format($totalMhsSemua) }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">mhs</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Seluruh fakultas</div>
        </div>
    </div>

    <div class="fakultas-layout">
        <x-tabel title="Daftar Fakultas" :paginator="$fakultasList">
            <x-slot:filter>
                <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 250px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    <input name="cari" value="{{ request('cari') }}" placeholder="Cari fakultas, kode, dekan…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; color: #0E1F33; min-width: 0;">
                </div>
                <select name="status" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; color: #0E1F33; cursor: pointer;">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </x-slot:filter>

            <x-slot:head>
                <th>Kode</th><th>Nama Fakultas</th><th class="th-kanan">Prodi</th><th class="th-kanan">Dosen</th><th class="th-kanan">Mahasiswa</th><th>Status</th><th class="th-kanan">Aksi</th>
            </x-slot:head>
            @foreach ($fakultasList as $f)
                @php
                    $dekan = $dekanPerFakultas->get($f->id);
                    $sharePersen = $totalMhsSemua ? round($f->mahasiswa_aktif_count / $totalMhsSemua * 100) : 0;
                @endphp
                <tr>
                    <td class="mono" style="color: #5B6B7E; font-size: 12px;">{{ $f->kode }}</td>
                    <td>
                        <div style="font-weight: 600; font-size: 13.5px;">{{ $f->nama }}</div>
                        <div style="font-size: 11.5px; color: #8594A6;">Dekan: {{ $dekan?->name ?? 'Belum ditentukan' }}{{ $f->tahun_berdiri ? ' · Sejak '.$f->tahun_berdiri : '' }}</div>
                    </td>
                    <td class="mono td-kanan">{{ $f->program_studi_count }}</td>
                    <td class="mono td-kanan">{{ $f->dosen_tetap_count }}</td>
                    <td class="td-kanan">
                        <div class="mono" style="font-weight: 600;">{{ number_format($f->mahasiswa_aktif_count) }}</div>
                        <div style="font-size: 10.5px; color: #8594A6;">{{ $sharePersen }}% dari total</div>
                    </td>
                    <td><span class="pill {{ $f->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $f->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="td-kanan">
                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                            <button data-modal-open="#drawer-{{ $f->id }}" style="font-size: 12px; font-weight: 600; color: #5B6B7E; background: #F2EFE7; border: none; padding: 6px 11px; border-radius: 6px; cursor: pointer;">Detail</button>
                            <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Fakultas"
                                    data-action="{{ route('master.fakultas.update', $f) }}" data-method="PUT"
                                    data-f-kode="{{ $f->kode }}" data-f-nama="{{ $f->nama }}" data-f-nama-en="{{ $f->nama_en }}"
                                    data-f-tahun-berdiri="{{ $f->tahun_berdiri }}" data-f-email="{{ $f->email }}"
                                    data-f-gedung="{{ $f->gedung }}" data-f-keterangan="{{ $f->keterangan }}"
                                    data-f-is-aktif="{{ $f->is_aktif ? 1 : 0 }}">Ubah</button>
                            <button class="btn-hapus" data-hapus="{{ route('master.fakultas.destroy', $f) }}" data-nama="{{ $f->nama }}{{ $f->program_studi_count ? ' ('.$f->program_studi_count.' prodi, '.$f->mahasiswa_aktif_count.' mahasiswa)' : '' }}">Hapus</button>
                        </div>
                    </td>
                </tr>
            @endforeach
            <x-slot:kosong>
                <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Fakultas">Tambah Fakultas</button>
            </x-slot:kosong>
        </x-tabel>

        <div class="card" style="padding: 20px;">
            <div style="font-size: 15px; font-weight: 600; margin-bottom: 2px;">Komposisi Mahasiswa</div>
            <div style="font-size: 12px; color: #8594A6; margin-bottom: 16px;">Distribusi per fakultas</div>
            @foreach ($komposisi as $c)
                <div style="margin-bottom: 13px;">
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px; gap: 8px;">
                        <span style="font-weight: 500;">{{ $c->kode }} — {{ $c->nama }}</span>
                        <span class="mono" style="color: #5B6B7E; flex: none;">{{ number_format($c->mhs_count) }} · {{ $c->share_persen }}%</span>
                    </div>
                    <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 3px; width: {{ $c->share_persen }}%; background: {{ $c->warna }};"></span></div>
                </div>
            @endforeach
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; padding-top: 16px; border-top: 1px solid #EEECE4;">
                <div>
                    <div style="font-size: 11px; color: #8594A6; margin-bottom: 4px;">Rerata prodi / fakultas</div>
                    <div style="font-size: 16px; font-weight: 600;">{{ $avgProdi }}</div>
                </div>
                <div>
                    <div style="font-size: 11px; color: #8594A6; margin-bottom: 4px;">Rasio dosen : mhs</div>
                    <div style="font-size: 16px; font-weight: 600;">1 : {{ $rasioKeseluruhan }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail drawers — satu per baris, ditoggle lewat tombol Detail --}}
    @foreach ($fakultasList as $f)
        @php
            $dekan = $dekanPerFakultas->get($f->id);
            $dosenTetap = $f->dosen_tetap_count;
            $rasio = $dosenTetap > 0 ? '1 : '.max(1, round($f->mahasiswa_aktif_count / $dosenTetap)) : '—';
            $prodiFakultas = $prodiPerFakultas->get($f->id) ?? collect();
            $warnaAkr = ['Unggul' => 'pill-ok', 'Baik Sekali' => 'pill-info', 'Baik' => 'pill-info', 'Proses' => 'pill-warn'];
        @endphp
        <div id="drawer-{{ $f->id }}" class="modal-backdrop" style="justify-content: flex-end; padding: 0; align-items: stretch;">
            <div class="modal-card" style="max-width: 460px; width: 100%; border-radius: 0; height: 100vh; overflow-y: auto; display: flex; flex-direction: column;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 22px 24px; background: #fff; border-bottom: 1px solid #E4E2DB; position: sticky; top: 0;">
                    <div>
                        <div style="font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #F47920; margin-bottom: 4px;">Detail Fakultas</div>
                        <h3 style="font-size: 19px; font-weight: 600; letter-spacing: -.02em; margin: 0 0 3px;">{{ $f->nama }}</h3>
                        <div class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $f->kode }}{{ $f->tahun_berdiri ? ' · Berdiri '.$f->tahun_berdiri : '' }}</div>
                    </div>
                    <button type="button" data-modal-close style="flex: none; width: 32px; height: 32px; border-radius: 8px; border: 1px solid #EEECE4; background: #fff; color: #5B6B7E; cursor: pointer; font-size: 17px;">×</button>
                </div>
                <div style="padding: 20px 24px; flex: 1;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Program Studi</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $f->program_studi_count }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Dosen Tetap</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $dosenTetap }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Mahasiswa Aktif</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ number_format($f->mahasiswa_aktif_count) }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Rasio Dosen</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $rasio }}</div>
                        </div>
                    </div>
                    <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; overflow: hidden; margin-bottom: 18px;">
                        <div style="padding: 14px 16px; border-bottom: 1px solid #EEECE4; font-size: 14px; font-weight: 600;">Informasi Kelembagaan</div>
                        @foreach ([
                            ['Dekan', $dekan?->name ?? 'Belum ditentukan'],
                            ['Email Fakultas', $f->email ?? '—'],
                            ['Gedung Utama', $f->gedung ?? '—'],
                            ['Status', $f->is_aktif ? 'Aktif' : 'Nonaktif'],
                        ] as [$k, $v])
                            <div style="display: flex; justify-content: space-between; gap: 14px; padding: 11px 16px; border-bottom: 1px solid #F5F3EC; font-size: 12.5px;">
                                <span style="color: #5B6B7E;">{{ $k }}</span><span style="font-weight: 500; text-align: right;">{{ $v }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($f->keterangan)
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                            <div style="font-size: 14px; font-weight: 600; margin-bottom: 8px;">Keterangan</div>
                            <p style="margin: 0; font-size: 12.5px; color: #5B6B7E; line-height: 1.6;">{{ $f->keterangan }}</p>
                        </div>
                    @endif
                    <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; overflow: hidden;">
                        <div style="padding: 14px 16px; border-bottom: 1px solid #EEECE4; font-size: 14px; font-weight: 600;">Program Studi di Fakultas Ini</div>
                        @forelse ($prodiFakultas as $p)
                            <div style="display: flex; align-items: center; gap: 11px; padding: 11px 16px; border-bottom: 1px solid #F5F3EC;">
                                <span class="pill pill-info mono">{{ $p->jenjang }}</span>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-weight: 600; font-size: 12.5px;">{{ $p->nama }}</div>
                                    <div style="font-size: 11px; color: #8594A6;">{{ $p->kode_pddikti }} · {{ number_format($p->mahasiswa_count) }} mhs</div>
                                </div>
                                @if ($p->akreditasi)
                                    <span class="pill {{ $warnaAkr[$p->akreditasi] ?? 'pill-muted' }}">{{ $p->akreditasi }}</span>
                                @else
                                    <span class="pill pill-muted">Belum ada</span>
                                @endif
                            </div>
                        @empty
                            <div style="padding: 16px; color: #8594A6; font-size: 12.5px;">Belum ada program studi.</div>
                        @endforelse
                    </div>
                </div>
                <div style="display: flex; gap: 10px; padding: 16px 24px; background: #fff; border-top: 1px solid #E4E2DB; position: sticky; bottom: 0;">
                    <button type="button" data-modal-close class="btn-secondary" style="flex: 1;">Tutup</button>
                    <button type="button" data-form="#modal-form" data-judul="Ubah Fakultas"
                            data-action="{{ route('master.fakultas.update', $f) }}" data-method="PUT"
                            data-f-kode="{{ $f->kode }}" data-f-nama="{{ $f->nama }}" data-f-nama-en="{{ $f->nama_en }}"
                            data-f-tahun-berdiri="{{ $f->tahun_berdiri }}" data-f-email="{{ $f->email }}"
                            data-f-gedung="{{ $f->gedung }}" data-f-keterangan="{{ $f->keterangan }}"
                            data-f-is-aktif="{{ $f->is_aktif ? 1 : 0 }}"
                            class="btn-primary" style="flex: 1;">Ubah Data</button>
                </div>
            </div>
        </div>
    @endforeach

    <x-modal-form title="Tambah Fakultas" subtitle="Lengkapi data fakultas di bawah ini." :action="route('master.fakultas.store')">
        <x-field label="Nama Fakultas" name="nama" :required="true" :span="true" placeholder="mis. Fakultas Ekonomi dan Bisnis Syariah" />
        <x-field label="Kode Fakultas" name="kode" :required="true" placeholder="mis. FEBS" />
        <x-field label="Tahun Berdiri" name="tahun_berdiri" type="number" placeholder="mis. 2015" />
        <x-field label="Email Fakultas" name="email" type="email" :span="true" placeholder="mis. febs@tazkia.ac.id" />
        <x-field label="Gedung Utama" name="gedung" :span="true" placeholder="mis. Gedung B" />
        <x-textarea label="Keterangan Singkat" name="keterangan" :span="true" rows="3" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Fakultas aktif</span></x-checkbox>
    </x-modal-form>
@endsection
