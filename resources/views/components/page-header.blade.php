@props(['kicker', 'title', 'em' => ''])
<div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 22px; flex-wrap: wrap;">
    <div>
        <div class="kicker">— {{ $kicker }}</div>
        <h1 style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1.15; margin: 5px 0 0;">{{ $title }} @if($em)<span class="serif" style="color: #1A4F8A;">{{ $em }}</span>@endif</h1>
    </div>
    <div style="display: flex; gap: 10px;">{{ $slot }}</div>
</div>
