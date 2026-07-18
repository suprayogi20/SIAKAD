@if ($paginator->hasPages())
    <div style="display: flex; align-items: center; gap: 6px;">
        @if ($paginator->onFirstPage())
            <span class="mono" style="min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid #E4E2DB; background: #fff; border-radius: 7px; font-size: 12px; color: #D8D3C6; display: inline-grid; place-items: center;">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="mono" style="min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid #E4E2DB; background: #fff; border-radius: 7px; font-size: 12px; color: #5B6B7E; display: inline-grid; place-items: center;">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span style="font-size: 12px; color: #8594A6; padding: 0 2px;">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="mono" style="min-width: 32px; height: 32px; border: none; background: #1A4F8A; color: #fff; border-radius: 7px; font-size: 12px; font-weight: 600; display: inline-grid; place-items: center;">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="mono" style="min-width: 32px; height: 32px; border: 1px solid #E4E2DB; background: #fff; border-radius: 7px; font-size: 12px; color: #0E1F33; display: inline-grid; place-items: center;">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="mono" style="min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid #E4E2DB; background: #fff; border-radius: 7px; font-size: 12px; color: #5B6B7E; display: inline-grid; place-items: center;">›</a>
        @else
            <span class="mono" style="min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid #E4E2DB; background: #fff; border-radius: 7px; font-size: 12px; color: #D8D3C6; display: inline-grid; place-items: center;">›</span>
        @endif
    </div>
@endif
