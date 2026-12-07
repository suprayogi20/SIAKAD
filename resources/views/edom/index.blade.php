@extends('layouts.app')

@section('title', 'Evaluasi Dosen (EDOM)')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'EDOM')

@php $labelSkor = [1 => 'Sangat Kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik']; @endphp

@section('content')
    <x-page-header kicker="Akademik · Wajib diisi" title="Evaluasi" em="Dosen (EDOM)" />

    <div class="card" style="padding: 16px 20px; margin-bottom: 20px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;">Isi evaluasi untuk setiap kelas yang Anda ambil sebelum bisa melihat Nilai &amp; Transkrip. Jawaban Anda <b>anonim</b> — dosen tidak akan tahu siapa yang mengisi.</div>
    </div>

    @forelse ($belumPerPeriode as $grup)
        <div class="card" style="overflow: hidden; margin-bottom: 20px;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">{{ ucfirst($grup->periode->semester) }} {{ $grup->periode->tahun_ajaran }}</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $grup->kelas->count() }} kelas belum dievaluasi</div>
            </div>
            <div style="padding: 4px 20px 20px; display: flex; flex-direction: column; gap: 16px;">
                @foreach ($grup->kelas as $detail)
                    @php $kelas = $detail->kelasKuliah; @endphp
                    <form method="post" action="{{ route('edom.store', $detail) }}" style="border: 1px solid #E4E2DB; border-radius: 10px; padding: 16px;">
                        @csrf
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 14px; font-weight: 600;">{{ $kelas->mataKuliah->nama }} <span class="mono" style="font-size: 11px; color: #8594A6; font-weight: 500;">{{ $kelas->nama }}</span></div>
                            <div style="font-size: 12px; color: #5B6B7E;">Dosen: {{ $kelas->dosen->map(fn ($kd) => $kd->dosen->nama)->implode(', ') ?: '—' }}</div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            @foreach ($pertanyaan as $p)
                                <div>
                                    <div style="font-size: 13px; margin-bottom: 6px;">{{ $p->teks }}</div>
                                    <div style="display: flex; gap: 6px;">
                                        @foreach ($labelSkor as $nilai => $label)
                                            <label style="flex: 1; text-align: center; border: 1px solid #E4E2DB; border-radius: 8px; padding: 8px 4px; cursor: pointer; font-size: 11px; color: #5B6B7E;" title="{{ $label }}">
                                                <input type="radio" name="skor[{{ $p->id }}]" value="{{ $nilai }}" required style="display: block; margin: 0 auto 4px; accent-color: #1A4F8A;">
                                                {{ $nilai }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            <div>
                                <label class="lbl" for="komentar-{{ $detail->id }}">Komentar (opsional)</label>
                                <textarea id="komentar-{{ $detail->id }}" name="komentar" rows="2" class="fld" placeholder="Masukan untuk dosen…"></textarea>
                            </div>
                            <button type="submit" class="btn-primary" style="align-self: flex-start;">Kirim Evaluasi</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">Semua evaluasi sudah lengkap.</div>
    @endforelse
@endsection
