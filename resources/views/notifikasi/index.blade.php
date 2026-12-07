@extends('layouts.app')

@section('title', 'Notifikasi')
@section('crumb-mid', 'Portal')
@section('crumb-now', 'Notifikasi')

@section('content')
    <x-page-header kicker="Portal · Riwayat" title="Semua" em="Notifikasi">
        @if ($notifikasiList->contains(fn ($n) => $n->read_at === null))
            <form method="post" action="{{ route('notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="btn-secondary">Tandai Semua Dibaca</button>
            </form>
        @endif
    </x-page-header>

    @if ($notifikasiList->isEmpty())
        <div class="card" style="padding: 60px 24px; text-align: center;">
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Belum ada notifikasi</div>
            <p style="margin: 0 auto; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Pengingat KRS, tagihan, nilai terbit, dan pengumuman akan muncul di sini.</p>
        </div>
    @else
        <div class="card" style="overflow: hidden;">
            @foreach ($notifikasiList as $n)
                <a href="{{ route('notifikasi.baca', $n->id) }}" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 16px 20px; border-bottom: 1px solid #EEECE4; text-decoration: none; color: inherit; background: {{ $n->read_at ? '#fff' : '#F2F7FC' }};">
                    <div style="min-width: 0;">
                        <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 3px;">{{ $n->data['judul'] ?? 'Notifikasi' }}</div>
                        <div style="font-size: 12.5px; color: #5B6B7E; line-height: 1.5;">{{ $n->data['pesan'] ?? '' }}</div>
                    </div>
                    <div style="flex: none; font-size: 11px; color: #8594A6; white-space: nowrap;">{{ $n->created_at->diffForHumans() }}</div>
                </a>
            @endforeach
        </div>
        <div style="margin-top: 16px;">{{ $notifikasiList->links('pagination.v4') }}</div>
    @endif
@endsection
