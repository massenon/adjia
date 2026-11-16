@extends('emails.text.layout')
@section('content')
Votre commande vous plaît-elle ?

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, votre commande n° {!! $order->Order_Number !!} est livrée. Votre retour compte pour nous, et il aide les prochains clients à bien choisir.

Cela prend une minute : une note de 1 à 5 étoiles et quelques mots. Nous lisons chaque avis, qu'il soit enthousiaste ou critique.

Donner mon avis : {!! $ctaUrl !!}
@foreach (array_slice($products, 1) as $product)
- {!! $product['name'] !!} : {!! $product['url'] !!}
@endforeach

Un souci avec votre commande ? Répondez à cet e-mail avant de noter : nous préférons le régler avec vous.
@endsection
