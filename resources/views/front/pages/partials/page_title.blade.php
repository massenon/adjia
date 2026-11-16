{{-- Entete de page Amerce : fil d'Ariane + H1 unique. Vars: $crumbs [[label, url|null]...], $h1, $lead (optionnel) --}}
<section class="section-page-title text-center flat-spacing-2 pb-0">
    <div class="container">
        <div class="main-page-title">
            <nav class="breadcrumbs" aria-label="{{ __('Fil d’Ariane') }}">
                @foreach ($crumbs as $crumb)
                    @if (!$loop->first)
                        <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                    @endif
                    @if (!empty($crumb[1]) && !$loop->last)
                        <a href="{{ $crumb[1] }}" class="text-caption-01 cl-text-3 link">{{ $crumb[0] }}</a>
                    @else
                        <p class="text-caption-01" aria-current="page">{{ $crumb[0] }}</p>
                    @endif
                @endforeach
            </nav>
            <h1 class="h3">{{ $h1 }}</h1>
            @if (!empty($lead))
                <p class="text-body-1 cl-text-2">{{ $lead }}</p>
            @endif
        </div>
    </div>
</section>
