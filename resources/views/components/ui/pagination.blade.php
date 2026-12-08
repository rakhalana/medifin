@if ($paginator->hasPages())
    <nav aria-label="{{ __('app.nav.pagination') }}">
        <ul class="pagination">
            @if ($paginator->onFirstPage())
                <li>
                    <span class="pagination__link is-disabled" aria-disabled="true" aria-label="{{ __('app.nav.prev_page') }}">
                        <x-ui.icon name="chevron-left" :size="16" />
                    </span>
                </li>
            @else
                <li>
                    <a class="pagination__link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('app.nav.prev_page') }}">
                        <x-ui.icon name="chevron-left" :size="16" />
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination__link is-disabled" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <li><span class="pagination__link is-active" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="pagination__link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a class="pagination__link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('app.nav.next_page') }}">
                        <x-ui.icon name="chevron-right" :size="16" />
                    </a>
                </li>
            @else
                <li>
                    <span class="pagination__link is-disabled" aria-disabled="true" aria-label="{{ __('app.nav.next_page') }}">
                        <x-ui.icon name="chevron-right" :size="16" />
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
