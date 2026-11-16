<div>
    <header class="header-area d-none d-lg-block">

        <div class="header-middle">
            <div class="container">
                <div class="header-middle-wrap">
                    <div class="brand-area">
                        <a class="brand-logo" href="{{ route('front') }}"><img class="brand-image"
                                src="{{ asset(IMG_LOGO_PATH . $allsettings['main_logo']) }}"
                                alt="{{ $allsettings['app_title'] }}" /></a>
                    </div>
                    <div class="search-area">
                        <form action="{{ route('category.search') }}" method="get">
                            <div class="search-wrap">
                                <select class="form-select" name="category">
                                    <option value="" selected>--{{ __('Category') }}--</option>
                                    @foreach (Category() as $item)
                                        <option value="{{ $item->id }}">
                                            {{ langConverter($item->en_Category_Name, $item->fr_Category_Name) }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-group">
                                    <input type="text" class="form-control" id="search" name="search"
                                        placeholder="{{ __('Search Here') }}" />
                                    <button type="submit" class="search-btn"><i
                                            class="flaticon-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="header-right">

                        <div class="compare single-btn">
                            <a href="htpps://wa.me/{{ $allsettings['call_us'] }}" class="compare-btn header-btn">
                                <div class="btn-left">
                                    <i class="btn-icon flaticon-phone"></i>

                                </div>
                                <div class="btn-right" style="color: black; font-weight: bold;">
                                    <span class="btn-text" ></span>Appel & Whatsapp
                                    <span
                                        class="item-count CompareCuntFromController">{{ $allsettings['call_us'] }}</span>
                                </div>
                            </a>
                        </div>

                        <div class="cart single-btn">
                            <a data-bs-toggle="offcanvas" href="mailto:{{ $allsettings['email'] }}" role="button"
                                aria-controls="cartOffcanvasSidebar" class="cart-btn header-btn">
                                <div class="btn-left">
                                    <i class="btn-icon fa fa-envelope"></i>
                                </div>
                                <div class="btn-right">
                                    <span class="btn-text">Email</span>
                                    
                                    <span class="price totalAmount">
                                        {{ $allsettings['email'] }}</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="header-bottom">
            <nav class="menu-area">
                <ul class="main-menu">
                    <li
                        class="menu-item menu-item-has-children {{ Route::is('front') || Route::is('front*') ? 'active' : '' }}">
                        <a class="menu-link" href="{{ route('front') }}">{{ staticMenuName('home') }}</a>
                    </li>

                    <li class="menu-item {{ Route::is('about.us') || Route::is('about.us*') ? 'active' : '' }}"><a
                            class="menu-link" href="{{ route('about.us') }}">{{ staticMenuName('about-us') }}</a>
                    </li>

                    @foreach ($all_menus as $menu)
                        @if ($menu->submenus->count() == 0)
                            <li class="menu-item"><a class="menu-link"
                                    href="{{ $menu->url }}">{{ langConverter($menu->en_name, $menu->fr_name) }}</a>
                            </li>
                        @else
                            <li class="menu-item menu-item-has-children">
                                <a class="menu-link"
                                    href="#">{{ langConverter($menu->en_name, $menu->fr_name) }} <i
                                        class="arrow-icon fas fa-angle-down"></i></a>
                                <ul class="sub-menu">
                                    @foreach ($menu->submenus as $submenu)
                                        <li class="sub-menu-item"><a class="sub-menu-link"
                                                href="{{ $submenu->url }}">{{ langConverter($submenu->en_name, $submenu->fr_name) }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                    @endforeach

                    <li class="menu-item {{ Route::is('all.product') || Route::is('all.product*') ? 'active' : '' }}">
                        <a class="menu-link" href="{{ route('all.product') }}">{{ staticMenuName('shop') }} </a>
                    </li>
                    
                    <li class="menu-item {{ Route::is('contact.us') || Route::is('contact.us*') ? 'active' : '' }}">
                        <a class="menu-link" href="{{ route('contact.us') }}">{{ staticMenuName('contact') }}</a>
                    </li>

                </ul>
            </nav>
        </div>
    </header>
</div>
