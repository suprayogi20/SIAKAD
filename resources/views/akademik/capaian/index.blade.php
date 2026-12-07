@extends('layouts.app')

@section('title', 'Ketercapaian CPL')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Ketercapaian CPL')

@php
    $labelDomain = [
        'sikap' => 'Sikap (S)', 'pengetahuan' => 'Pengetahuan (P)',
        'keterampilan_umum' => 'Keterampilan Umum (KU)', 'keterampilan_khusus' => 'Keterampilan Khusus (KK)',
    ];
    $warnaSkor = fn ($skor) => $skor === null ? '#8594A6' : ($skor >= $target ? '#2B8759' : ($skor >= $target - 15 ? '#F47920' : '#C0392B'));
    $terukur = $capaian->filter(fn ($c) => $c->skor !== null);
    $rataRata = $terukur->isNotEmpty() ? round($terukur->avg('skor'), 1) : null;
    $tercapaiCount = $terukur->filter(fn ($c) => $c->skor >= $target)->count();
@endphp

@section('content')
    <x-page-header kicker="Akademik · OBE" title="Ketercapaian" em="CPL">
    </x-page-header>

    @if ($kurikulum->isEmpty())
        <div class="card" style="padding: 60px 24px; text-align: center;">
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada kurikulum aktif</div>
            <p style="margin: 0 auto; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Tambahkan kurikulum, CPL, dan CPMK terlebih dahulu.</p>
        </div>
    @else
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Ketercapaian per CPL</h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Rata-rata tertimbang skor CPMK yang menyumbang ke tiap CPL</div>
                </div>
                <form method="get" style="display: flex; gap: 8px; align-items: center;">
                    <select name="kurikulum_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                        @foreach ($kurikulum as $k)
                            <option value="{{ $k->id }}" @selected($kurikulumId === $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
                        @endforeach
                    </select>
                    <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                        <option value="">Semua Periode</option>
                        @foreach ($periode as $p)
                            <option value="{{ $p->id }}" @selected((string) $periodeId === (string) $p->id)>{{ $p->kode }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($capaian->isEmpty())
                <div style="padding: 60px 24px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada CPL untuk kurikulum ini.</div>
            @else
                <div style="padding: 16px 20px; border-bottom: 1px solid #EEECE4; display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap;">
                    <span style="font-size: 12px; color: #5B6B7E; font-weight: 500;">Rata-rata ketercapaian seluruh CPL:</span>
                    <span style="font-size: 20px; font-weight: 700; color: {{ $warnaSkor($rataRata) }};">{{ $rataRata !== null ? $rataRata.'%' : '—' }}</span>
                    <span style="font-size: 11.5px; color: #8594A6;">({{ $terukur->count() }} dari {{ $capaian->count() }} CPL punya data nilai · {{ $tercapaiCount }} tercapai target)</span>
                    <span class="pill pill-info mono" style="margin-left: auto;">Target {{ rtrim(rtrim(number_format($target, 1), '0'), '.') }}%</span>
                </div>
                <div style="padding: 8px 20px 20px; display: flex; flex-direction: column; gap: 18px;">
                    @foreach ($capaian->groupBy(fn ($c) => $c->cpl->domain) as $domain => $daftar)
                        <div>
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #5B6B7E; margin-bottom: 10px;">{{ $labelDomain[$domain] ?? ucfirst($domain) }}</div>
                            <div style="display: flex; flex-direction: column; gap: 12px;">
                                @foreach ($daftar as $c)
                                    <div>
                                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px; margin-bottom: 5px;">
                                            <span style="font-size: 13px;"><span class="mono" style="color: #5B6B7E;">{{ $c->cpl->kode }}</span> — {{ \Illuminate\Support\Str::limit($c->cpl->deskripsi, 90) }}</span>
                                            <span style="display: flex; align-items: center; gap: 8px; white-space: nowrap;">
                                                @if ($c->skor !== null)
                                                    <span class="pill {{ $c->skor >= $target ? 'pill-ok' : 'pill-warn' }}">{{ $c->skor >= $target ? 'Tercapai' : 'Belum Tercapai' }}</span>
                                                @endif
                                                <span class="mono" style="font-size: 13px; font-weight: 700; color: {{ $warnaSkor($c->skor) }};">{{ $c->skor !== null ? $c->skor.'%' : 'Belum ada data' }}</span>
                                            </span>
                                        </div>
                                        <div style="position: relative; height: 7px; border-radius: 4px; background: #EEECE4; overflow: visible;">
                                            <span style="display: block; height: 100%; border-radius: 4px; width: {{ $c->skor ?? 0 }}%; background: {{ $warnaSkor($c->skor) }}; overflow: hidden;"></span>
                                            <span title="Target {{ $target }}%" style="position: absolute; top: -2px; left: {{ min(100, $target) }}%; width: 2px; height: 11px; background: #0E1F33; opacity: .5;"></span>
                                        </div>
                                        <div style="font-size: 11px; color: #8594A6; margin-top: 3px;">{{ $c->jumlahCpmk }} CPMK terpetakan</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
@endsection
