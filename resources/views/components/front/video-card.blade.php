@props(['realisation', 'testimonial' => false])
@php
    $r = $realisation;
    $label = $r->titre;
    $poster = $r->affiche ? \App\Support\ResponsiveImage::url($r->affiche, 480) : null;
@endphp
{{-- Carte vidéo : l'affiche (data-poster) est chargée par realisations.js à l'approche du viewport ; lecture au clic (preload="none", jamais d'autoplay). La citation et le client ne s'affichent que s'ils sont renseignés. --}}
<figure class="video-card {{ $testimonial ? 'video-card-testimonial' : '' }}" data-categorie="{{ $r->categorie }}">
    <div class="video-card-media" @if ($r->largeur && $r->hauteur) style="aspect-ratio: {{ $r->largeur }} / {{ $r->hauteur }}" @endif>
        <video controls playsinline preload="none" @if ($poster) data-poster="{{ $poster }}" @endif
            @if ($r->largeur && $r->hauteur) width="{{ $r->largeur }}" height="{{ $r->hauteur }}" @endif
            aria-label="{{ $label }}" title="{{ $label }}">
            <source src="{{ $r->urlFichier() }}" type="{{ $r->typeMime() }}">
            {{ __('Votre navigateur ne lit pas cette vidéo.') }} <a href="{{ $r->urlFichier() }}" aria-label="{{ __('Télécharger la vidéo : :t', ['t' => $label]) }}">{{ __('Télécharger la vidéo') }}</a>
        </video>
    </div>
    <figcaption class="video-card-body">
        <span class="video-card-tag">{{ $r->libelleCategorie() }}</span>
        <h3 class="h6 video-card-title">{{ $r->titre }}</h3>
        @if (filled($r->citation))
            <blockquote class="video-card-quote"><p>{{ $r->citation }}</p></blockquote>
        @elseif (filled($r->description))
            <p class="text-caption-01 cl-text-2 mb-0">{{ $r->description }}</p>
        @endif
        @if (filled($r->client_nom))
            <p class="video-card-author mb-0"><strong>{{ $r->client_nom }}</strong>@if (filled($r->client_fonction))<span class="cl-text-2">, {{ $r->client_fonction }}</span>@endif</p>
        @endif
    </figcaption>
</figure>
