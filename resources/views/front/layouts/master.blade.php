<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ session('lang_dir') == 'rtl' ? 'rtl' : 'ltr' }}">
@include('front.layouts.include.head')

<body>
    <a href="#main-content" class="skip-link">{{ __('Aller au contenu') }}</a>

    <button id="goTop" aria-label="{{ __('Haut de page') }}">
        <span class="border-progress"></span>
        <span class="ic-wrap"><span class="icon icon-CaretTopThin"></span></span>
    </button>

    <div class="preload preload-container" id="preload">
        <div class="preload-logo"><div class="spinner"></div></div>
    </div>

    <div id="wrapper">
        @include('front.layouts.include.header')

        <main id="main-content" tabindex="-1">
            @yield('content')
        </main>

        @include('front.layouts.include.footer')
    </div>

    @include('front.layouts.include.offcanvas')
    @include('front.layouts.include.toolbar')
    <x-front.quote-modal />
    <x-front.chat-widget />
    @yield('subscribe_pop_up_modal')

    {{-- URLs consommées par adjia.js (aucune requête synchrone) --}}
    <div id="adjia-config" hidden
        data-cart-add="{{ route('add.to.cart') }}"
        data-cart-drawer="{{ route('cart.drawer') }}"
        data-cart-delete="{{ route('cart.delete') }}"
        data-cart-increase="{{ route('cart.increase') }}"
        data-cart-decrease="{{ route('cart.decrease') }}"
        data-wishlist-add="{{ route('wishlist.add') }}"
        data-compare-add="{{ route('compare.add') }}"
        data-subscribe="{{ route('admin.subscribe.store') }}"
        data-track="{{ route('track.click') }}"
        data-login="{{ route('login') }}"
        data-checkout="{{ route('checkout') }}"></div>

    @include('front.layouts.include.script')
    @stack('post_script')
</body>

</html>
