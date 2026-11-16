@extends('front.layouts.master')
@section('title', $title ?? __('Paiement'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Validation de la commande'),
        'crumbs' => [[__('Mon panier'), route('cart.content')], [__('Paiement'), null]],
        'lead' => __('Vérifiez vos informations et choisissez votre mode de paiement.'),
    ])

    @php
        $subtotalValue = (float) str_replace(',', '', \Cart::subtotal());
        $couponValue = (float) Session::get('CouponAmount', 0);
        $shippingDefault = (float) (allsetting()['shipping_charge'] ?? 0);
        $totalDefault = $subtotalValue + $shippingDefault + tax_amount($subtotalValue) - $couponValue;
        $bField = fn($k, $alt = null) => old('billing_' . $k, isset($billing) ? ($billing->{ucfirst($k)} ?? ($alt ? ($billing->{$alt} ?? '') : '')) : '');
        $sField = fn($k) => old('shipping_' . $k, isset($shipping) && $shipping ? ($shipping->{ucfirst($k)} ?? '') : '');
        // Valeur du bouton radio pour chaque passerelle (Stripe = "creditcard")
        $radioValue = fn($slug) => $slug === 'stripe' ? 'creditcard' : $slug;
        $payLabels = ['whatsapp' => __('Commande par WhatsApp')];
        $payHints = [
            'fedapay' => __('Paiement sécurisé par Mobile Money (MTN, Moov) ou carte bancaire.'),
            'kkiapay' => __('Paiement sécurisé par Mobile Money ou carte bancaire.'),
            'whatsapp' => __('Votre commande est enregistrée, puis vous êtes redirigé vers WhatsApp avec le récapitulatif pré-rempli pour la finaliser avec notre équipe.'),
        ];
        $razorpayOnly = session()->get('razorpay-tansaction') == true;
    @endphp

    <section class="section-checkout flat-spacing-2">
        <div class="container">
            <div class="row">
                <div class="col-lg-7">
                    <div class="tf-page-checkout mb-lg-0">
                        @guest
                            <div class="wrap-quick-login">
                                <p class="title cl-text-2">{{ __('Déjà client ?') }}
                                    <a href="#sign" data-bs-toggle="modal" class="tf-btn-line-2 style-primary fw-semibold">{{ __('Connectez-vous') }}</a>
                                    {{ __('pour finaliser votre commande.') }}
                                </p>
                            </div>
                        @endguest

                        <form method="post" action="{{ route('checkout.order') }}" id="paymentForm" class="tf-checkout-cart-main" novalidate>
                            @csrf

                            {{-- Adresse de facturation --}}
                            <fieldset class="box-ip-checkout checkout-block">
                                <legend class="h5 title">{{ __('Adresse de facturation') }}</legend>
                                <div class="form-content">
                                    <div class="tf-grid-layout sm-col-2">
                                        <div class="tf-field">
                                            <label for="billing_name" class="tf-lable fw-medium">{{ __('Nom complet') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="billing_name" name="billing_name" value="{{ $bField('name', 'name') }}" autocomplete="name" required aria-invalid="{{ $errors->has('billing_name') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'billing_name'])
                                        </div>
                                        <div class="tf-field">
                                            <label for="billing_email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                            <input type="email" id="billing_email" name="billing_email" value="{{ $bField('email', 'email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('billing_email') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'billing_email'])
                                        </div>
                                    </div>
                                    <div class="tf-field">
                                        <label for="billing_phone" class="tf-lable fw-medium">{{ __('Téléphone') }} <span class="text-primary">*</span></label>
                                        <input type="tel" id="billing_phone" name="billing_phone" value="{{ old('billing_phone', auth()->check() ? auth()->user()->Number : '') }}" autocomplete="tel" placeholder="+229 ..." required aria-invalid="{{ $errors->has('billing_phone') ? 'true' : 'false' }}">
                                        @include('front.partials.field_error', ['name' => 'billing_phone'])
                                    </div>
                                    <div class="tf-field">
                                        <label for="billing_street_address" class="tf-lable fw-medium">{{ __('Adresse') }} <span class="text-primary">*</span></label>
                                        <input type="text" id="billing_street_address" name="billing_street_address" value="{{ $bField('street_address') ?: (isset($billing) ? ($billing->Street ?? '') : '') }}" autocomplete="street-address" required aria-invalid="{{ $errors->has('billing_street_address') ? 'true' : 'false' }}">
                                        @include('front.partials.field_error', ['name' => 'billing_street_address'])
                                    </div>
                                    <div class="tf-grid-layout sm-col-2">
                                        <div class="tf-field">
                                            <label for="billing_state" class="tf-lable fw-medium">{{ __('Région / Département') }}</label>
                                            <input type="text" id="billing_state" name="billing_state" value="{{ old('billing_state', isset($billing) ? ($billing->State ?? '') : '') }}" autocomplete="address-level1">
                                            @include('front.partials.field_error', ['name' => 'billing_state'])
                                        </div>
                                        <div class="tf-field">
                                            <label for="billing_zipcode" class="tf-lable fw-medium">{{ __('Code postal') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="billing_zipcode" name="billing_zipcode" value="{{ old('billing_zipcode', isset($billing) ? ($billing->Zipcode ?? '') : '') }}" autocomplete="postal-code" required aria-invalid="{{ $errors->has('billing_zipcode') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'billing_zipcode'])
                                        </div>
                                    </div>
                                    <div class="tf-field">
                                        <label for="billing_country" class="tf-lable fw-medium">{{ __('Pays') }} <span class="text-primary">*</span></label>
                                        @php $bCountry = old('billing_country', isset($billing) ? ($billing->Country ?? '') : ''); @endphp
                                        <select id="billing_country" name="billing_country" autocomplete="country-name" required aria-invalid="{{ $errors->has('billing_country') ? 'true' : 'false' }}">
                                            <option value="">{{ __('Choisir un pays') }}</option>
                                            @foreach (country() as $cnt)
                                                <option value="{{ $cnt }}" @selected($bCountry == $cnt)>{{ $cnt }}</option>
                                            @endforeach
                                        </select>
                                        @include('front.partials.field_error', ['name' => 'billing_country'])
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Adresse de livraison --}}
                            <fieldset class="box-ip-checkout checkout-block">
                                <legend class="h5 title">{{ __('Adresse de livraison') }}</legend>
                                <div class="checkbox-wrap mb-16">
                                    <input type="checkbox" class="tf-check style-2" id="copy_address">
                                    <label for="copy_address" class="fw-medium lh-24">{{ __('Identique à l’adresse de facturation') }}</label>
                                </div>
                                <div class="form-content">
                                    <div class="tf-grid-layout sm-col-2">
                                        <div class="tf-field">
                                            <label for="shipping_name" class="tf-lable fw-medium">{{ __('Nom complet') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="shipping_name" name="shipping_name" value="{{ $sField('name') }}" required aria-invalid="{{ $errors->has('shipping_name') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'shipping_name'])
                                        </div>
                                        <div class="tf-field">
                                            <label for="shipping_email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                            <input type="email" id="shipping_email" name="shipping_email" value="{{ $sField('email') }}" required aria-invalid="{{ $errors->has('shipping_email') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'shipping_email'])
                                        </div>
                                    </div>
                                    <div class="tf-field">
                                        <label for="shipping_street_address" class="tf-lable fw-medium">{{ __('Adresse') }} <span class="text-primary">*</span></label>
                                        <input type="text" id="shipping_street_address" name="shipping_street_address" value="{{ old('shipping_street_address', isset($shipping) && $shipping ? ($shipping->Street ?? '') : '') }}" required aria-invalid="{{ $errors->has('shipping_street_address') ? 'true' : 'false' }}">
                                        @include('front.partials.field_error', ['name' => 'shipping_street_address'])
                                    </div>
                                    <div class="tf-grid-layout sm-col-2">
                                        <div class="tf-field">
                                            <label for="shipping_state" class="tf-lable fw-medium">{{ __('Région / Département') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="shipping_state" name="shipping_state" value="{{ $sField('state') }}" required aria-invalid="{{ $errors->has('shipping_state') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'shipping_state'])
                                        </div>
                                        <div class="tf-field">
                                            <label for="shipping_zipcode" class="tf-lable fw-medium">{{ __('Code postal') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="shipping_zipcode" name="shipping_zipcode" value="{{ $sField('zipcode') }}" required aria-invalid="{{ $errors->has('shipping_zipcode') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'shipping_zipcode'])
                                        </div>
                                    </div>
                                    <div class="tf-field">
                                        <label for="shipping_country" class="tf-lable fw-medium">{{ __('Pays') }} <span class="text-primary">*</span></label>
                                        @php $sCountry = old('shipping_country', isset($shipping) && $shipping ? ($shipping->Country ?? '') : ''); @endphp
                                        <select id="shipping_country" name="shipping_country" required aria-invalid="{{ $errors->has('shipping_country') ? 'true' : 'false' }}">
                                            <option value="">{{ __('Choisir un pays') }}</option>
                                            @foreach (country() as $cnt)
                                                <option value="{{ $cnt }}" @selected($sCountry == $cnt)>{{ $cnt }}</option>
                                            @endforeach
                                        </select>
                                        @include('front.partials.field_error', ['name' => 'shipping_country'])
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Paiement --}}
                            <fieldset class="box-ip-payment checkout-block">
                                <legend class="h5 title">{{ __('Mode de paiement') }}</legend>
                                <div class="payment-method-box" id="payment-method-box">
                                    @if ($razorpayOnly)
                                        <div class="payment_accordion">
                                            <label for="razorpay" class="payment_check checkbox-wrap pay-option">
                                                <input type="radio" name="payment" class="tf-check-rounded style-2 buy_now" id="razorpay" value="razorpay" checked>
                                                <span class="pay-title fw-medium">Razorpay</span>
                                            </label>
                                        </div>
                                    @else
                                        @foreach ($paymentPlatforms as $payment)
                                            @php $val = $radioValue($payment->slug); @endphp
                                            @if (in_array($payment->slug, ['fedapay', 'kkiapay', 'whatsapp', 'stripe', 'sslcommerz', 'mollie', 'paystack', 'instamojo', 'paypal', 'razorpay', 'bank']))
                                                <div class="payment_accordion">
                                                    <label for="pay-{{ $val }}" class="payment_check checkbox-wrap pay-option">
                                                        <input type="radio" name="payment" class="tf-check-rounded style-2" id="pay-{{ $val }}" value="{{ $val }}" @checked(old('payment') === $val)>
                                                        <span class="pay-title fw-medium">{{ $payLabels[$payment->slug] ?? $payment->name }}</span>
                                                        @if ($payment->image)
                                                            <img loading="lazy" width="60" height="24" src="{{ asset(IMG_PAYMENT_GATEWAY . $payment->image) }}" alt="{{ $payment->name }}" title="{{ $payment->name }}">
                                                        @endif
                                                    </label>

                                                    @if ($payment->slug === 'stripe')
                                                        <input type="hidden" name="payment_platform" id="payment_platform">
                                                        <div class="pay-extra d-none" id="stripe-area">
                                                            <label class="tf-lable fw-medium mb-8" for="cardElement">{{ __('Détails de la carte') }}</label>
                                                            <div id="cardElement"></div>
                                                            <p class="field-error" id="cardErrors" role="alert"></p>
                                                            <input type="hidden" name="payment_method" id="paymentMethod">
                                                        </div>
                                                    @endif

                                                    @if ($payment->slug === 'razorpay')
                                                        <input type="hidden" name="pay_to_razorpay" id="pay-to-razorpay"
                                                            value="{{ round(convertToINR($subtotalValue + $shippingDefault + tax_amount($subtotalValue) - $couponValue)) }}">
                                                        <input type="hidden" name="razorpay_key" id="razorpay-key" value="{{ env('RAZORPAY_KEY') }}">
                                                        <input type="hidden" name="razorpay_payment_id" id="razorpay-payment-id">
                                                    @endif

                                                    @isset($payHints[$payment->slug])
                                                        <div class="pay-extra d-none">
                                                            <p class="text-caption-01 cl-text-2">{{ $payHints[$payment->slug] }}</p>
                                                        </div>
                                                    @endisset

                                                    @if ($payment->slug === 'bank')
                                                        <div class="pay-extra d-none" id="bank-area">
                                                            <div class="tf-field">
                                                                <label for="bank-trans-num" class="tf-lable fw-medium">{{ __('Numéro de transaction') }}</label>
                                                                <input type="text" name="bank_transaction_number" id="bank-trans-num" placeholder="{{ __('Saisissez votre numéro de transaction') }}">
                                                            </div>
                                                            <p class="mt-12 text-caption-01 cl-text-2">
                                                                <strong>{{ __('Coordonnées bancaires') }}</strong><br>
                                                                {{ __('Banque') }} : {{ env('BANK_NAME') }}<br>
                                                                {{ __('N° de compte') }} : {{ env('BANK_ACCOUNT_NUMBER') }}<br>
                                                                {{ __('Titulaire') }} : {{ env('BANK_ACCOUNT_HOLDER_NAME') }}<br>
                                                                {{ __('Agence') }} : {{ env('BANK_ACCOUNT_BRANCH') }}<br>
                                                                {{ __('Code SWIFT') }} : {{ env('BANK_SWIFT_CODE') }}<br>
                                                                {{ __('Numéro de routage') }} : {{ env('BANK_ROUTING_NUMBER') }}
                                                            </p>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        @endforeach

                                        @if (env('COD_STATUS') == '1')
                                            <div class="payment_accordion">
                                                <label for="pay-COD" class="payment_check checkbox-wrap pay-option">
                                                    <input type="radio" name="payment" class="tf-check-rounded style-2" id="pay-COD" value="COD" @checked(old('payment') === 'COD')>
                                                    <span class="pay-title fw-medium">{{ env('COD_NAME') }}</span>
                                                    @if (env('COD_IMAGE'))
                                                        <img loading="lazy" width="60" height="24" src="{{ asset(IMG_PAYMENT_GATEWAY . env('COD_IMAGE')) }}" alt="{{ env('COD_NAME') }}" title="{{ env('COD_NAME') }}">
                                                    @endif
                                                </label>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                <p class="field-error" id="payment-error" role="alert">@error('payment'){{ $message }}@enderror</p>
                            </fieldset>

                            <div class="checkbox-wrap check-agree mb-20">
                                <input type="checkbox" class="tf-check style-2" id="agree" required>
                                <label for="agree" class="fw-medium lh-24">
                                    {{ __('J’accepte les') }}
                                    <a href="{{ route('terms.conditions') }}" class="text-decoration-underline link" target="_blank" rel="noopener">{{ __('conditions générales') }}</a>
                                </label>
                            </div>

                            @auth
                                <button type="submit" id="payButton" class="tf-btn animate-btn w-100">{{ __('Payer maintenant') }}</button>
                                <button type="button" id="payButtonN" class="tf-btn animate-btn w-100 d-none buy_now">{{ __('Payer maintenant') }}</button>
                            @else
                                <button type="button" class="tf-btn animate-btn w-100" data-bs-toggle="modal" data-bs-target="#sign">{{ __('Se connecter pour payer') }}</button>
                            @endauth

                            {{-- Confirmation Razorpay --}}
                            <div class="modal fade" id="show-razor-thanks" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="razorModalTitle" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content p-4">
                                        <h2 class="h5" id="razorModalTitle">{{ __('Confirmation Razorpay') }}</h2>
                                        <p>{{ __('Votre paiement est autorisé. Pour valider votre commande, cliquez sur') }} <strong>{{ __('Payer maintenant') }}</strong>.</p>
                                        <div class="text-end"><button type="submit" class="tf-btn animate-btn">{{ __('Payer maintenant') }}</button></div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="fl-sidebar-cart type-2 mt-lg-0 sticky-top">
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
                                            <img loading="lazy" width="100" height="133" src="{{ asset(ProductImage() . $item->options->image) }}" alt="{{ $item->name }}" title="{{ $item->name }}">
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

                            <form class="ip-discount-code" action="{{ route('apply.coupon') }}" method="post">
                                @csrf
                                <label for="checkout_coupon" class="visually-hidden">{{ __('Code promo') }}</label>
                                <input type="text" id="checkout_coupon" name="coupon_code" placeholder="{{ __('Ajouter un code promo') }}" value="{{ Session::get('couponCode') }}" required>
                                <button class="action tf-btn animate-btn" type="submit">{{ __('Appliquer') }}</button>
                            </form>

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

    <div id="checkout-config" hidden
        data-tax-url="{{ route('checkout.get_tax_amount') }}"
        data-stripe-key="{{ config('services.stripe.key') }}"
        data-user-name="{{ auth()->check() ? auth()->user()->name : '' }}"
        data-user-email="{{ auth()->check() ? auth()->user()->email : '' }}"
        data-msg-required="{{ __('Veuillez remplir tous les champs obligatoires et accepter les conditions.') }}"
        data-msg-payment="{{ __('Veuillez choisir un mode de paiement.') }}"></div>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="https://js.stripe.com/v3/"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    {{-- Intégration SSLCommerz (chargée uniquement sur la page de paiement) --}}
    <script>
        (function(window, document) {
            var loader = function() {
                var script = document.createElement("script"),
                    tag = document.getElementsByTagName("script")[0];
                script.src = "{{ env('APP_DEMO') == true ? 'https://sandbox.sslcommerz.com/embed.min.js' : 'https://seamless-epay.sslcommerz.com/embed.min.js' }}?" + Math.random().toString(36).substring(7);
                tag.parentNode.insertBefore(script, tag);
            };
            window.addEventListener ? window.addEventListener("load", loader, false) : window.attachEvent("onload", loader);
        })(window, document);
    </script>
    <script src="{{ asset('frontend/amerce/js/pages/checkout.js') }}"></script>
@endpush
