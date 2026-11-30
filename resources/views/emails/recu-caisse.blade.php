@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Merci pour votre achat.</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, voici le reçu de votre achat {{ $ticket }} d’un montant de <strong>{{ $montant }}</strong>. Il est joint à ce message au format PDF.</p>
    <p style="margin:0 0 8px;">Votre facture {{ $facture }} reste consultable en ligne à tout moment depuis le bouton ci-dessous.</p>

    @if ($mention)<p style="margin:0 0 8px;font-size:13px;color:#5B6066;">{{ $mention }}</p>@endif

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])

    <p style="margin:16px 0 0;font-size:14px;">Une question ? @if ($whatsappUrl)<a href="{{ $whatsappUrl }}" style="color:#986848;">Écrivez-nous sur WhatsApp</a> ou @endif répondez simplement à cet e-mail.</p>
@endsection
