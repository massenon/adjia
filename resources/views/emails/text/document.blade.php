@extends('emails.text.layout')
@section('content')
@if ($mode === 'relance')
Un rappel pour votre facture {!! $numero !!}.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, sauf erreur de notre part, la facture {!! $numero !!} reste à régler. Montant restant dû : {!! $montant !!}@if ($echeance) (échéance du {!! $echeance !!})@endif.

Si le paiement est déjà parti, merci d'ignorer ce message. La facture est jointe à cet e-mail au format PDF.
@else
Votre {!! $typeLabel !!} {!! $numero !!}.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, vous trouverez ci-joint votre {!! $typeLabel !!} {!! $numero !!} d'un montant de {!! $montant !!}@if ($echeance), {!! $estDevis ? 'valable jusqu\'au' : 'à régler avant le' !!} {!! $echeance !!}@endif.
@endif

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
