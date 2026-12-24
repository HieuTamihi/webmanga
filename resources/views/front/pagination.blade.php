@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Phân trang">
        @if ($paginator->onFirstPage())
            <span class="page-btn is-disabled" aria-hidden="true"><x-icon name="left" class="icon-sm" /></span>
        @else
            <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước"><x-icon name="left" class="icon-sm" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page-btn is-disabled">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="page-btn active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page-btn" href="{{ $url }}" aria-label="Trang {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau"><x-icon name="right" class="icon-sm" /></a>
        @else
            <span class="page-btn is-disabled" aria-hidden="true"><x-icon name="right" class="icon-sm" /></span>
        @endif
    </nav>
@endif
