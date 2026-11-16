<!-- footer area start here -->
<footer class="footer-area">
    <div class="footer-widget-area">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-4 col-md-4 col-sm-4">
                    <div class="single-widget about-widget">
                        <a href="{{ route('front') }}" class="footer-brand-logo mb-25"><img
                                src="{{ asset(IMG_LOGO_PATH . $allsettings['footer_logo']) }}" alt="footer-logo" /></a>
                        <p class="address-text">
                            {{ $allsettings['address'] }} <br />
                            {{ $allsettings['state'] }} <br />
                            {{ $allsettings['country'] }}
                        </p>
                        <div class="block-content mb-30">
                            <p class="contact">{Appel & Whatsapp: {{ $allsettings['call_us'] }}</p>
                            <p class="contact">{{ __('Email:') }} {{ $allsettings['email'] }}</p>
                        </div>
                        <ul class="social-media">
                            @if (getSocialLink()->Facebook)
                                <li class="social-media-item">
                                    <a target="_blank" class="social-media-link" href="{{ getSocialLink()->Facebook }}">
                                        <i class="fab fa-facebook-f"></i></a>
                                </li>
                            @endif
                            @if (getSocialLink()->Instagram)
                                <li class="social-media-item">
                                    <a target="_blank" class="social-media-link"
                                        href="{{ getSocialLink()->Instagram }}">
                                        <i class="fab fa-instagram"></i></a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-8 col-md-8 col-sm-8">
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-sm-6">
                            <div class="single-widget">
                                <h3 class="widget-title">{{ __('Nos Services') }}</h3>
                                <ul class="widget-menu">
                                    <li class="menu-item"><a class="menu-link"
                                            href="">{{ __('Impression grand format, 3D et UV') }}</a></li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="">{{ __('Impression à la demande') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="">{{ __('Service de découpe au laser CO2') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="">{{ __('Service de Découpe CNC') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="">{{ __('Service de gravure et de marquage') }}</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-6">
                            <div class="single-widget">
                                <h3 class="widget-title">{{ __('Customer Service') }}</h3>
                                <ul class="widget-menu">
                                    <li class="menu-item"><a class="menu-link"
                                            href="{{ route('faq') }}">{{ __('Help & FAQ') }}</a></li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="{{ route('terms.conditions') }}">{{ __('Terms of Conditions') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="{{ route('privacy.policy') }}">{{ __('Privacy Policy') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="{{ route('shipping.return') }}">{{ __('Shipping & Return') }}</a>
                                    </li>
                                    <li class="menu-item"><a class="menu-link"
                                            href="{{ route('contact.us') }}">{{ __('Contact Us') }}</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="single-widget newsletter-widget">
                        <h3 class="widget-title">{{ __('Newsletter Sign Up') }}</h3>
                        <p class="newsletter-text">
                            {!! clean($allsettings['news_letter']) !!}
                        </p>
                        <div class="newsletter-form mb-40">
                            <form id="subscribe_form" name="subscribe_form" method="POST">
                                @csrf
                                <div class="form-group">
                                    <input type="email" class="form-control subscribe" id="subscribe" name="subscribe"
                                        placeholder="{{ __('Email') }}" required />
                                    <button type="button"
                                        class="subscribe-btn subscribe_btn">{{ __('Subscribe') }}</button>
                                </div>
                            </form>
                        </div>
                        @if ($allsettings['news_letter_status'] == '1')
                            <div class="payment-area">
                                <h3 class="widget-title">{{ $allsettings['news_letter_title'] }}</h3>
                                <img class="payment-icons"
                                    src="{{ asset(IMG_FOOTER_PATH . $allsettings['news_letter_img']) }}"
                                    alt="accepts-image" />
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container-fluid">
            <div class="footer-bottom-wrap">
                {{ $allsettings['footer_title'] }}
            </div>
        </div>
    </div>
</footer>
<!-- footer area end here -->
