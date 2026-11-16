@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">Bon de commande {{ $numero }}</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $contact !== '' ? ' ' . $contact : '' }}, veuillez trouver ci-joint notre bon de commande {{ $numero }} d’un montant de <strong>{{ $total }}</strong>@if ($livraison), avec une livraison souhaitée le {{ $livraison }}@endif.</p>
    <ul style="margin:0 0 16px;padding:0 0 0 20px;">
        @foreach ($lignes as $ligne)
            <li style="margin:0 0 4px;">{{ $ligne['designation'] }} : {{ $ligne['quantite'] }} à {{ $ligne['prix'] }}</li>
        @endforeach
    </ul>
    <p style="margin:0 0 8px;">Merci de confirmer la réception de ce bon et la date de livraison en répondant à cet e-mail.</p>
@endsection
