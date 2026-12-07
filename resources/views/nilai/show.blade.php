@extends('layouts.app')

@section('title', 'Input Nilai')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', $kelas->mataKuliah->kode.' '.$kelas->nama)

@php $lulusGagal = $kelas->mataKuliah->metode_penilaian === 'lulus_gagal'; @endphp

@section('content')
    <x-page-header kicker="Pengajaran · {{ $kelas->periode->kode }}" :title="$kelas->mataKuliah->nama" em="{{ $kelas->nama }}">
        <a href="{{ route('nilai.index') }}" class="btn-secondary">← Kelas Saya</a>
        <a href="{{ route('akademik.mata-kuliah.rps-cetak', $kelas->mataKuliah) }}" class="btn-secondary" target="_blank">Lihat RPS</a>
        @unless ($terkunci)
            <form method="post" action="{{ route('nilai.publikasi', $kelas) }}"
                  onsubmit="return confirm('Hitung nilai akhir seluruh peserta dan publikasikan ke mahasiswa?')">
                @csrf
                <button type="submit" class="btn-primary">Hitung & Publikasikan Nilai</button>
            </form>
        @endunless
    </x-page-header>

    @if ($terkunci)
        <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">Nilai kelas ini sudah dikunci BAAK — perubahan hanya lewat berita acara perubahan nilai.</span></div>
    @endif

    @if ($kelas->mataKuliah->cpmk->isNotEmpty())
        <div class="card" style="padding: 16px 20px; margin-bottom: 20px;">
            <div style="font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #5B6B7E; margin-bottom: 10px;">CPMK Mata Kuliah Ini</div>
            <div style="display: flex; flex-direction: column; gap: 6px;">
                @foreach ($kelas->mataKuliah->cpmk as $cpmk)
                    <div style="font-size: 12.5px;"><span class="pill pill-info mono">{{ $cpmk->kode }}</span> {{ $cpmk->deskripsi }}</div>
                @endforeach
            </div>
        </div>
    @endif

    @unless ($lulusGagal)
        {{-- komponen penilaian --}}
        <div class="card" style="padding: 20px 22px; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Komponen Penilaian</h3>
                <span style="font-size: 12px; color: #5B6B7E;">Total bobot wajib 100%</span>
            </div>
            <form method="post" action="{{ route('nilai.komponen', $kelas) }}" id="form-komponen">
                @csrf
                <div id="baris-komponen" style="display: flex; flex-direction: column; gap: 10px;">
                    @forelse ($kelas->komponenNilai as $i => $komponen)
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input name="komponen[{{ $i }}][nama]" value="{{ $komponen->nama }}" class="fld" style="flex: 2;" placeholder="Nama komponen" required @if($terkunci) disabled @endif>
                            <input name="komponen[{{ $i }}][bobot]" value="{{ rtrim(rtrim(number_format($komponen->bobot, 2), '0'), '.') }}" type="number" step="0.5" min="1" max="100" class="fld" style="flex: 1;" placeholder="Bobot %" required @if($terkunci) disabled @endif>
                            <select name="komponen[{{ $i }}][cpmk_id]" class="fld" style="flex: 1.2;" @if($terkunci) disabled @endif>
                                <option value="">CPMK — tidak diukur</option>
                                @foreach ($kelas->mataKuliah->cpmk as $cpmk)
                                    <option value="{{ $cpmk->id }}" @selected($komponen->cpmk_id === $cpmk->id)>{{ $cpmk->kode }}</option>
                                @endforeach
                            </select>
                            @unless($terkunci)<button type="button" class="btn-hapus" onclick="this.parentElement.remove()">×</button>@endunless
                        </div>
                    @empty
                        @foreach ([['Tugas', 30], ['UTS', 30], ['UAS', 40]] as $i => [$nama, $bobot])
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <input name="komponen[{{ $i }}][nama]" value="{{ $nama }}" class="fld" style="flex: 2;" required>
                                <input name="komponen[{{ $i }}][bobot]" value="{{ $bobot }}" type="number" step="0.5" min="1" max="100" class="fld" style="flex: 1;" required>
                                <select name="komponen[{{ $i }}][cpmk_id]" class="fld" style="flex: 1.2;">
                                    <option value="">CPMK — tidak diukur</option>
                                    @foreach ($kelas->mataKuliah->cpmk as $cpmk)
                                        <option value="{{ $cpmk->id }}">{{ $cpmk->kode }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn-hapus" onclick="this.parentElement.remove()">×</button>
                            </div>
                        @endforeach
                    @endforelse
                </div>
                @unless ($terkunci)
                    <div style="display: flex; gap: 10px; margin-top: 14px;">
                        <button type="button" class="btn-secondary" onclick="tambahKomponen()">+ Komponen</button>
                        <button type="submit" class="btn-primary">Simpan Komponen</button>
                    </div>
                @endunless
            </form>
        </div>
    @endunless

    {{-- grid nilai --}}
    <form method="post" action="{{ route('nilai.simpan', $kelas) }}">
        @csrf
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">{{ $lulusGagal ? 'Status Kelulusan' : 'Skor per Komponen' }}</h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $peserta->count() }} peserta · skala 0–100</div>
                </div>
                @unless ($terkunci)
                    <button type="submit" class="btn-primary">Simpan Nilai</button>
                @endunless
            </div>
            @if ($peserta->isEmpty())
                <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada peserta di kelas ini.</div>
            @else
                <div style="overflow-x: auto;">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>NIM</th><th>Nama</th>
                                @if ($lulusGagal)
                                    <th>Status</th>
                                @else
                                    @foreach ($kelas->komponenNilai as $komponen)
                                        <th class="mono">{{ $komponen->nama }} ({{ rtrim(rtrim(number_format($komponen->bobot, 2), '0'), '.') }}%)</th>
                                    @endforeach
                                    <th>Nilai Akhir</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peserta as $d)
                                <tr>
                                    <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->krs->mahasiswa->nim }}</td>
                                    <td style="font-weight: 600;">{{ $d->krs->mahasiswa->nama }}</td>
                                    @if ($lulusGagal)
                                        <td>
                                            <select name="status[{{ $d->id }}]" class="fld" style="max-width: 180px;" @if($d->nilai_terkunci) disabled @endif>
                                                <option value="">— Belum —</option>
                                                <option value="lulus" @selected($d->nilai_status === 'lulus')>Lulus</option>
                                                <option value="tidak_lulus" @selected($d->nilai_status === 'tidak_lulus')>Tidak Lulus</option>
                                            </select>
                                        </td>
                                    @else
                                        @foreach ($kelas->komponenNilai as $komponen)
                                            <td>
                                                <input type="number" step="0.5" min="0" max="100"
                                                       name="nilai[{{ $d->id }}][{{ $komponen->id }}]"
                                                       value="{{ $d->nilaiKomponen->firstWhere('komponen_nilai_id', $komponen->id)?->nilai !== null ? rtrim(rtrim(number_format((float) $d->nilaiKomponen->firstWhere('komponen_nilai_id', $komponen->id)?->nilai, 2), '0'), '.') : '' }}"
                                                       class="fld mono" style="max-width: 90px; padding: 8px 10px;"
                                                       @if($d->nilai_terkunci) disabled @endif>
                                            </td>
                                        @endforeach
                                        <td>
                                            @if ($d->nilai_huruf)
                                                <span class="pill {{ $d->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }} mono">{{ $d->nilai_huruf }} · {{ rtrim(rtrim(number_format((float) $d->nilai_angka, 2), '0'), '.') }}</span>
                                            @else
                                                <span style="color: #8594A6; font-size: 12px;">—</span>
                                            @endif
                                            @if ($d->nilai_terkunci)<span class="pill pill-muted" title="Terkunci">🔒</span>@endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </form>
@endsection

@push('scripts')
<script>
const cpmkTersedia = @json($kelas->mataKuliah->cpmk->map(fn ($c) => ['id' => $c->id, 'kode' => $c->kode]));

function tambahKomponen() {
    const wadah = document.getElementById('baris-komponen');
    const indeks = Date.now();
    const opsiCpmk = cpmkTersedia.map(c => '<option value="' + c.id + '">' + c.kode + '</option>').join('');
    const baris = document.createElement('div');
    baris.style.cssText = 'display:flex;gap:10px;align-items:center;';
    baris.innerHTML = '<input name="komponen[' + indeks + '][nama]" class="fld" style="flex:2;" placeholder="Nama komponen" required>' +
        '<input name="komponen[' + indeks + '][bobot]" type="number" step="0.5" min="1" max="100" class="fld" style="flex:1;" placeholder="Bobot %" required>' +
        '<select name="komponen[' + indeks + '][cpmk_id]" class="fld" style="flex:1.2;"><option value="">CPMK — tidak diukur</option>' + opsiCpmk + '</select>' +
        '<button type="button" class="btn-hapus" onclick="this.parentElement.remove()">×</button>';
    wadah.appendChild(baris);
}
</script>
@endpush
