@extends('emails.text.layout')
@section('content')
Bon de commande {!! $numero !!}

Bonjour{!! $contact !== '' ? ' ' . $contact : '' !!}, veuillez trouver ci-joint notre bon de commande {!! $numero !!} d'un montant de {!! $total !!}@if ($livraison), avec une livraison souhaitée le {!! $livraison !!}@endif.

@foreach ($lignes as $ligne)
- {!! $ligne['designation'] !!} : {!! $ligne['quantite'] !!} à {!! $ligne['prix'] !!}
@endforeach

Merci de confirmer la réception de ce bon et la date de livraison en répondant à cet e-mail.
@endsection
