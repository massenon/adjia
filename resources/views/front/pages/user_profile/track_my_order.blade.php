@extends('front.layouts.master')
@section('title', $title ?? __('Suivi de commande'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Suivi de commande'),
        'crumbs' => [[__('Mon compte'), route('user.profile')], [__('Mes commandes'), route('user.profile.myOrder')], [$order->Order_Number, null]],
        'lead' => __('Commande n°') . ' ' . $order->Order_Number,
    ])
    <section class="flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-xl-3">
                    @include('front.layouts.include.user_profile_sidebar', ['menu' => 'order'])
                </div>
                <div class="col-lg-8 ms-auto">
                    <div class="my-account-content">
                        <h2 class="account-title h4">{{ __('État de la commande') }} @include('front.partials.order_status', ['status' => $order->Order_Status])</h2>
                        @include('front.partials.order_progress', ['order' => $order])
                        @include('front.partials.order_lines', ['order' => $order, 'withReview' => $order->Order_Status == ORDER_DELIVERED])
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($order->Order_Status == ORDER_DELIVERED)
        @foreach ($order->order_details as $d)
            @php $rname = $d->product ? langConverter($d->product->en_Product_Name, $d->product->fr_Product_Name) : ''; @endphp
            <div class="modal fade" id="writeReviewModal{{ $d->id }}" tabindex="-1" aria-labelledby="reviewTitle{{ $d->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content p-4">
                        <div class="d-flex justify-content-between align-items-start mb-16">
                            <h2 class="h5" id="reviewTitle{{ $d->id }}">{{ __('Votre avis sur') }} {{ $rname }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"></button>
                        </div>
                        <form method="POST" action="{{ route('user.profile.review_store') }}" class="form-log">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $d->Product_Id }}">
                            <div class="form-content">
                                <fieldset class="tf-field">
                                    <label for="rating{{ $d->id }}" class="tf-lable fw-medium">{{ __('Note') }} <span class="text-primary">*</span></label>
                                    <select id="rating{{ $d->id }}" name="rating" required>
                                        <option value="">{{ __('Choisir une note') }}</option>
                                        <option value="5">{{ __('5 - Excellent') }}</option>
                                        <option value="4">{{ __('4 - Très bien') }}</option>
                                        <option value="3">{{ __('3 - Bien') }}</option>
                                        <option value="2">{{ __('2 - Décevant') }}</option>
                                        <option value="1">{{ __('1 - Mauvais') }}</option>
                                    </select>
                                </fieldset>
                                <fieldset class="tf-field">
                                    <label for="feedback{{ $d->id }}" class="tf-lable fw-medium">{{ __('Votre commentaire') }} <span class="text-primary">*</span></label>
                                    <textarea id="feedback{{ $d->id }}" name="feedback" rows="4" required></textarea>
                                </fieldset>
                            </div>
                            <button type="submit" class="tf-btn animate-btn">{{ __('Envoyer mon avis') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
