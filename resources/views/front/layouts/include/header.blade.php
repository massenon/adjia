@php
    $logoPath = IMG_LOGO_PATH . $allsettings['main_logo'];
    // Affiché en 50×56 px : variantes WebP légères (64 et 160 px) plutôt que le fichier d'origine de 480 px.
    $logo = \App\Support\ResponsiveImage::url($logoPath, 64);
    $logoSrcset = \App\Support\ResponsiveImage::srcset($logoPath, [64, 160]);
    $count = cartCountItem();
    $tel = preg_replace('/\s+/', '', $allsettings['call_us']);
    $call2 = trim((string) ($allsettings['call_us_2'] ?? ''));
@endphp
<div class="tf-topbar topbar-s2 d-none d-md-flex bg-dark">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-6 col-xxl-3">
                <div class="tf-list">
                    <a href="tel:{{ $tel }}" class="text-white link">{{ $allsettings['call_us'] }}</a>
                    @if ($call2)<a href="tel:{{ preg_replace('/\s+/', '', $call2) }}" class="text-white link">{{ $call2 }}</a>@endif
                    <a href="{{ route('contact.us') }}" class="text-white link">{{ __('Contact') }}</a>
                </div>
            </div>
            <div class="col-6 d-none d-xxl-block">
                <p class="text-white text-center text-line-clamp-1">{{ __('Impression grand format, 3D & UV · Découpe laser CO2 · CNC · Gravure et marquage') }}</p>
            </div>
            <div class="col-6 col-xxl-3">
                <div class="d-flex justify-content-end">
                    <div class="tf-list list-currenci">
                        <a href="mailto:{{ $allsettings['email'] }}" class="text-white link">{{ $allsettings['email'] }}</a>
                        <a href="{{ route('locale.switch', app()->getLocale() == 'fr' ? 'en' : 'fr') }}" class="text-white link text-uppercase" hreflang="{{ app()->getLocale() == 'fr' ? 'en' : 'fr' }}">{{ app()->getLocale() == 'fr' ? 'EN' : 'FR' }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<header class="tf-header header-s4 scr-box-shadow">
    <div class="header-inner_wrap">
        <div class="container">
            <div class="header-inner">
                <div class="box-open-menu-mobile d-xl-none">
                    <a href="#mobileMenu" data-bs-toggle="offcanvas" class="btn-open-menu" aria-label="{{ __('Ouvrir le menu') }}">
                        <i class="icon icon-List"></i>
                    </a>
                </div>
                <div class="header-left d-none d-xl-block">
                    <form action="{{ route('category.search') }}" method="get" class="form-search-nav style-2" role="search">
                        <fieldset>
                            <input type="text" name="search" placeholder="{{ __('Rechercher un produit') }}" aria-label="{{ __('Rechercher un produit') }}" required>
                        </fieldset>
                        <button type="submit" class="btn-action" aria-label="{{ __('Rechercher') }}"><i class="icon icon-MagnifyingGlass"></i></button>
                    </form>
                </div>
                <div class="header-center">
                    <a href="{{ route('front') }}" class="logo-site" title="{{ $allsettings['app_title'] }}">
                        <img width="50" height="56" src="{{ $logo }}" srcset="{{ $logoSrcset }}" sizes="50px" alt="{{ $allsettings['app_title'] }}" title="{{ $allsettings['app_title'] }}">
                    </a>
                </div>
                <div class="header-right">
                    <ul class="nav-icon-list">
                        <li class="d-none d-sm-block d-xl-none">
                            <a href="#search" data-bs-toggle="modal" class="nav-icon-item link" aria-label="{{ __('Rechercher') }}"><i class="icon icon-MagnifyingGlass"></i></a>
                        </li>
                        <li>
                            @auth
                                <a href="{{ route('user.profile') }}" class="nav-icon-item link has-text" title="{{ __('Mon compte') }}">
                                    <i class="icon icon-User"></i>
                                    <span class="d-none d-xl-block">{{ \Illuminate\Support\Str::limit(auth()->user()->name ?? __('Mon compte'), 14) }}</span>
                                </a>
                            @else
                                <a href="#sign" data-bs-toggle="modal" class="nav-icon-item link has-text" title="{{ __('Connexion') }}">
                                    <i class="icon icon-User"></i>
                                    <span class="d-none d-xl-block">{{ __('Connexion') }}</span>
                                </a>
                            @endauth
                        </li>
                        <li class="d-none d-sm-block">
                            <a href="{{ route('wishlist') }}" class="nav-icon-item link" aria-label="{{ __('Favoris') }}" title="{{ __('Favoris') }}"><i class="icon icon-HeartStraight"></i></a>
                        </li>
                        @if (cartEnabled())
                        <li>
                            <a href="#shoppingCart" data-bs-toggle="offcanvas" class="nav-icon-item link shop-cart" title="{{ __('Panier') }}">
                                <i class="icon icon-Handbag" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ __('Panier') }}</span>
                                <span class="count js-cart-count">{{ $count }}</span>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="header-bottom_wrap d-none d-xl-block">
        <div class="container">
            <div class="header-bottom">
                <nav class="box-navigation" aria-label="{{ __('Navigation principale') }}">
                    <ul class="box-nav-menu justify-content-center">
                        <li class="menu-item">
                            <a href="{{ route('front') }}" class="item-link {{ Route::is('front') ? 'active' : '' }}"><span class="text cus-text">{{ staticMenuName('home') }}</span></a>
                        </li>
                        <li class="menu-item">
                            <a href="{{ route('about.us') }}" class="item-link {{ Route::is('about.us') ? 'active' : '' }}"><span class="text cus-text">{{ staticMenuName('about-us') }}</span></a>
                        </li>
                        <li class="menu-item">
                            <a href="{{ route('all.product') }}" class="item-link {{ Route::is('all.product*') ? 'active' : '' }}"><span class="text cus-text">{{ staticMenuName('shop') }}</span></a>
                        </li>
                        @foreach ($all_menus as $menu)
                            @if ($menu->submenus->count() == 0)
                                <li class="menu-item">
                                    <a href="{{ $menu->url }}" class="item-link"><span class="text cus-text">{{ langConverter($menu->en_name, $menu->fr_name) }}</span></a>
                                </li>
                            @else
                                <li class="menu-item position-relative">
                                    <a href="#" class="item-link">
                                        <span class="text cus-text">{{ langConverter($menu->en_name, $menu->fr_name) }}</span>
                                        <i class="icon icon-CaretDown"></i>
                                    </a>
                                    <div class="sub-menu">
                                        <ul class="sub-menu_list">
                                            @foreach ($menu->submenus as $submenu)
                                                <li>
                                                    <a href="{{ $submenu->url }}" class="sub-menu_link"><span class="cus-text">{{ langConverter($submenu->en_name, $submenu->fr_name) }}</span></a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </li>
                            @endif
                        @endforeach
                        <li class="menu-item">
                            <a href="{{ route('blog') }}" class="item-link {{ Route::is('blog*') ? 'active' : '' }}"><span class="text cus-text">{{ __('Blog') }}</span></a>
                        </li>
                        <li class="menu-item">
                            <a href="{{ route('contact.us') }}" class="item-link {{ Route::is('contact.us') ? 'active' : '' }}"><span class="text cus-text">{{ staticMenuName('contact') }}</span></a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</header>
