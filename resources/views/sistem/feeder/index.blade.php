@extends('layouts.app')

@section('title', 'Sinkronisasi Feeder')
@section('crumb-mid', 'PDDIKTI')
@section('crumb-now', 'Sinkronisasi Feeder')

@section('content')
    <x-page-header kicker="PDDIKTI · Pelaporan" title="Sinkronisasi" em="Neo Feeder" />

    {{-- status koneksi --}}
    <div class="card" style="padding: 16px 20px; margin-bottom: 22px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
        <span style="flex: none; width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: {{ $koneksiOk ? ($driver === 'mock' ? '#FEF1E6' : '#E6F3EC') : '#FCE7E4' }}; color: {{ $koneksiOk ? ($driver === 'mock' ? '#DD650F' : '#2B8759') : '#C0392B' }};">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
        </span>
        <div style="flex: 1; min-width: 200px;">
            <div style="font-weight: 600;">{{ $statusKoneksi }}</div>
            <div style="font-size: 12px; color: #5B6B7E;">Driver: <span class="mono">{{ $driver }}</span>
                @if ($driver === 'mock') — isi FEEDER_URL/USERNAME/PASSWORD di .env lalu set FEEDER_DRIVER=http untuk terhubung ke Feeder sungguhan.@endif
            </div>
        </div>
        <span class="pill {{ $koneksiOk ? ($driver === 'mock' ? 'pill-warn' : 'pill-ok') : 'pill-danger' }}">{{ $driver === 'mock' ? 'Simulasi' : ($koneksiOk ? 'Terhubung' : 'Gagal') }}</span>
        <form method="get">
            <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                @foreach ($periode as $p)
                    <option value="{{ $p->id }}" @selected($periodeId == $p->id)>{{ $p->kode }} {{ $p->is_aktif ? '· aktif' : '' }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- kartu entitas --}}
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 22px;">
        @foreach ($entitas as $kunci => $label)
            @php [$lokal, $tersinkron] = $progres[$kunci]; @endphp
            <div class="card" style="padding: 16px 18px;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px;">
                    <div style="font-weight: 600; font-size: 13.5px;">{{ $label }}</div>
                    <span class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $tersinkron !== null ? "{$tersinkron}/{$lokal}" : "{$lokal} baris" }}</span>
                </div>
                @if ($tersinkron !== null)
                    <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden; margin-bottom: 12px;">
                        <span style="display: block; height: 100%; width: {{ $lokal ? round($tersinkron / $lokal * 100) : 0 }}%; background: {{ $tersinkron >= $lokal && $lokal > 0 ? '#2B8759' : '#F47920' }}; border-radius: 2px;"></span>
                    </div>
                @else
                    <div style="height: 4px; margin-bottom: 12px;"></div>
                @endif
                <form method="post" action="{{ route('feeder.sinkron') }}">
                    @csrf
                    <input type="hidden" name="entitas" value="{{ $kunci }}">
                    <input type="hidden" name="periode_id" value="{{ $periodeId }}">
                    <button type="submit" class="btn-secondary" style="width: 100%; padding: 9px;">Sinkronkan →</button>
                </form>
            </div>
        @endforeach
    </div>

    {{-- log --}}
    <x-tabel title="Log Sinkronisasi" sub="Terbaru di atas" :paginator="$log">
        <x-slot:filter>
            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #5B6B7E; cursor: pointer;">
                <input type="checkbox" name="hanya_gagal" value="1" onchange="this.form.submit()" @checked(request('hanya_gagal')) style="accent-color: #C0392B;">
                Hanya yang gagal
            </label>
        </x-slot:filter>
        <x-slot:head>
            <th>Waktu</th><th>Entitas</th><th>Aksi</th><th>Record</th><th>Status</th><th>Pesan</th><th>Oleh</th>
        </x-slot:head>
        @foreach ($log as $baris)
            <tr>
                <td class="mono" style="font-size: 11.5px; color: #5B6B7E;">{{ $baris->created_at->format('d/m H:i:s') }}</td>
                <td class="mono" style="font-size: 12px;">{{ $baris->entitas }}</td>
                <td><span class="pill pill-info">{{ $baris->aksi }}</span></td>
                <td class="mono" style="font-size: 12px;">{{ $baris->label ?? '#'.$baris->record_id }}</td>
                <td><span class="pill {{ $baris->sukses ? 'pill-ok' : 'pill-danger' }}">{{ $baris->sukses ? 'Sukses' : 'Gagal' }}</span></td>
                <td style="font-size: 12.5px; color: {{ $baris->sukses ? '#5B6B7E' : '#C0392B' }}; max-width: 320px;">{{ $baris->pesan ?? '—' }}</td>
                <td style="font-size: 12.5px;">{{ $baris->user?->name ?? '—' }}</td>
            </tr>
        @endforeach
    </x-tabel>
@endsection
