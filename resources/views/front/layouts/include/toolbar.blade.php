<nav class="tf-toolbar-bottom" aria-label="{{ __('Navigation mobile') }}">
    <div class="toolbar-item">
        <a href="{{ route('all.product') }}">
            <span class="toolbar-icon"><i class="icon icon-storefront"></i></span>
            <span class="toolbar-label">{{ __('Boutique') }}</span>
        </a>
    </div>
    <div class="toolbar-item">
        <a href="#search" data-bs-toggle="modal">
            <span class="toolbar-icon"><i class="icon icon-MagnifyingGlass"></i></span>
            <span class="toolbar-label">{{ __('Recherche') }}</span>
        </a>
    </div>
    <div class="toolbar-item">
        <a href="{{ auth()->check() ? route('user.profile') : route('login') }}">
            <span class="toolbar-icon"><i class="icon icon-User"></i></span>
            <span class="toolbar-label">{{ __('Compte') }}</span>
        </a>
    </div>
    <div class="toolbar-item">
        <a href="{{ route('wishlist') }}">
            <span class="toolbar-icon"><i class="icon icon-HeartStraight"></i></span>
            <span class="toolbar-label">{{ __('Favoris') }}</span>
        </a>
    </div>
    @if (cartEnabled())
    <div class="toolbar-item">
        <a href="#shoppingCart" data-bs-toggle="offcanvas">
            <span class="toolbar-icon"><i class="icon icon-Handbag"></i><span class="toolbar-count js-cart-count">{{ cartCountItem() }}</span></span>
            <span class="toolbar-label">{{ __('Panier') }}</span>
        </a>
    </div>
    @endif
</nav>
