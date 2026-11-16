@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">Merci{{ $firstName !== '' ? ', ' . $firstName : '' }}, votre commande est enregistrée.</h1>
    <p style="margin:0 0 16px;">Votre commande <strong>n° {{ $order->Order_Number }}</strong> est entre les mains de notre atelier d’Abomey-Calavi. Voici le récapitulatif.</p>

    @include('emails.partials.items', ['items' => $items, 'totals' => $totals])

    <p class="txt-soft" style="margin:0 0 16px;color:#6b7089;font-size:14px;">Mode choisi : {{ $paymentLabel }}.</p>

    <h2 style="margin:24px 0 4px;font:700 18px/24px Arial,Helvetica,sans-serif;">La suite en trois étapes</h2>
    @include('emails.partials.steps', ['current' => $awaitingPayment ? 1 : 2, 'steps' => [
        $awaitingPayment ? 'Vous finalisez votre règlement (Mobile Money, carte ou WhatsApp selon votre choix).' : 'Votre règlement est reçu.',
        'Nous fabriquons votre commande dans notre atelier.',
        'Nous vous prévenons à chaque étape : expédition puis livraison.',
    ]])

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
    <p class="txt-soft" style="margin:16px 0 0;color:#6b7089;font-size:14px;">Une question sur votre commande ? Répondez simplement à cet e-mail.</p>
@endsection
