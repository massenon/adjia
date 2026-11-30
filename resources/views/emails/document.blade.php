@extends('emails.layouts.base')
@section('content')
    @if ($mode === 'relance')
        <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Un rappel pour votre facture pro forma {{ $numero }}.</h1>
        <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, sauf erreur de notre part, la facture pro forma {{ $numero }} reste à régler. Montant restant dû : <strong>{{ $montant }}</strong>@if ($echeance) (échéance du {{ $echeance }})@endif.</p>
        <p style="margin:0 0 8px;">Si le paiement est déjà parti, merci d’ignorer ce message. La facture pro forma est jointe à cet e-mail au format PDF, avec nos coordonnées de paiement.</p>
    @else
        <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Votre {{ $typeLabel }} {{ $numero }}.</h1>
        <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, vous trouverez ci-joint votre {{ $typeLabel }} {{ $numero }} d’un montant de <strong>{{ $montant }}</strong>@if ($echeance), {{ $estDevis ? 'valable jusqu’au' : 'à régler avant le' }} {{ $echeance }}@endif.</p>
        @if ($estDevis)
            <p style="margin:0 0 8px;">Vous pouvez le consulter en ligne et l’accepter en un clic depuis le bouton ci-dessous.</p>
        @endif
    @endif

    @if ($mention)<p style="margin:0 0 8px;font-size:13px;color:#5B6066;">{{ $mention }}</p>@endif

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])

    <p style="margin:16px 0 0;font-size:14px;">Une question ? @if ($whatsappUrl)<a href="{{ $whatsappUrl }}" style="color:#986848;">Écrivez-nous sur WhatsApp</a> ou @endif répondez simplement à cet e-mail.</p>
@endsection
