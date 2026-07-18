@extends('layouts.app')

@section('title', 'Impor Mahasiswa')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Impor Mahasiswa')

@section('content')
    <x-page-header kicker="Akademik · Kemahasiswaan" title="Impor Data" em="Mahasiswa">
        <a href="{{ route('akademik.mahasiswa.impor.template') }}" class="btn-secondary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg> Unduh Template CSV
        </a>
    </x-page-header>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
        <div class="card" style="padding: 22px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 16px;">Unggah Berkas</h3>
            <form method="post" action="{{ route('akademik.mahasiswa.impor.store') }}" enctype="multipart/form-data">
                @csrf
                <label id="area-unggah" style="display: block; border: 2px dashed #D8D3C6; border-radius: 12px; padding: 32px 20px; text-align: center; cursor: pointer; background: #FCFBF7;">
                    <input type="file" name="berkas" accept=".csv,.txt" required style="display: none;"
                           onchange="document.getElementById('nama-berkas').textContent = this.files[0]?.name ?? ''; document.getElementById('info-berkas').style.display = this.files.length ? 'flex' : 'none';">
                    <div style="width: 50px; height: 50px; margin: 0 auto 14px; border-radius: 12px; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                    </div>
                    <div style="font-size: 14px; font-weight: 600; margin-bottom: 5px;">Klik untuk <span style="color: #1A4F8A;">pilih berkas</span></div>
                    <div style="font-size: 12px; color: #8594A6;">Format .csv sesuai template · maksimal 10 MB</div>
                </label>
                @error('berkas')<p class="err">{{ $message }}</p>@enderror
                <div id="info-berkas" style="display: none; align-items: center; gap: 12px; margin-top: 14px; padding: 12px 14px; border: 1px solid #EEECE4; border-radius: 10px;">
                    <span class="mono" style="flex: none; width: 34px; height: 34px; border-radius: 8px; background: #E6F3EC; color: #2B8759; display: grid; place-items: center; font-weight: 600; font-size: 10px;">CSV</span>
                    <div style="flex: 1; min-width: 0;"><div id="nama-berkas" style="font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"></div><div style="font-size: 11.5px; color: #8594A6;">Siap diproses</div></div>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 14px; padding: 13px;">Proses Impor</button>
            </form>
        </div>
        <div class="card" style="padding: 22px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 14px;">Petunjuk</h3>
            <ol style="margin: 0; padding-left: 18px; color: #0E1F33; font-size: 13px; line-height: 1.95;">
                <li>Unduh template CSV dan isi sesuai kolom yang tersedia.</li>
                <li>Kolom wajib: <b>nama</b>, <b>jenis_kelamin</b>, <b>tanggal_lahir</b>, <b>nama_ibu</b>, <b>kode_prodi</b>, <b>kode_kurikulum</b>, <b>angkatan</b>, <b>tanggal_masuk</b>.</li>
                <li>Kosongkan kolom <b>nim</b> agar NIM dibuat otomatis oleh sistem.</li>
                <li>Gunakan format tanggal <b>YYYY-MM-DD</b>; kode prodi = kode PDDIKTI.</li>
                <li>Akun login dibuat otomatis (username = NIM, password = tanggal lahir ddmmyyyy).</li>
                <li>Baris yang gagal tidak menghentikan baris lain — tinjau hasilnya di panel bawah.</li>
            </ol>
        </div>
    </div>

    @if (session('hasil_impor'))
        @php $hasil = session('hasil_impor'); @endphp
        <div class="card" style="padding: 22px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Hasil Impor</h3>
                <span class="mono" style="font-size: 12px; color: #8594A6;">{{ now()->translatedFormat('j M Y, H.i') }} WIB</span>
            </div>
            <div style="display: flex; gap: 14px; margin-bottom: {{ count($hasil['gagal']) ? '20px' : '0' }};">
                <div style="flex: 1; display: flex; align-items: center; gap: 14px; padding: 15px 18px; border: 1px solid #CDE9D6; background: #F1FAF4; border-radius: 10px;">
                    <span style="flex: none; width: 40px; height: 40px; border-radius: 10px; background: #E6F3EC; color: #2B8759; display: grid; place-items: center;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12l5 5L20 7"/></svg></span>
                    <div><div style="font-size: 26px; font-weight: 600; line-height: 1; color: #2B8759;">{{ $hasil['berhasil'] }}</div><div style="font-size: 12px; color: #4A7C60; margin-top: 3px;">Baris berhasil diimpor</div></div>
                </div>
                <div style="flex: 1; display: flex; align-items: center; gap: 14px; padding: 15px 18px; border: 1px solid #F0CFC9; background: #FCF2F0; border-radius: 10px;">
                    <span style="flex: none; width: 40px; height: 40px; border-radius: 10px; background: #FCE7E4; color: #C0392B; display: grid; place-items: center;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg></span>
                    <div><div style="font-size: 26px; font-weight: 600; line-height: 1; color: #C0392B;">{{ count($hasil['gagal']) }}</div><div style="font-size: 12px; color: #A5493E; margin-top: 3px;">Baris gagal diproses</div></div>
                </div>
            </div>
            @if (count($hasil['gagal']))
                <div style="font-size: 13px; font-weight: 600; margin-bottom: 10px;">Rincian Kesalahan</div>
                <div style="border: 1px solid #EEECE4; border-radius: 10px; overflow: hidden;">
                    <table class="tbl">
                        <thead><tr>
                            <th style="background: #FCF2F0; color: #A5493E; width: 90px;">Baris</th>
                            <th style="background: #FCF2F0; color: #A5493E;">Pesan Kesalahan</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($hasil['gagal'] as $g)
                                <tr>
                                    <td class="mono">Baris {{ $g['baris'] }}</td>
                                    <td style="color: #5B6B7E;">{{ implode(' ', $g['pesan']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
