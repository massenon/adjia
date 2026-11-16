@extends('front.layouts.master')
@section('title', $title ?? __('Paiement'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Validation de la commande'),
        'crumbs' => [[__('Mon panier'), route('cart.content')], [__('Paiement'), null]],
        'lead' => __('Trois étapes rapides : vos coordonnées, la livraison, le paiement. Pas besoin de compte.'),
    ])

    @php
        $subtotalValue = (float) str_replace(',', '', \Cart::subtotal());
        $couponValue = (float) Session::get('CouponAmount', 0);
        $shippingDefault = (float) (allsetting()['shipping_charge'] ?? 0);
        $totalDefault = $subtotalValue + $shippingDefault + tax_amount($subtotalValue) - $couponValue;
        $user = auth()->user();
        // Valeurs du formulaire : saisie précédente (erreur de validation), sinon compte / adresse enregistrée.
        $field = fn($key, $fallback = '') => old($key, $fallback);
        $bName = $billing->Name ?? $billing->name ?? '';
        $bEmail = $billing->Email ?? $billing->email ?? '';
        $bCountry = $field('billing_country', $billing->Country ?? 'Benin') ?: 'Benin';
        $payLabels = ['whatsapp' => __('Commande par WhatsApp')];
        $payHints = [
            'fedapay' => __('Paiement sécurisé par Mobile Money (MTN, Moov) ou carte bancaire.'),
            'kkiapay' => __('Paiement sécurisé par Mobile Money ou carte bancaire.'),
            'whatsapp' => __('Votre commande est enregistrée, puis vous êtes redirigé vers WhatsApp avec le récapitulatif pré-rempli pour la finaliser avec notre équipe.'),
        ];
        $describe = fn($name) => $errors->has($name) ? 'err-' . $name : null;
    @endphp

    <section class="section-checkout flat-spacing-2">
        <div class="container">
            @if ($errors->any())
                <div class="checkout-alert" role="alert" tabindex="-1" id="checkout-summary">
                    <strong>{{ __('Votre commande n’est pas encore envoyée.') }}</strong>
                    {{ __('Corrigez les champs signalés ci-dessous : votre panier est conservé.') }}
                </div>
            @endif
            <div class="row">
                <div class="col-lg-7">
                    <div class="tf-page-checkout mb-lg-0">
                        @guest
                            <div class="wrap-quick-login">
                                <p class="title cl-text-2">{{ __('Déjà client ?') }}
                                    <a href="#sign" data-bs-toggle="modal" class="tf-btn-line-2 style-primary fw-semibold">{{ __('Connectez-vous') }}</a>
                                    {{ __('pour retrouver vos informations. Sinon, continuez simplement : aucun compte n’est nécessaire.') }}
                                </p>
                            </div>
                        @endguest

                        <form method="post" action="{{ auth()->check() ? route('checkout.order') : route('guest.checkout.order') }}" id="paymentForm" class="tf-checkout-cart-main" novalidate>
                            @csrf

                            <fieldset class="box-ip-checkout checkout-block">
                                <legend class="h5 title">{{ __('1. Vos coordonnées') }}</legend>
                                <div class="form-content">
                                    <div class="tf-field">
                                        <label for="billing_name" class="tf-lable fw-medium">{{ __('Nom complet') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                        <input type="text" id="billing_name" name="billing_name" value="{{ $field('billing_name', $bName) }}" autocomplete="name" required
                                            data-msg-required="{{ __('Indiquez votre nom complet.') }}" aria-invalid="{{ $errors->has('billing_name') ? 'true' : 'false' }}" @if ($describe('billing_name')) aria-describedby="{{ $describe('billing_name') }}" @endif>
                                        @include('front.partials.field_error', ['name' => 'billing_name'])
                                    </div>
                                    <div class="tf-field">
                                        <label for="billing_phone" class="tf-lable fw-medium">{{ __('Téléphone (WhatsApp de préférence)') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                        <input type="tel" id="billing_phone" name="billing_phone" value="{{ $field('billing_phone', $user->Number ?? '') }}" autocomplete="tel" inputmode="tel" placeholder="+229 ..." required
                                            pattern="\+?[0-9][0-9 .\-()]{6,}" data-msg-required="{{ __('Indiquez votre numéro de téléphone pour que nous puissions vous joindre.') }}"
                                            data-msg-pattern="{{ __('Saisissez un numéro de téléphone valide (ex. +229 01 63 77 87 79).') }}" aria-invalid="{{ $errors->has('billing_phone') ? 'true' : 'false' }}" @if ($describe('billing_phone')) aria-describedby="{{ $describe('billing_phone') }}" @endif>
                                        @include('front.partials.field_error', ['name' => 'billing_phone'])
                                    </div>
                                    <div class="tf-field">
                                        <label for="billing_email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="cl-text-2 text-caption-01">({{ __('facultatif : pour recevoir votre confirmation') }})</span></label>
                                        <input type="email" id="billing_email" name="billing_email" value="{{ $field('billing_email', $bEmail) }}" autocomplete="email" inputmode="email"
                                            data-msg-pattern="{{ __('Saisissez une adresse e-mail valide ou laissez le champ vide.') }}" aria-invalid="{{ $errors->has('billing_email') ? 'true' : 'false' }}" @if ($describe('billing_email')) aria-describedby="{{ $describe('billing_email') }}" @endif>
                                        @include('front.partials.field_error', ['name' => 'billing_email'])
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="box-ip-checkout checkout-block">
                                <legend class="h5 title">{{ __('2. Livraison') }}</legend>
                                <div class="form-content">
                                    <div class="tf-field">
                                        <label for="billing_street_address" class="tf-lable fw-medium">{{ __('Adresse de livraison') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                        <input type="text" id="billing_street_address" name="billing_street_address" value="{{ $field('billing_street_address', $billing->Street ?? $billing->street_address ?? '') }}" autocomplete="street-address" required
                                            placeholder="{{ __('Quartier, rue, repère') }}" data-msg-required="{{ __('Indiquez votre adresse de livraison (quartier, rue, repère).') }}"
                                            aria-invalid="{{ $errors->has('billing_street_address') ? 'true' : 'false' }}" @if ($describe('billing_street_address')) aria-describedby="{{ $describe('billing_street_address') }}" @endif>
                                        @include('front.partials.field_error', ['name' => 'billing_street_address'])
                                    </div>
                                    <div class="tf-grid-layout sm-col-2">
                                        <div class="tf-field">
                                            <label for="billing_state" class="tf-lable fw-medium">{{ __('Ville ou département') }}</label>
                                            <input type="text" id="billing_state" name="billing_state" value="{{ $field('billing_state', $billing->State ?? '') }}" autocomplete="address-level2">
                                            @include('front.partials.field_error', ['name' => 'billing_state'])
                                        </div>
                                        <div class="tf-field">
                                            <label for="billing_country" class="tf-lable fw-medium">{{ __('Pays') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                            <select id="billing_country" name="billing_country" autocomplete="country-name" required data-msg-required="{{ __('Choisissez votre pays.') }}"
                                                aria-invalid="{{ $errors->has('billing_country') ? 'true' : 'false' }}" @if ($describe('billing_country')) aria-describedby="{{ $describe('billing_country') }}" @endif>
                                                <option value="Benin" {{ $bCountry === 'Benin' ? 'selected' : '' }}>{{ __('Bénin') }}</option>
                                                @foreach (country() as $cnt)
                                                    @continue($cnt === 'Benin')
                                                    <option value="{{ $cnt }}" {{ $bCountry === $cnt ? 'selected' : '' }}>{{ $cnt }}</option>
                                                @endforeach
                                            </select>
                                            @include('front.partials.field_error', ['name' => 'billing_country'])
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="box-ip-payment checkout-block">
                                <legend class="h5 title">{{ __('3. Mode de paiement') }}</legend>
                                <div class="payment-method-box" id="payment-method-box">
                                    @forelse ($paymentPlatforms as $payment)
                                        <div class="payment_accordion">
                                            <label for="pay-{{ $payment->slug }}" class="payment_check checkbox-wrap pay-option">
                                                <input type="radio" name="payment" class="tf-check-rounded style-2" id="pay-{{ $payment->slug }}" value="{{ $payment->slug }}" {{ old('payment') === $payment->slug ? 'checked' : '' }}
                                                    aria-describedby="hint-{{ $payment->slug }}">
                                                <span class="pay-title fw-medium">{{ $payLabels[$payment->slug] ?? $payment->name }}</span>
                                                @if ($payment->image)
                                                    <img loading="lazy" width="60" height="24" src="{{ asset(IMG_PAYMENT_GATEWAY . $payment->image) }}" alt="" aria-hidden="true">
                                                @endif
                                            </label>
                                            <div class="pay-extra d-none" id="hint-{{ $payment->slug }}">
                                                <p class="text-caption-01 cl-text-2">{{ $payHints[$payment->slug] ?? '' }}</p>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="field-error" role="alert">{{ __('Aucun mode de paiement n’est disponible pour le moment. Écrivez-nous sur WhatsApp pour commander.') }}</p>
                                    @endforelse
                                </div>
                                <p class="field-error" id="payment-error" role="alert">@error('payment'){{ $message }}@enderror</p>
                            </fieldset>

                            <div class="checkbox-wrap check-agree mb-12">
                                <input type="checkbox" class="tf-check style-2" id="reminder_consent" name="reminder_consent" value="1" {{ old('reminder_consent') ? 'checked' : '' }}>
                                <label for="reminder_consent" class="fw-medium lh-24">
                                    {{ __('Si je ne termine pas ma commande, je souhaite recevoir un rappel par e-mail ou WhatsApp.') }}
                                    <span class="d-block cl-text-2 text-caption-01">{{ __('Facultatif. Vous pouvez vous désinscrire à tout moment.') }}</span>
                                </label>
                            </div>

                            <div class="checkbox-wrap check-agree mb-20">
                                <input type="checkbox" class="tf-check style-2" id="agree" name="agree" value="1" required {{ old('agree') ? 'checked' : '' }}
                                    data-msg-required="{{ __('Acceptez les conditions générales pour valider votre commande.') }}" aria-invalid="{{ $errors->has('agree') ? 'true' : 'false' }}" @if ($describe('agree')) aria-describedby="{{ $describe('agree') }}" @endif>
                                <label for="agree" class="fw-medium lh-24">
                                    {{ __('J’accepte les') }}
                                    <a href="{{ route('terms.conditions') }}" class="text-decoration-underline link" target="_blank" rel="noopener">{{ __('conditions générales') }}</a>
                                    <span class="text-primary" aria-hidden="true">*</span>
                                </label>
                            </div>
                            @include('front.partials.field_error', ['name' => 'agree'])

                            <button type="submit" id="payButton" class="tf-btn animate-btn w-100" data-label="{{ __('Confirmer ma commande') }}" data-loading="{{ __('Enregistrement en cours…') }}">
                                <span class="btn-label">{{ __('Confirmer ma commande') }}</span>
                            </button>
                            <p class="text-caption-01 cl-text-2 mt-12 mb-0">{{ __('Vous ne payez rien tant que vous n’avez pas confirmé le mode de paiement choisi.') }}</p>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="fl-sidebar-cart type-2 mt-lg-0 sticky-top checkout-summary">
                        <div class="box-your-order">
                            <div class="d-flex justify-content-between align-items-center mb-16">
                                <h2 class="title h5 m-0">{{ __('Votre commande') }}</h2>
                                <a class="link text-decoration-underline text-caption-01" href="{{ route('cart.content') }}">{{ __('Modifier') }}</a>
                            </div>
                            <ul class="list-order-product">
                                @foreach ($content as $item)
                                    @php $slug = $item->options->slug ?? ''; @endphp
                                    <li class="order-item fw-medium">
                                        <a href="{{ $slug ? route('single.product', $slug) : '#' }}" class="img-prd" title="{{ $item->name }}">
                                            <img loading="lazy" width="100" height="133" src="{{ asset(ProductImage() . $item->options->image) }}" alt="{{ $item->name }}">
                                        </a>
                                        <div class="infor-prd">
                                            <span class="prd_name fw-medium lh-24">{{ $item->qty }} × {{ $item->name }}</span>
                                            <div class="text-caption-01"><span class="cl-text-2">{{ __('Taille') }} :</span> {{ $item->options->size ?: __('Taille unique') }}</div>
                                            <div class="text-caption-01"><span class="cl-text-2">{{ __('Couleur') }} :</span>
                                                @if ($item->options->color)
                                                    <span class="cart-swatch" style="background:{{ $item->options->color }}" role="img" aria-label="{{ $item->options->color }}"></span>
                                                @else
                                                    {{ __('Au choix') }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="quantity-price text-primary">{{ currencyConverter($item->price * $item->qty) }}</div>
                                    </li>
                                @endforeach
                            </ul>

                            @auth
                                <form class="ip-discount-code" action="{{ route('apply.coupon') }}" method="post">
                                    @csrf
                                    <label for="checkout_coupon" class="visually-hidden">{{ __('Code promo') }}</label>
                                    <input type="text" id="checkout_coupon" name="coupon_code" placeholder="{{ __('Ajouter un code promo') }}" value="{{ Session::get('couponCode') }}" required>
                                    <button class="action tf-btn animate-btn" type="submit">{{ __('Appliquer') }}</button>
                                </form>
                            @endauth

                            <ul class="list-total">
                                <li class="total-item lh-24 fw-medium"><span>{{ __('Sous-total') }}</span><span>{{ currencyConverter($subtotalValue) }}</span></li>
                                <li class="total-item lh-24 fw-medium"><span>{{ __('Livraison') }}</span><span id="delivery-charge-curr">{{ currencyConverter($shippingDefault) }}</span></li>
                                <li class="total-item lh-24 fw-medium"><span>{{ __('TVA / Taxes') }}</span><span id="tax-show-curr">{{ currencyConverter(tax_amount($subtotalValue)) }}</span></li>
                                @if ($couponValue > 0)
                                    <li class="total-item lh-24 fw-medium"><span>{{ __('Réduction') }}</span><span>-{{ currencyConverter($couponValue) }}</span></li>
                                @endif
                            </ul>
                            <div class="last-total h5 fw-medium" aria-live="polite">
                                <span>{{ __('Total') }}</span>
                                <span id="total-cost-curr">{{ currencyConverter($totalDefault) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Barre de total toujours visible sur mobile --}}
    <div class="checkout-mobile-bar" aria-live="polite">
        <div><span class="cl-text-2 text-caption-01">{{ __('Total') }}</span><strong id="total-cost-mobile">{{ currencyConverter($totalDefault) }}</strong></div>
        <button type="submit" form="paymentForm" class="tf-btn animate-btn" data-submit-mirror>{{ __('Confirmer') }}</button>
    </div>

    <div id="checkout-config" hidden
        data-tax-url="{{ route('checkout.get_tax_amount') }}"
        data-capture-url="{{ route('emails.cart.capture') }}"
        data-msg-payment="{{ __('Choisissez un mode de paiement.') }}"
        data-msg-summary="{{ __('Corrigez les champs signalés : votre panier est conservé.') }}"></div>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/checkout.js') }}"></script>
@endpush
