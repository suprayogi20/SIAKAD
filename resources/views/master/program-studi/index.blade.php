@extends('layouts.app')

@section('title', 'Program Studi')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Program Studi')

@php
    $jenjangList = ['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi', 'Sp-1'];
    $currentQuery = request()->except(['akreditasi', 'page']);
    $chipUrl = fn ($val) => route('master.program-studi.index', $val !== '' ? array_merge($currentQuery, ['akreditasi' => $val]) : $currentQuery);
    $akreditasiChips = collect(['' => 'Semua'])
        ->merge($akreditasiCounts->keys()->reject(fn ($k) => $k === 'kosong')->mapWithKeys(fn ($k) => [$k => $k])->sort())
        ->when($akreditasiCounts->has('kosong'), fn ($c) => $c->merge(['kosong' => 'Belum ada']));
@endphp

@section('content')
    <x-page-header kicker="Master Data · Kelembagaan" title="Program" em="Studi">
        <a href="{{ route('master.fakultas.index') }}" class="btn-secondary">Kelola Fakultas</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Program Studi">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Prodi
        </button>
    </x-page-header>

    {{-- KPI --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px;">
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Total Program Studi</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalProdi }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">prodi</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $fakultas->count() }} fakultas aktif</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Akreditasi Unggul</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalUnggul }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">prodi</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $totalProdi ? round($totalUnggul / $totalProdi * 100) : 0 }}%; background: #2B8759;"></span></div>
            <div style="font-size: 12px; color: #2B8759; font-weight: 500;">{{ $totalProdi ? round($totalUnggul / $totalProdi * 100) : 0 }}% dari total prodi</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Belum Terakreditasi</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $totalBelumAkreditasi }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">prodi</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $totalProdi ? round($totalBelumAkreditasi / $totalProdi * 100) : 0 }}%; background: #F47920;"></span></div>
            <div style="font-size: 12px; color: {{ $totalBelumAkreditasi ? '#DD650F' : '#2B8759' }}; font-weight: 500;">{{ $totalBelumAkreditasi ? 'Perlu dilengkapi' : 'Semua sudah terisi' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Total Mahasiswa</div>
            <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ number_format($totalMahasiswaSemua) }}<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">mhs</span></div>
            <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: 100%; background: #1A4F8A;"></span></div>
            <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Seluruh program studi</div>
        </div>
    </div>

    {{-- ALERT akreditasi belum lengkap --}}
    @if ($totalBelumAkreditasi > 0)
        <div style="display: flex; align-items: center; gap: 14px; background: #FEF7EE; border: 1px solid #F6DFC4; border-radius: 12px; padding: 15px 18px; margin-bottom: 20px;">
            <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #FEF1E6; color: #DD650F; display: grid; place-items: center;">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg>
            </span>
            <div style="flex: 1;">
                <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 2px;">{{ $totalBelumAkreditasi }} program studi belum memiliki data akreditasi</div>
                <div style="font-size: 12.5px; color: #7A6A55;">Lengkapi peringkat dan masa berlaku akreditasi agar pelaporan PDDIKTI dan borang akreditasi akurat.</div>
            </div>
            <a href="{{ $chipUrl('kosong') }}" style="flex: none; padding: 9px 15px; border-radius: 8px; font-size: 12.5px; font-weight: 600; background: #fff; border: 1px solid #E4C9A6; color: #A5651A;">Tampilkan →</a>
        </div>
    @endif

    <x-tabel title="Daftar Program Studi" :paginator="$programStudi">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 250px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama, kode PDDIKTI…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; color: #0E1F33; min-width: 0;">
            </div>
            <select name="fakultas_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; color: #0E1F33; cursor: pointer; max-width: 210px;">
                <option value="">Semua Fakultas</option>
                @foreach ($fakultas as $f)
                    <option value="{{ $f->id }}" @selected(request('fakultas_id') == $f->id)>{{ $f->nama }}</option>
                @endforeach
            </select>
            <select name="jenjang" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; color: #0E1F33; cursor: pointer;">
                <option value="">Semua Jenjang</option>
                @foreach ($jenjangList as $j)
                    <option value="{{ $j }}" @selected(request('jenjang') === $j)>{{ $j }}</option>
                @endforeach
            </select>
        </x-slot:filter>

        <x-slot:head>
            <th>Kode PDDIKTI</th><th>Program Studi</th><th>Fakultas</th><th>Akreditasi</th><th class="th-kanan">Mahasiswa</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($programStudi as $p)
            @php
                $kaprodi = $kaprodiPerProdi->get($p->id);
                $kurikulumAktif = $kurikulumAktifPerProdi->get($p->id);
                $warnaAkr = ['Unggul' => 'pill-ok', 'Baik Sekali' => 'pill-info', 'Baik' => 'pill-info', 'Proses' => 'pill-warn'][$p->akreditasi] ?? 'pill-muted';
            @endphp
            <tr>
                <td class="mono" style="color: #5B6B7E; font-size: 12px;">{{ $p->kode_pddikti }}</td>
                <td>
                    <div style="display: flex; align-items: center; gap: 11px;">
                        <span class="pill pill-info mono">{{ $p->jenjang }}</span>
                        <div style="min-width: 0;">
                            <div style="font-weight: 600; font-size: 13.5px;">{{ $p->nama }}</div>
                            <div style="font-size: 11.5px; color: #8594A6;">{{ $p->gelar_lulusan ?? '—' }} · {{ $kurikulumAktif ? 'K-'.$kurikulumAktif->tahun_mulai : 'Belum ada kurikulum' }} · {{ $kaprodi?->name ?? 'Kaprodi belum ditentukan' }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ $p->fakultas->nama }}</td>
                <td>
                    @if ($p->akreditasi)
                        <div style="display: flex; flex-direction: column; gap: 3px;">
                            <span class="pill {{ $warnaAkr }}">{{ $p->akreditasi }}</span>
                            <span class="mono" style="font-size: 10.5px; color: #8594A6;">{{ $p->akreditasi_berlaku_sampai ? 's.d. '.$p->akreditasi_berlaku_sampai->format('d/m/Y') : '' }}</span>
                        </div>
                    @else
                        <span class="pill pill-muted">Belum ada</span>
                    @endif
                </td>
                <td class="mono td-kanan" style="font-weight: 600;">{{ number_format($p->mahasiswa_count) }}</td>
                <td><span class="pill {{ $p->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button data-modal-open="#drawer-{{ $p->id }}" style="font-size: 12px; font-weight: 600; color: #5B6B7E; background: #F2EFE7; border: none; padding: 6px 11px; border-radius: 6px; cursor: pointer;">Detail</button>
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Program Studi"
                                data-action="{{ route('master.program-studi.update', $p) }}" data-method="PUT"
                                data-f-fakultas-id="{{ $p->fakultas_id }}" data-f-kode-pddikti="{{ $p->kode_pddikti }}"
                                data-f-nama="{{ $p->nama }}" data-f-nama-en="{{ $p->nama_en }}" data-f-jenjang="{{ $p->jenjang }}"
                                data-f-akreditasi="{{ $p->akreditasi }}" data-f-akreditasi-berlaku-sampai="{{ $p->akreditasi_berlaku_sampai?->format('Y-m-d') }}"
                                data-f-gelar-lulusan="{{ $p->gelar_lulusan }}" data-f-visi="{{ $p->visi }}" data-f-is-aktif="{{ $p->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.program-studi.destroy', $p) }}" data-nama="{{ $p->nama }}{{ $p->mahasiswa_count ? ' ('.$p->mahasiswa_count.' mahasiswa aktif)' : '' }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Program Studi">Tambah Prodi</button>
        </x-slot:kosong>
    </x-tabel>

    {{-- chip filter akreditasi --}}
    <div style="display: flex; align-items: center; gap: 7px; flex-wrap: wrap; margin-top: 14px;">
        <span style="font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8594A6; margin-right: 2px;">Akreditasi</span>
        @foreach ($akreditasiChips as $val => $label)
            @php $aktifChip = (string) $akreditasiChip === (string) $val || (! $akreditasiChip && $val === ''); @endphp
            <a href="{{ $chipUrl($val) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; text-decoration: none; {{ $aktifChip ? 'background:#1A4F8A;color:#fff;' : 'background:#fff;border:1px solid #E4E2DB;color:#5B6B7E;' }}">
                {{ $label }} <span style="opacity:.75;">{{ $val === '' ? $totalProdi : ($akreditasiCounts[$val] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    {{-- Detail drawers — satu per baris, ditoggle lewat tombol Detail --}}
    @foreach ($programStudi as $p)
        @php
            $kaprodi = $kaprodiPerProdi->get($p->id);
            $kurikulumAktif = $kurikulumAktifPerProdi->get($p->id);
            $dosenTetap = $p->dosen_tetap_count;
            $rasio = $dosenTetap > 0 ? '1 : '.max(1, round($p->mahasiswa_aktif_count / $dosenTetap)) : '—';
            $angkatanList = ($angkatanPerProdi->get($p->id) ?? collect())->sortByDesc('angkatan')->take(5);
            $angkatanMax = $angkatanList->max('jumlah') ?: 1;
        @endphp
        <div id="drawer-{{ $p->id }}" class="modal-backdrop" style="justify-content: flex-end; padding: 0; align-items: stretch;">
            <div class="modal-card" style="max-width: 460px; width: 100%; border-radius: 0; height: 100vh; overflow-y: auto; display: flex; flex-direction: column;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 22px 24px; background: #fff; border-bottom: 1px solid #E4E2DB; position: sticky; top: 0;">
                    <div>
                        <div style="font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #F47920; margin-bottom: 4px;">Detail Program Studi</div>
                        <h3 style="font-size: 19px; font-weight: 600; letter-spacing: -.02em; margin: 0 0 3px;">{{ $p->nama }}</h3>
                        <div class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $p->kode_pddikti }} · {{ $p->jenjang }}{{ $p->gelar_lulusan ? ' · '.$p->gelar_lulusan : '' }}</div>
                    </div>
                    <button type="button" data-modal-close style="flex: none; width: 32px; height: 32px; border-radius: 8px; border: 1px solid #EEECE4; background: #fff; color: #5B6B7E; cursor: pointer; font-size: 17px;">×</button>
                </div>
                <div style="padding: 20px 24px; flex: 1;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Mahasiswa Aktif</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ number_format($p->mahasiswa_aktif_count) }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Dosen Tetap</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $dosenTetap }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Rasio Dosen</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $rasio }}</div>
                        </div>
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 14px 16px;">
                            <div style="font-size: 11.5px; color: #5B6B7E; margin-bottom: 6px;">Kurikulum Aktif</div>
                            <div style="font-size: 19px; font-weight: 600; letter-spacing: -.01em;">{{ $kurikulumAktif ? 'K-'.$kurikulumAktif->tahun_mulai : '—' }}</div>
                        </div>
                    </div>
                    <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; overflow: hidden; margin-bottom: 18px;">
                        <div style="padding: 14px 16px; border-bottom: 1px solid #EEECE4; font-size: 14px; font-weight: 600;">Informasi Kelembagaan</div>
                        @foreach ([
                            ['Fakultas', $p->fakultas->nama],
                            ['Jenjang / Gelar', $p->jenjang.' · '.($p->gelar_lulusan ?? '—')],
                            ['Ketua Program Studi', $kaprodi?->name ?? 'Belum ditentukan'],
                            ['Akreditasi', ($p->akreditasi ?? 'Belum ada data').($p->akreditasi_berlaku_sampai ? ' (s.d. '.$p->akreditasi_berlaku_sampai->format('d/m/Y').')' : '')],
                            ['Status', $p->is_aktif ? 'Aktif' : 'Nonaktif'],
                        ] as [$k, $v])
                            <div style="display: flex; justify-content: space-between; gap: 14px; padding: 11px 16px; border-bottom: 1px solid #F5F3EC; font-size: 12.5px;">
                                <span style="color: #5B6B7E;">{{ $k }}</span><span style="font-weight: 500; text-align: right;">{{ $v }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($p->visi)
                        <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                            <div style="font-size: 14px; font-weight: 600; margin-bottom: 8px;">Visi Program Studi</div>
                            <p style="margin: 0; font-size: 12.5px; color: #5B6B7E; line-height: 1.6;">{{ $p->visi }}</p>
                        </div>
                    @endif
                    <div style="background: #fff; border: 1px solid #E4E2DB; border-radius: 10px; padding: 16px;">
                        <div style="font-size: 14px; font-weight: 600; margin-bottom: 12px;">Sebaran Mahasiswa per Angkatan</div>
                        @forelse ($angkatanList as $a)
                            <div style="margin-bottom: 11px;">
                                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px;"><span class="mono" style="font-weight: 500;">{{ $a->angkatan }}</span><span class="mono" style="color: #5B6B7E;">{{ $a->jumlah }} mhs</span></div>
                                <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 3px; width: {{ round($a->jumlah / $angkatanMax * 100) }}%; background: #1A4F8A;"></span></div>
                            </div>
                        @empty
                            <div style="color: #8594A6; font-size: 12.5px;">Belum ada mahasiswa terdaftar.</div>
                        @endforelse
                    </div>
                </div>
                <div style="display: flex; gap: 10px; padding: 16px 24px; background: #fff; border-top: 1px solid #E4E2DB; position: sticky; bottom: 0;">
                    <button type="button" data-modal-close class="btn-secondary" style="flex: 1;">Tutup</button>
                    <button type="button" data-form="#modal-form" data-judul="Ubah Program Studi"
                            data-action="{{ route('master.program-studi.update', $p) }}" data-method="PUT"
                            data-f-fakultas-id="{{ $p->fakultas_id }}" data-f-kode-pddikti="{{ $p->kode_pddikti }}"
                            data-f-nama="{{ $p->nama }}" data-f-nama-en="{{ $p->nama_en }}" data-f-jenjang="{{ $p->jenjang }}"
                            data-f-akreditasi="{{ $p->akreditasi }}" data-f-akreditasi-berlaku-sampai="{{ $p->akreditasi_berlaku_sampai?->format('Y-m-d') }}"
                            data-f-gelar-lulusan="{{ $p->gelar_lulusan }}" data-f-visi="{{ $p->visi }}" data-f-is-aktif="{{ $p->is_aktif ? 1 : 0 }}"
                            class="btn-primary" style="flex: 1;">Ubah Data</button>
                </div>
            </div>
        </div>
    @endforeach

    <x-modal-form title="Tambah Program Studi" subtitle="Kode PDDIKTI wajib sesuai data di forlap." :action="route('master.program-studi.store')">
        <x-select label="Fakultas" name="fakultas_id" :required="true">
            <option value="">— Pilih fakultas —</option>
            @foreach ($fakultas as $f)
                <option value="{{ $f->id }}" @selected(old('fakultas_id') == $f->id)>{{ $f->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Kode PDDIKTI" name="kode_pddikti" :required="true" placeholder="mis. 61201" />
        <x-field label="Nama Program Studi" name="nama" :required="true" :span="true" />
        <x-field label="Nama (Inggris)" name="nama_en" :span="true" />
        <x-select label="Jenjang" name="jenjang" :required="true">
            @foreach ($jenjangList as $j)
                <option value="{{ $j }}" @selected(old('jenjang', 'S1') === $j)>{{ $j }}</option>
            @endforeach
        </x-select>
        <x-field label="Gelar Lulusan" name="gelar_lulusan" placeholder="mis. S.E." />
        <x-field label="Akreditasi" name="akreditasi" placeholder="mis. Unggul / Baik Sekali" />
        <x-field label="Akreditasi Berlaku s.d." name="akreditasi_berlaku_sampai" type="date" />
        <x-textarea label="Visi Singkat Program Studi" name="visi" :span="true" rows="3" placeholder="Ringkasan visi program studi" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Program studi aktif</span> — dapat menerima mahasiswa baru dan membuka kelas.</x-checkbox>
    </x-modal-form>
@endsection
