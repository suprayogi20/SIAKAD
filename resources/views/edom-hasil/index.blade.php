@extends('layouts.app')

@section('title', 'Hasil EDOM')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Hasil EDOM')

@php $warnaSkor = fn ($skor) => $skor === null ? '#8594A6' : ($skor >= 4 ? '#2B8759' : ($skor >= 3 ? '#F47920' : '#C0392B')); @endphp

@section('content')
    <x-page-header kicker="Pengajaran · Anonim" title="Hasil" em="Evaluasi Dosen">
        <form method="get">
            <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                @foreach ($periode as $p)
                    <option value="{{ $p->id }}" @selected((string) $periodeId === (string) $p->id)>{{ $p->kode }}</option>
                @endforeach
            </select>
        </form>
    </x-page-header>

    <div class="card" style="padding: 14px 20px; margin-bottom: 20px; background: #EAF0F7; font-size: 12.5px; line-height: 1.6;">
        Hasil di bawah ini anonim — identitas mahasiswa yang mengisi tidak ditampilkan, hanya rata-rata skor dan komentar bebas nama.
    </div>

    @forelse ($kelas as $k)
        <div class="card" style="overflow: hidden; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">{{ $k->kelas->mataKuliah->nama }} <span class="mono" style="font-size: 11px; color: #8594A6; font-weight: 500;">{{ $k->kelas->nama }}</span></h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $k->hasil->jumlahResponden }} dari {{ $k->hasil->totalPeserta }} mahasiswa mengisi</div>
                </div>
                @if ($k->hasil->rataKeseluruhan !== null)
                    <span class="mono" style="font-size: 20px; font-weight: 700; color: {{ $warnaSkor($k->hasil->rataKeseluruhan) }};">{{ number_format($k->hasil->rataKeseluruhan, 2) }}</span>
                @endif
            </div>

            @if ($k->hasil->jumlahResponden === 0)
                <div style="padding: 30px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada mahasiswa yang mengisi evaluasi untuk kelas ini.</div>
            @else
                <div style="padding: 16px 20px; display: flex; flex-direction: column; gap: 12px;">
                    @foreach ($k->hasil->rataPerPertanyaan as $r)
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12.5px; margin-bottom: 5px;">
                                <span>{{ $r->pertanyaan->teks }}</span>
                                <span class="mono" style="font-weight: 700; color: {{ $warnaSkor($r->rata) }}; white-space: nowrap;">{{ $r->rata !== null ? number_format($r->rata, 2) : '—' }}</span>
                            </div>
                            <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden;">
                                <span style="display: block; height: 100%; border-radius: 3px; width: {{ $r->rata ? $r->rata / 5 * 100 : 0 }}%; background: {{ $warnaSkor($r->rata) }};"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($k->hasil->komentar->isNotEmpty())
                    <div style="padding: 4px 20px 18px;">
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #5B6B7E; margin-bottom: 8px;">Komentar Mahasiswa</div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            @foreach ($k->hasil->komentar as $c)
                                <div style="background: #FCFBF7; border: 1px solid #EEECE4; border-radius: 8px; padding: 10px 12px; font-size: 12.5px; line-height: 1.5;">"{{ $c }}"</div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    @empty
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">Belum ada kelas yang Anda ampu pada periode ini.</div>
    @endforelse
@endsection
