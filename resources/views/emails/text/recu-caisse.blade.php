@extends('emails.text.layout')
@section('content')
Merci pour votre achat.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, voici le reçu de votre achat {!! $ticket !!} d'un montant de {!! $montant !!}. Il est joint à ce message au format PDF.

Votre facture {!! $facture !!} reste consultable en ligne : {!! $ctaUrl !!}
@endsection
