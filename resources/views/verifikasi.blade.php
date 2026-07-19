@extends('layouts.base')

@section('title', 'Verifikasi Surat')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px;">
    <div style="width: 100%; max-width: 460px; background: #fff; border: 1px solid #E4E2DB; border-radius: 14px; padding: 36px; text-align: center;">
        <div style="display: inline-flex; align-items: center; gap: 10px; margin-bottom: 24px;">
            <span style="width: 40px; height: 40px; border-radius: 9px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 16px;">T</span>
            <span style="font-weight: 700;">SIAKAD Universitas Islam Tazkia</span>
        </div>

        @if ($dokumen)
            <div style="width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; background: #E6F3EC; color: #2B8759; display: grid; place-items: center;">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
            </div>
            <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 6px; color: #1F6E48;">Surat Terverifikasi</h1>
            <p style="margin: 0 0 22px; color: #5B6B7E; font-size: 14px;">Dokumen ini asli dan diterbitkan resmi oleh BAAK.</p>

            <div style="text-align: left; background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 10px; padding: 16px 18px; font-size: 13.5px;">
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">Nomor</span><span class="mono" style="font-weight: 600;">{{ $dokumen->nomor }}</span></div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">Jenis</span><span style="font-weight: 600;">{{ $dokumen->namaJenis() }}</span></div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">Nama</span><span style="font-weight: 600;">{{ $dokumen->mahasiswa->nama }}</span></div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">NIM</span><span class="mono">{{ $dokumen->mahasiswa->nim }}</span></div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">Program Studi</span><span style="font-weight: 600;">{{ $dokumen->mahasiswa->programStudi->nama }}</span></div>
                <div style="display: flex; justify-content: space-between; padding: 4px 0;"><span style="color: #5B6B7E;">Diterbitkan</span><span>{{ $dokumen->diproses_pada?->translatedFormat('j F Y') }}</span></div>
            </div>
        @else
            <div style="width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; background: #FCE7E4; color: #C0392B; display: grid; place-items: center;">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </div>
            <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 6px; color: #C0392B;">Surat Tidak Ditemukan</h1>
            <p style="margin: 0; color: #5B6B7E; font-size: 14px;">Kode verifikasi <span class="mono" style="font-weight: 600;">{{ $kode }}</span> tidak cocok dengan dokumen resmi mana pun. Waspadai pemalsuan.</p>
        @endif
    </div>
</div>
@endsection
