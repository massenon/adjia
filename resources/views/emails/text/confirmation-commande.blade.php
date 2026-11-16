@extends('emails.text.layout')
@section('content')
Merci{!! $firstName !== '' ? ', ' . $firstName : '' !!}, votre commande est enregistrée.

Votre commande n° {!! $order->Order_Number !!} est entre les mains de notre atelier d'Abomey-Calavi.

@include('emails.text.items', ['items' => $items, 'totals' => $totals])

Mode choisi : {!! $paymentLabel !!}.

La suite :
1. {!! $awaitingPayment ? 'Vous finalisez votre règlement (Mobile Money, carte ou WhatsApp selon votre choix).' : 'Votre règlement est reçu.' !!}
2. Nous fabriquons votre commande dans notre atelier.
3. Nous vous prévenons à chaque étape : expédition puis livraison.

{!! $ctaLabel !!} : {!! $ctaUrl !!}

Une question sur votre commande ? Répondez simplement à cet e-mail.
@endsection
