{{-- Gabarit commun des pages legales. Vars: $h1, $lead, $location (CutomerService), $crumbLabel --}}
@include('front.pages.partials.heading_shift')
@php $cs = CutomerServiceContent($location); @endphp
@include('front.pages.partials.page_title', ['crumbs' => [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [$crumbLabel, null]], 'h1' => $h1, 'lead' => $lead])
<section class="flat-spacing">
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-3">@include('front.pages.partials.customer_menu')</div>
            <div class="col-lg-9">
                <div class="legal-content">
                    @if ($cs && trim(strip_tags(langConverter($cs->en_description, $cs->fr_description) ?: $cs->en_description)))
                        {!! adjia_shift_headings(langConverter($cs->en_description, $cs->fr_description) ?: $cs->en_description) !!}
                    @else
                        <p class="cl-text-2">{{ __('Ce contenu sera bientôt disponible. Pour toute question, contactez-nous.') }}</p>
                    @endif
                    <p class="mt-4"><a href="{{ route('contact.us') }}" class="link-underline link">{{ __('Une question sur ce sujet ? Écrivez-nous') }}</a>
                        · <a href="{{ route('faq') }}" class="link-underline link">{{ __('Consulter la FAQ') }}</a>
                        · <a href="{{ route('all.product') }}" class="link-underline link">{{ __('Découvrir nos produits') }}</a></p>
                </div>
            </div>
        </div>
    </div>
</section>
