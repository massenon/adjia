@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">Paiement reçu, merci{{ $firstName !== '' ? ' ' . $firstName : '' }}.</h1>
    <p style="margin:0 0 16px;">Nous avons bien reçu votre règlement de <strong>{{ $amount }}</strong> pour la commande <strong>n° {{ $order->Order_Number }}</strong>. Notre atelier peut maintenant lancer la fabrication.</p>

    @include('emails.partials.items', ['items' => $items, 'totals' => $totals])

    <p style="margin:0 0 8px;">Conservez ce message : il vous sert de reçu. Nous vous écrirons à chaque étape, de la fabrication à la livraison.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
@endsection
