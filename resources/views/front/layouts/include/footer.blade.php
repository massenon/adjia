@php
    $social = getSocialLink();
    $ext = fn ($u) => preg_match('#^https?://#i', $u) ? $u : 'https://' . ltrim($u, '/');
    $tel = preg_replace('/\s+/', '', $allsettings['call_us']);
@endphp
<footer class="tf-footer footer-s5 type-2 bg-dark">
    <div class="position-relative">
        <div class="br-line fake-class top-0 bg-white_10"></div>
        <div class="br-line fake-class bottom-0 bg-white_10 d-none d-sm-flex"></div>
        <div class="container-full">
            <div class="footer-inner flat-spacing">
                <div class="col-left">
                    <div class="footer-col-block type-white footer-wrap-start">
                        <p class="footer-heading footer-heading-mobile text-white">{{ __('NOTRE ATELIER') }}</p>
                        <div class="tf-collapse-content">
                            <p class="cl-text-3 mb-4">{{ __('Appel & WhatsApp :') }}</p>
                            <a href="tel:{{ $tel }}" class="text-white link h4 fw-medium mb-12">{{ $allsettings['call_us'] }}</a>
                            <p class="cl-text-3 mb-4">{{ $allsettings['address'] }}, {{ $allsettings['state'] }}, {{ $allsettings['country'] }}</p>
                            <a href="mailto:{{ $allsettings['email'] }}" class="cl-text-3 link">{{ $allsettings['email'] }}</a>
                            @if ($social)
                                <ul class="tf-list mt-16">
                                    @if ($social->Facebook)<li><a target="_blank" rel="noopener" href="{{ $ext($social->Facebook) }}" class="text-white link">Facebook</a></li>@endif
                                    @if ($social->Instagram)<li><a target="_blank" rel="noopener" href="{{ $ext($social->Instagram) }}" class="text-white link">Instagram</a></li>@endif
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="br-line type-vertical"></div>
                <div class="col-center">
                    <div class="footer-link-list">
                        <div class="footer-col-block type-white footer-wrap-2">
                            <p class="footer-heading footer-heading-mobile text-white">{{ __('NOS SERVICES') }}</p>
                            <div class="tf-collapse-content">
                                <ul class="footer-menu-list">
                                    <li><a href="{{ route('all.product') }}" class="cl-text-3 link">{{ __('Impression grand format, 3D et UV') }}</a></li>
                                    <li><a href="{{ route('all.product') }}" class="cl-text-3 link">{{ __('Impression à la demande') }}</a></li>
                                    <li><a href="{{ route('contact.us') }}" class="cl-text-3 link">{{ __('Découpe laser CO2') }}</a></li>
                                    <li><a href="{{ route('contact.us') }}" class="cl-text-3 link">{{ __('Découpe CNC') }}</a></li>
                                    <li><a href="{{ route('contact.us') }}" class="cl-text-3 link">{{ __('Gravure et marquage') }}</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="footer-col-block type-white footer-wrap-3">
                            <p class="footer-heading footer-heading-mobile text-white">{{ __('INFORMATIONS') }}</p>
                            <div class="tf-collapse-content">
                                <ul class="footer-menu-list">
                                    <li><a href="{{ route('about.us') }}" class="cl-text-3 link">{{ __('À propos') }}</a></li>
                                    <li><a href="{{ route('faq') }}" class="cl-text-3 link">{{ __('FAQ') }}</a></li>
                                    <li><a href="{{ route('shipping.return') }}" class="cl-text-3 link">{{ __('Livraison & retours') }}</a></li>
                                    <li><a href="{{ route('privacy.policy') }}" class="cl-text-3 link">{{ __('Confidentialité') }}</a></li>
                                    <li><a href="{{ route('terms.conditions') }}" class="cl-text-3 link">{{ __('Conditions générales') }}</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="footer-col-block type-white footer-wrap-4">
                            <p class="footer-heading footer-heading-mobile text-white">{{ __('MON COMPTE') }}</p>
                            <div class="tf-collapse-content">
                                <ul class="footer-menu-list">
                                    @guest
                                        <li><a href="{{ route('login') }}" class="cl-text-3 link">{{ __('Connexion') }}</a></li>
                                        <li><a href="{{ route('user.sign.up') }}" class="cl-text-3 link">{{ __('Inscription') }}</a></li>
                                    @else
                                        <li><a href="{{ route('user.profile') }}" class="cl-text-3 link">{{ __('Mon compte') }}</a></li>
                                        <li><a href="{{ route('user.profile.myOrder') }}" class="cl-text-3 link">{{ __('Mes commandes') }}</a></li>
                                    @endguest
                                    <li><a href="{{ route('wishlist') }}" class="cl-text-3 link">{{ __('Favoris') }}</a></li>
                                    <li><a href="#trackOrder" data-bs-toggle="modal" class="cl-text-3 link">{{ __('Suivre ma commande') }}</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="br-line type-vertical"></div>
                <div class="col-right">
                    <div class="footer-col-block type-white footer-wrap-end">
                        <p class="footer-heading footer-heading-mobile text-white">{{ __('NEWSLETTER') }}</p>
                        <div class="tf-collapse-content">
                            <div class="footer-desc cl-text-3 mb-16">{!! clean($allsettings['news_letter']) !!}</div>
                            <form class="form-sub mb-16 js-subscribe" novalidate>
                                @csrf
                                <fieldset>
                                    <input type="email" name="subscribeval" placeholder="{{ __('Votre e-mail') }}" aria-label="{{ __('Votre e-mail') }}" required>
                                </fieldset>
                                <button type="submit" class="btn-action" aria-label="{{ __('Je m’abonne') }}"><i class="icon icon-ArrowUpRight"></i></button>
                            </form>
                            <p class="text-remember cl-text-3">
                                {{ __('En vous abonnant, vous acceptez nos') }}
                                <a href="{{ route('terms.conditions') }}" class="text-white link link-underline">{{ __('Conditions') }}</a>
                                {{ __('et notre') }}
                                <a href="{{ route('privacy.policy') }}" class="text-white link link-underline">{{ __('Politique de confidentialité') }}</a>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-hero-text">
        <div class="container-full"><span class="text-white fw-semibold text-uppercase">{{ $allsettings['app_title'] }}</span></div>
    </div>
    <div class="footer-bottom position-relative">
        <div class="br-line fake-class top-0 bg-white_10"></div>
        <div class="container-full">
            <div class="inner-bottom lg-justify-content-center">
                <p class="text-nocopy cl-text-3">{{ $allsettings['footer_title'] }}</p>
            </div>
        </div>
    </div>
</footer>
