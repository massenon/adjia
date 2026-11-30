@extends('emails.text.layout')
@section('content')
@if ($mode === 'relance')
Un rappel pour votre facture pro forma {!! $numero !!}.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, sauf erreur de notre part, la facture pro forma {!! $numero !!} reste à régler. Montant restant dû : {!! $montant !!}@if ($echeance) (échéance du {!! $echeance !!})@endif.

Si le paiement est déjà parti, merci d'ignorer ce message. La facture pro forma est jointe à cet e-mail au format PDF.
@else
Votre {!! $typeLabel !!} {!! $numero !!}.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, vous trouverez ci-joint votre {!! $typeLabel !!} {!! $numero !!} d'un montant de {!! $montant !!}@if ($echeance), {!! $estDevis ? 'valable jusqu\'au' : 'à régler avant le' !!} {!! $echeance !!}@endif.
@endif

@if ($mention)
{!! $mention !!}

@endif
{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
