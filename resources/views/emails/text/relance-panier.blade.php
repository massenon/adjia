@extends('emails.text.layout')
@section('content')
@if ($step === 1)
Votre sélection est prête.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, vous aviez choisi ces articles. Nous avons conservé votre panier pour que vous repreniez là où vous vous êtes arrêté.
@elseif ($step === 2)
Une question avant de commander ?

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, chaque projet est particulier. Dimensions, couleurs, texte à graver, délai : notre atelier vous répond et ajuste avec vous.
@else
Votre sélection vous attend toujours.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, c'est notre dernier message au sujet de ce panier. Il reste disponible dans la boutique, à votre rythme.
@endif

@include('emails.text.items', ['items' => $items, 'totals' => $totals])

Finaliser ma commande : {!! $ctaUrl !!}
@if ($whatsappUrl)

Besoin d'aide ? WhatsApp : {!! $whatsappUrl !!}
@endif
@if ($quoteUrl)
Demander un devis pour cette sélection : {!! $quoteUrl !!}
@endif

Vous pouvez aussi répondre à cet e-mail : une personne de l'atelier vous lit.
@endsection
