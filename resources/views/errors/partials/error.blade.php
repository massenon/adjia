{{-- Vars : $code, $heading, $message, $showImage (bool) --}}
<section class="section-404 flat-spacing">
    <div class="container">
        <div class="row">
            @if (!empty($showImage))
                <div class="col-md-8 offset-md-2 col-sm-10 offset-sm-1">
                    <div class="image">
                        <img loading="lazy" width="930" height="579" src="{{ asset('frontend/amerce/images/section/404.svg') }}"
                            alt="{{ __('Illustration : page introuvable') }}" title="{{ __('Page introuvable') }}">
                    </div>
                </div>
            @endif
            <div class="col-12">
                <div class="wrap">
                    <div class="content text-center">
                        <p class="error-code cl-text-3 fw-semibold">{{ __('Erreur') }} {{ $code }}</p>
                        <h1 class="title h2">{{ $heading }}</h1>
                        <p class="sub-title cl-text-2">{{ $message }}</p>
                    </div>
                    <div class="group-btn">
                        <a href="{{ url('/') }}" class="tf-btn animate-btn">{{ __('Retour à l’accueil') }}</a>
                        @if (Route::has('all.product'))
                            <a href="{{ route('all.product') }}" class="tf-btn btn-stroke">{{ __('Voir nos produits') }}</a>
                        @endif
                        @if (Route::has('contact.us'))
                            <a href="{{ route('contact.us') }}" class="tf-btn btn-stroke">{{ __('Nous contacter') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
