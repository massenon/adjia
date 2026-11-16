@extends('emails.text.layout')
@section('content')
Paiement reçu, merci{!! $firstName !== '' ? ' ' . $firstName : '' !!}.

Nous avons bien reçu votre règlement de {!! $amount !!} pour la commande n° {!! $order->Order_Number !!}. Notre atelier peut maintenant lancer la fabrication.

@include('emails.text.items', ['items' => $items, 'totals' => $totals])

Conservez ce message : il vous sert de reçu. Nous vous écrirons à chaque étape, de la fabrication à la livraison.

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
