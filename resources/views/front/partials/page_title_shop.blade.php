{{-- En-tête de page Amerce : fil d'Ariane + H1 unique. Params : $h1, $crumbs (tableau [label, url|null]), $lead --}}
<section class="section-page-title text-center flat-spacing-2 pb-0">
    <div class="container">
        <div class="main-page-title">
            <nav class="breadcrumbs" aria-label="{{ __("Fil d'Ariane") }}">
                <a href="{{ route('front') }}" class="text-caption-01 cl-text-3 link">{{ __('Accueil') }}</a>
                @foreach ($crumbs ?? [] as $crumb)
                    <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                    @if (!empty($crumb[1]))
                        <a href="{{ $crumb[1] }}" class="text-caption-01 cl-text-3 link">{{ $crumb[0] }}</a>
                    @else
                        <span class="text-caption-01" aria-current="page">{{ $crumb[0] }}</span>
                    @endif
                @endforeach
            </nav>
            <h1 class="h3 letter-space-0">{{ $h1 }}</h1>
            @if (!empty($lead))
                <p class="text-body-1 cl-text-2">{{ $lead }}</p>
            @endif
        </div>
    </div>
</section>
