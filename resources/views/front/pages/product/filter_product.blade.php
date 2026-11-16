{{-- Fragment HTML de la grille (rendu serveur initial et réponses AJAX). Attend $filters (paginator). --}}
@php $cols = $cols ?? 3; @endphp
<div id="shopResults" data-total="{{ $filters->total() }}">
    <p class="count-text text-caption-01 mb-16">
        {{ $filters->total() }} {{ $filters->total() > 1 ? __('produits') : __('produit') }}
    </p>
    @if ($filters->isEmpty())
        <div class="shop-empty text-center">
            <p class="h5">{{ __('Aucun produit ne correspond à vos filtres.') }}</p>
            <button type="button" class="tf-btn animate-btn js-shop-reset">{{ __('Réinitialiser les filtres') }}</button>
        </div>
    @else
        <div class="wrapper-shop tf-grid-layout tf-col-{{ $cols }}">
            @foreach ($filters as $product)
                <x-front.product-card :product="$product" :lazy="$loop->index > 2" />
            @endforeach
        </div>
        @if ($filters->hasPages())
            <nav class="tf-page-pagination" aria-label="{{ __('Navigation des pages') }}">
                @if ($filters->currentPage() > 1)
                    <a href="{{ $filters->previousPageUrl() }}" class="pag-item" data-page="{{ $filters->currentPage() - 1 }}" rel="prev" aria-label="{{ __('Précédent') }}" title="{{ __('Précédent') }}"><i class="icon icon-CaretLeft"></i></a>
                @endif
                @foreach (range(max(1, $filters->currentPage() - 2), min($filters->lastPage(), $filters->currentPage() + 2)) as $page)
                    @if ($page === $filters->currentPage())
                        <span class="pag-item active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $filters->url($page) }}" class="pag-item" data-page="{{ $page }}" title="{{ __('Aller à la page') }} {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
                @if ($filters->hasMorePages())
                    <a href="{{ $filters->nextPageUrl() }}" class="pag-item" data-page="{{ $filters->currentPage() + 1 }}" rel="next" aria-label="{{ __('Suivant') }}" title="{{ __('Suivant') }}"><i class="icon icon-CaretRightThin"></i></a>
                @endif
            </nav>
        @endif
    @endif
</div>
