@php $hariLabel = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu']; @endphp

@if ($jadwalPerHari->isEmpty())
    <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">
        {{ $pesanKosong }}
    </div>
@else
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px;">
        @foreach ($jadwalPerHari as $hari => $daftar)
            <div class="card" style="overflow: hidden;">
                <div style="padding: 14px 18px; border-bottom: 1px solid #EEECE4; display: flex; align-items: center; justify-content: space-between;">
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">{{ $hariLabel[$hari] }}</h3>
                    <span class="pill pill-info mono">{{ $daftar->count() }} kelas</span>
                </div>
                <div style="padding: 8px 18px 14px;">
                    @foreach ($daftar as $r)
                        <div style="display: flex; gap: 14px; align-items: center; padding: 12px 0; border-top: 1px solid #EEECE4;">
                            <div class="mono" style="width: 52px; flex: none; font-size: 12px; color: #5B6B7E; line-height: 1.4;">
                                <span style="display: block; color: #0E1F33; font-weight: 500; font-size: 13px;">{{ substr($r->jadwal->jam_mulai, 0, 5) }}</span>{{ substr($r->jadwal->jam_selesai, 0, 5) }}
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 2px;">{{ $r->kelas->mataKuliah->nama }}</div>
                                <div style="font-size: 12px; color: #5B6B7E;">
                                    Kelas {{ $r->kelas->nama }}
                                    @if ($r->kelas->relationLoaded('dosen') && $r->kelas->dosen->isNotEmpty())
                                        · {{ $r->kelas->dosen->map(fn ($kd) => $kd->dosen->nama)->implode(', ') }}
                                    @endif
                                    @isset($tampilkanProdi)
                                        · {{ $r->kelas->programStudi->nama }} · {{ $r->kelas->jumlah_peserta }} mhs
                                    @endisset
                                </div>
                            </div>
                            <span class="pill {{ $r->jadwal->ruang ? 'pill-info' : 'pill-ok' }} mono">{{ $r->jadwal->ruang?->kode ?? 'Online' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
