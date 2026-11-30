@if ($paginator->hasPages())
    <nav class="ui-pagination" role="navigation" aria-label="Navigasi halaman">
        <ul class="ui-pagination__list">
            @if ($paginator->onFirstPage())
                <li><span class="ui-pagination__item" aria-disabled="true">Sebelumnya</span></li>
            @else
                <li><a class="ui-pagination__item" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="ui-pagination__ellipsis" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="ui-pagination__item is-current" aria-current="page"><span class="visually-hidden">Halaman </span>{{ $page }}</span></li>
                        @else
                            <li><a class="ui-pagination__item" href="{{ $url }}" aria-label="Buka halaman {{ $page }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="ui-pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a></li>
            @else
                <li><span class="ui-pagination__item" aria-disabled="true">Berikutnya</span></li>
            @endif
        </ul>
        <p class="ui-pagination__summary">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data.</p>
    </nav>
@endif
