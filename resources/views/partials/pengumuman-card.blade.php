@forelse ($pengumuman as $p)
    <div style="padding: 12px 0; border-top: 1px solid #EEECE4;">
        <div style="font-size: 13px; font-weight: 600; margin-bottom: 3px;">{{ $p->judul }}</div>
        <div style="font-size: 12px; color: #5B6B7E; line-height: 1.5; margin-bottom: 4px;">{{ \Illuminate\Support\Str::limit($p->isi, 110) }}</div>
        <div style="font-size: 10.5px; color: #8594A6;">{{ $p->created_at->diffForHumans() }}</div>
    </div>
@empty
    <div style="padding: 20px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada pengumuman.</div>
@endforelse
