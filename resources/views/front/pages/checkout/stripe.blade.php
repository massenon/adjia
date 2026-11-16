@extends('front.layouts.master')
@section('title', $title ?? __('Paiement par carte'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Paiement par carte'),
        'crumbs' => [[__('Paiement'), route('checkout')], [__('Carte bancaire'), null]],
    ])
    <section class="flat-spacing-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <form method="post" action="{{ route('checkout.order') }}" id="paymentForm" class="tf-checkout-cart-main">
                        @csrf
                        <fieldset class="checkout-block">
                            <legend class="h5 title">{{ __('Carte bancaire (Stripe)') }}</legend>
                            <input type="hidden" name="payment" value="creditcard">
                            <input type="hidden" name="payment_platform" id="payment_platform" value="2">
                            <div class="pay-extra" id="stripe-area">
                                @includeIf('components.stripe-collapse')
                            </div>
                        </fieldset>
                        <div class="checkbox-wrap check-agree mb-20">
                            <input type="checkbox" class="tf-check style-2" id="agree" required>
                            <label for="agree" class="fw-medium lh-24">
                                {{ __('J’accepte les') }}
                                <a href="{{ route('terms.conditions') }}" class="text-decoration-underline link">{{ __('conditions générales') }}</a>
                            </label>
                        </div>
                        <button type="submit" id="payButton" class="tf-btn animate-btn w-100">{{ __('Payer maintenant') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <div id="checkout-config" hidden
        data-tax-url="{{ route('checkout.get_tax_amount') }}"
        data-stripe-key="{{ config('services.stripe.key') }}"
        data-user-name="{{ auth()->check() ? auth()->user()->name : '' }}"
        data-user-email="{{ auth()->check() ? auth()->user()->email : '' }}"></div>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        // Page Stripe autonome : monte la carte immédiatement.
        window.addEventListener('load', function () {
            var el = document.getElementById('checkout-config');
            var stripe = Stripe(el.dataset.stripeKey);
            var card = stripe.elements({ locale: 'fr' }).create('card', { hidePostalCode: true });
            card.mount('#cardElement');
            var form = document.getElementById('paymentForm');
            document.getElementById('payButton').addEventListener('click', function (e) {
                if (!form.checkValidity()) { return; }
                e.preventDefault();
                stripe.createPaymentMethod('card', card, { billing_details: { name: el.dataset.userName, email: el.dataset.userEmail } })
                    .then(function (res) {
                        if (res.error) { document.getElementById('cardErrors').textContent = res.error.message; return; }
                        document.getElementById('paymentMethod').value = res.paymentMethod.id;
                        form.submit();
                    });
            });
        });
    </script>
@endpush
