@extends('front.layouts.master')
@section('title', $title)
@section('description', $description)
@section('keywords', $keywords)
@section('robots', 'noindex,nofollow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Paiement KKiaPay'),
        'crumbs' => [[__('Paiement'), null]],
        'lead' => __('Commande :number — montant à régler : :amount FCFA.', ['number' => $order->Order_Number, 'amount' => number_format($amount, 0, ',', ' ')]),
    ])

    <section class="flat-spacing-2">
        <div class="container text-center">
            <p class="cl-text-2 mb-20">{{ __('La fenêtre de paiement KKiaPay s’ouvre automatiquement. Si ce n’est pas le cas, utilisez le bouton ci-dessous.') }}</p>
            <button type="button" id="kkiapay-open" class="tf-btn animate-btn">{{ __('Payer avec KKiaPay') }}</button>
            <p class="field-error mt-16" id="kkiapay-error" role="alert"></p>
        </div>
    </section>

    <div id="kkiapay-config" hidden
        data-amount="{{ $amount }}"
        data-key="{{ $publicKey }}"
        data-sandbox="{{ $sandbox ? 'true' : 'false' }}"
        data-reference="{{ $order->Order_Number }}"
        data-verify-url="{{ route('payments.kkiapay.verify', $order->Order_Number) }}"
        data-msg-failed="{{ __('Le paiement a échoué ou a été annulé. Vous pouvez réessayer.') }}"
        data-msg-unconfirmed="{{ __('Paiement non confirmé pour le moment. Contactez-nous si vous avez été débité.') }}"></div>
@endsection
@push('post_script')
    <script src="https://cdn.kkiapay.me/k.js"></script>
    <script src="{{ asset('frontend/amerce/js/pages/kkiapay.js') }}"></script>
@endpush
