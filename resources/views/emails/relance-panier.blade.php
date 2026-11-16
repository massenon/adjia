@extends('emails.layouts.base')
@section('content')
    @if ($step === 1)
        <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Votre sélection est prête.</h1>
        <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, vous aviez choisi ces articles. Nous avons conservé votre panier pour que vous repreniez là où vous vous êtes arrêté.</p>
    @elseif ($step === 2)
        <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Une question avant de commander ?</h1>
        <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, chaque projet est particulier. Dimensions, couleurs, texte à graver, délai : notre atelier vous répond et ajuste avec vous.</p>
    @else
        <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Votre sélection vous attend toujours.</h1>
        <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, c’est notre dernier message au sujet de ce panier. Il reste disponible dans la boutique, à votre rythme.</p>
    @endif

    @include('emails.partials.items', ['items' => $items, 'totals' => $totals])

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => 'Finaliser ma commande'])

    @if ($whatsappUrl)
        <p style="margin:16px 0 0;font-size:15px;">Besoin d’aide ? <a class="brand-link" href="{{ $whatsappUrl }}" style="color:#986848;font-weight:700;">Écrivez-nous sur WhatsApp</a>@if ($quoteUrl) ou <a class="brand-link" href="{{ $quoteUrl }}" style="color:#986848;font-weight:700;">demandez un devis pour cette sélection</a>@endif.</p>
    @endif
    <p class="txt-soft" style="margin:12px 0 0;color:#6b7089;font-size:14px;">Vous pouvez aussi répondre à cet e-mail : une personne de l’atelier vous lit.</p>
@endsection
