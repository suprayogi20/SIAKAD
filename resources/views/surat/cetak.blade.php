<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $dokumen->nomor }} — {{ $dokumen->namaJenis() }}</title>
    <style>
        @page { size: A4; margin: 2.5cm; }
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', serif; color: #111; font-size: 12pt; line-height: 1.5; margin: 2.5cm; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #1A4F8A; padding-bottom: 12px; margin-bottom: 24px; }
        .kop .logo { width: 64px; height: 64px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 30px; font-family: sans-serif; }
        .kop h1 { margin: 0; font-size: 18pt; }
        .kop .sub { font-size: 10.5pt; color: #333; }
        h2 { text-align: center; font-size: 13pt; text-decoration: underline; margin: 8px 0 2px; }
        .nomor { text-align: center; font-size: 11pt; margin-bottom: 22px; }
        table.data { margin: 4px 0 4px 12px; border-collapse: collapse; }
        table.data td { padding: 2px 8px; vertical-align: top; }
        .ttd { margin-top: 40px; display: flex; justify-content: space-between; align-items: flex-end; }
        .qr { text-align: center; font-size: 8.5pt; color: #555; }
        .qr svg { width: 96px; height: 96px; }
        .cetak-btn { position: fixed; top: 12px; right: 12px; padding: 10px 18px; background: #1A4F8A; color: #fff; border: none; border-radius: 8px; font: 600 13px sans-serif; cursor: pointer; }
        @media print { .cetak-btn { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <button class="cetak-btn" onclick="window.print()">Cetak / Simpan PDF</button>

    <div class="kop">
        <div class="logo">T</div>
        <div>
            <h1>UNIVERSITAS ISLAM TAZKIA</h1>
            <div class="sub">Jl. Ir. H. Djuanda No. 78, Sentul City, Bogor · baak@tazkia.ac.id</div>
        </div>
    </div>

    <h2>{{ strtoupper($dokumen->namaJenis()) }}</h2>
    <div class="nomor">Nomor: {{ $dokumen->nomor }}</div>

    <p>Yang bertanda tangan di bawah ini, Biro Administrasi Akademik Universitas Islam Tazkia, menerangkan bahwa:</p>

    <table class="data">
        <tr><td>Nama</td><td>:</td><td><strong>{{ $dokumen->mahasiswa->nama }}</strong></td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $dokumen->mahasiswa->nim }}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $dokumen->mahasiswa->programStudi->nama }} ({{ $dokumen->mahasiswa->programStudi->jenjang }})</td></tr>
        <tr><td>Angkatan</td><td>:</td><td>{{ $dokumen->mahasiswa->angkatan }}</td></tr>
    </table>

    <p>
        @switch($dokumen->jenis)
            @case('aktif_kuliah')
                adalah benar mahasiswa aktif Universitas Islam Tazkia
                @if($dokumen->periode) pada {{ ucfirst($dokumen->periode->semester) }} Tahun Akademik {{ $dokumen->periode->tahun_ajaran }} @endif
                dan terdaftar secara sah.
                @break
            @case('cuti')
                sedang menjalani cuti akademik
                @if($dokumen->periode) pada {{ ucfirst($dokumen->periode->semester) }} Tahun Akademik {{ $dokumen->periode->tahun_ajaran }} @endif
                sesuai ketentuan yang berlaku.
                @break
            @case('keterangan_lulus')
                telah dinyatakan lulus dari Universitas Islam Tazkia.
                @break
            @default
                sebagaimana keperluan: {{ $dokumen->keperluan }}.
        @endswitch
    </p>

    <p>Surat keterangan ini diterbitkan untuk keperluan <strong>{{ $dokumen->keperluan }}</strong>@if($dokumen->keterangan), dengan keterangan: {{ $dokumen->keterangan }}@endif. Demikian agar dapat dipergunakan sebagaimana mestinya.</p>

    <div class="ttd">
        <div class="qr">
            {!! \App\Support\Qr::svg(route('verifikasi', $dokumen->kode_verifikasi)) !!}
            <div>Pindai untuk verifikasi keaslian<br>Kode: {{ $dokumen->kode_verifikasi }}</div>
        </div>
        <div style="text-align: center;">
            Bogor, {{ $dokumen->diproses_pada?->translatedFormat('j F Y') ?? now()->translatedFormat('j F Y') }}<br>
            Kepala Biro Administrasi Akademik<br><br><br><br>
            <strong style="text-decoration: underline;">{{ $dokumen->pemroses?->name ?? '..............................' }}</strong>
        </div>
    </div>
</body>
</html>
