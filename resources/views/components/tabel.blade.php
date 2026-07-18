@props(['title', 'sub' => '', 'paginator' => null])
<div class="card" style="overflow: hidden;">
    <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
        <div>
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">{{ $title }}</h3>
            @if($sub)<div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $sub }}</div>@endif
        </div>
        @isset($filter)
            <form method="get" style="display: flex; gap: 8px; align-items: center; flex: 1; min-width: 240px; max-width: 520px; justify-content: flex-end;">
                {{ $filter }}
            </form>
        @endisset
    </div>
    @if($paginator === null || $paginator->count() > 0)
        <div style="overflow-x: auto;">
            <table class="tbl">
                <thead><tr>{{ $head }}</tr></thead>
                <tbody>{{ $slot }}</tbody>
            </table>
        </div>
        @if($paginator !== null)
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 20px; border-top: 1px solid #EEECE4;">
                <div style="font-size: 12px; color: #5B6B7E;">
                    Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                </div>
                {{ $paginator->links('pagination.v4') }}
            </div>
        @endif
    @else
        <div style="padding: 60px 24px; text-align: center;">
            <div style="width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; background: #F2EFE7; display: grid; place-items: center; color: #8594A6;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            </div>
            <div style="font-size: 17px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 6px;">Tidak ada data yang cocok</div>
            <p style="margin: 0 auto 18px; font-size: 13px; color: #5B6B7E; max-width: 40ch; line-height: 1.55;">Coba ubah kata kunci pencarian atau filter, atau tambahkan data baru.</p>
            {{ $kosong ?? '' }}
        </div>
    @endif
</div>
