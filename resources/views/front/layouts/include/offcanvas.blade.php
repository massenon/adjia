{{-- Menu mobile (cloné depuis la navigation desktop par main.js) --}}
<div class="offcanvas offcanvas-start canvas-mb" id="mobileMenu" tabindex="-1" aria-label="{{ __('Menu') }}">
    <div class="canvas-header">
        <button type="button" class="icon-close-popup" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}"><i class="icon icon-X2"></i></button>
        <form action="{{ route('category.search') }}" method="get" class="form-search-nav" role="search">
            <fieldset>
                <input type="text" name="search" placeholder="{{ __('Que recherchez-vous ?') }}" aria-label="{{ __('Rechercher') }}" required>
            </fieldset>
            <button type="submit" class="btn-action" aria-label="{{ __('Rechercher') }}"><i class="icon icon-MagnifyingGlass"></i></button>
        </form>
    </div>
    <div class="canvas-body">
        <div class="mb-content-top">
            <ul class="nav-ul-mb" id="wrapper-menu-navigation"></ul>
        </div>
        <div class="need-help-wrap">
            <p class="nd-title h6 fw-medium mb-16">{{ __("Besoin d'aide ?") }}</p>
            <p class="lh-26 cl-text-2 mb-4">{{ $allsettings['address'] }}, {{ $allsettings['state'] }}, {{ $allsettings['country'] }}</p>
            <a href="mailto:{{ $allsettings['email'] }}" class="cl-text-2 link mb-8">{{ $allsettings['email'] }}</a>
            <a href="tel:{{ preg_replace('/\s+/', '', $allsettings['call_us']) }}" class="cl-text-2 link">{{ $allsettings['call_us'] }}</a>
            @if (trim((string) ($allsettings['call_us_2'] ?? '')) !== '')
                <a href="tel:{{ preg_replace('/\s+/', '', $allsettings['call_us_2']) }}" class="cl-text-2 link">{{ $allsettings['call_us_2'] }}</a>
            @endif
        </div>
    </div>
    <div class="canvas-footer">
        <div class="d-flex justify-content-center border-end">
            <a href="{{ route('login') }}" class="link">{{ __('Connexion') }}</a>
        </div>
        <div class="d-flex justify-content-center">
            <a href="{{ route('locale.switch', app()->getLocale() == 'fr' ? 'en' : 'fr') }}" class="link text-uppercase">{{ app()->getLocale() == 'fr' ? 'English' : 'Français' }}</a>
        </div>
    </div>
</div>

{{-- Panier (rempli par adjia.js via /cart/drawer) : absent quand le panier est désactivé dans l'administration --}}
@if (cartEnabled())
<div class="offcanvas offcanvas-end popup-shopping-cart" id="shoppingCart" tabindex="-1" aria-label="{{ __('Panier') }}">
    <div class="canvas-wrapper">
        <div class="popup-header">
            <div class="d-flex align-items-center justify-content-between mb-12">
                <h2 class="title h5">{{ __('Panier') }}</h2>
                <button type="button" class="icon-X2 icon-close-popup" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}"></button>
            </div>
        </div>
        <div class="wrap" id="cartDrawerBody">
            @include('front.layouts.include.cart_drawer_body', ['content' => cartContentSideShow()])
        </div>
    </div>
</div>
@endif

{{-- Recherche --}}
<div class="modal modalCentered fade modal-search" id="search" tabindex="-1" aria-label="{{ __('Recherche') }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="d-flex align-items-center justify-content-between gap-10">
                <h2 class="h3">{{ __('Recherche') }}</h2>
                <button type="button" class="icon-close-popup flex-shrink-0" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"><i class="icon-X2"></i></button>
            </div>
            <form action="{{ route('category.search') }}" method="get" class="form-search-nav style-2" role="search">
                <fieldset>
                    <input type="text" name="search" placeholder="{{ __('Rechercher un produit') }}" aria-label="{{ __('Rechercher un produit') }}" required>
                </fieldset>
                <button type="submit" class="btn-action" aria-label="{{ __('Rechercher') }}"><i class="icon icon-MagnifyingGlass"></i></button>
            </form>
            <div class="search-feature">
                <p class="h5 mb-16">{{ __('Catégories populaires') }}</p>
                <div class="tf-list-tag">
                    @foreach (Category() as $cat)
                        <a href="{{ route('category.product', $cat) }}" class="link-tag">{{ langConverter($cat->en_Category_Name, $cat->fr_Category_Name) }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@guest
    {{-- Connexion --}}
    <div class="modal modalCentered fade modal-log" id="sign" tabindex="-1" aria-label="{{ __('Connexion') }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <button type="button" class="icon-close-popup" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"><i class="icon-X2"></i></button>
                <div class="modal-heading text-center">
                    <h2 class="title-pop h3 mb-8">{{ __('Connexion') }}</h2>
                    <p class="desc-pop cl-text-2">{{ __('Connectez-vous pour suivre vos commandes et vos favoris.') }}</p>
                </div>
                <div class="modal-main">
                    <form action="{{ route('user.sign.modal') }}" method="POST" class="form-log">
                        @csrf
                        <div class="form-content">
                            <fieldset class="tf-field">
                                <label for="login-email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                <input type="email" id="login-email" name="email" autocomplete="email" required>
                            </fieldset>
                            <fieldset class="tf-field password-wrapper">
                                <label for="login-password" class="tf-lable fw-medium">{{ __('Mot de passe') }} <span class="text-primary">*</span></label>
                                <div class="password-wrapper w-100">
                                    <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                    <input class="password-field" type="password" id="login-password" name="password" autocomplete="current-password" required>
                                </div>
                            </fieldset>
                            <fieldset class="field-bottom">
                                <span></span>
                                <a href="{{ route('forget.password.get') }}" class="link text-decoration-underline"><span class="text-caption-01 fw-semibold">{{ __('Mot de passe oublié ?') }}</span></a>
                            </fieldset>
                        </div>
                        <div class="group-action">
                            <button type="submit" class="tf-btn animate-btn w-100">{{ __('Se connecter') }}</button>
                            <a href="{{ route('user.sign.up') }}" class="tf-btn btn-stroke">{{ __('Créer un compte') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endguest

{{-- Suivi de commande --}}
<div class="modal modalCentered fade modal-log" id="trackOrder" tabindex="-1" aria-label="{{ __('Suivre ma commande') }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <button type="button" class="icon-close-popup" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"><i class="icon-X2"></i></button>
            <div class="modal-heading text-center">
                <h2 class="title-pop h3 mb-8">{{ __('Suivre ma commande') }}</h2>
            </div>
            <div class="modal-main">
                <form action="{{ route('checkout.order_track') }}" method="POST" class="form-log">
                    @csrf
                    <div class="form-content">
                        <fieldset class="tf-field">
                            <label for="track-number" class="tf-lable fw-medium">{{ __('Numéro de commande') }} <span class="text-primary">*</span></label>
                            <input type="text" id="track-number" name="order_number" required>
                        </fieldset>
                    </div>
                    <div class="group-action"><button type="submit" class="tf-btn animate-btn w-100">{{ __('Suivre') }}</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
