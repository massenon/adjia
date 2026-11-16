@if ($paginator->hasPages())
    <nav class="tf-page-pagination" role="navigation" aria-label="{{ __('Navigation entre les pages') }}">
        @if ($paginator->onFirstPage())
            <span class="pag-item disabled" aria-disabled="true"><i class="icon icon-CaretLeft" aria-hidden="true"></i><span class="visually-hidden">{{ __('Page précédente') }}</span></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="pag-item" rel="prev" title="{{ __('Page précédente') }}"><i class="icon icon-CaretLeft" aria-hidden="true"></i><span class="visually-hidden">{{ __('Page précédente') }}</span></a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pag-item disabled">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <p class="pag-item active" aria-current="page">{{ $page }}</p>
                    @else
                        <a href="{{ $url }}" class="pag-item" title="{{ __('Aller à la page') }} {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="pag-item" rel="next" title="{{ __('Page suivante') }}"><i class="icon icon-CaretRightThin" aria-hidden="true"></i><span class="visually-hidden">{{ __('Page suivante') }}</span></a>
        @else
            <span class="pag-item disabled" aria-disabled="true"><i class="icon icon-CaretRightThin" aria-hidden="true"></i><span class="visually-hidden">{{ __('Page suivante') }}</span></span>
        @endif
    </nav>
@endif
