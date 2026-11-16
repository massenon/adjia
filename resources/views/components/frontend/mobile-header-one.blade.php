<div>
    <div class="mobile-header-area d-block d-lg-none">
        <div class="container">
            <div class="menu-wrap">
                <div class="header-left">
                    <a class="brand-logo" href="{{ route('front') }}"><img class="brand-image"
                            src="{{ asset(IMG_LOGO_PATH . $allsettings['main_logo']) }}"
                            alt="{{ __('zairito') }}" /></a>
                </div>
                <div class="header-right">

                    <a href="htpps://wa.me/{{ $allsettings['call_us'] }}" class="compare-btn header-btn">
                        <div class="btn-left">
                            <i class="btn-icon flaticon-phone"></i>
                        </div>
                    </a>
                    <a data-bs-toggle="offcanvas" href="mailto:{{ $allsettings['email'] }}" role="button"
                        aria-controls="cartOffcanvasSidebar" class="cart-btn header-btn">
                        <div class="btn-left">
                            <i class="btn-icon fa fa-envelope"></i> 
                        </div>
                    </a>
                    <button class="menu-bar" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#offcanvasMobileMenu" aria-controls="offcanvasMobileMenu"><i
                            class="fas fa-bars"></i></button>
                </div>
            </div>
      
  </div>
    </div>
</div>
