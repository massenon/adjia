@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">Votre commande vous plaît-elle ?</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, votre commande <strong>n° {{ $order->Order_Number }}</strong> est livrée. Votre retour compte pour nous, et il aide les prochains clients à bien choisir.</p>
    <p style="margin:0 0 8px;">Cela prend une minute : une note de 1 à 5 étoiles et quelques mots. Nous lisons chaque avis, qu’il soit enthousiaste ou critique.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => 'Donner mon avis'])

    @if (count($products) > 1)
        <p style="margin:16px 0 4px;font-size:15px;">Votre commande contenait aussi :</p>
        <ul style="margin:0;padding-left:20px;font-size:15px;">
            @foreach (array_slice($products, 1) as $product)
                <li><a class="brand-link" href="{{ $product['url'] }}" style="color:#2F3BA2;">{{ $product['name'] }}</a></li>
            @endforeach
        </ul>
    @endif
    <p class="txt-soft" style="margin:16px 0 0;color:#6b7089;font-size:14px;">Un souci avec votre commande ? Répondez à cet e-mail avant de noter : nous préférons le régler avec vous.</p>
@endsection
