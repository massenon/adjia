@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Bienvenue chez {{ $brand->name }}.</h1>
    <p style="margin:0 0 8px;">Merci de vous être inscrit. Vous recevrez de temps en temps nos nouvelles créations et nos idées de personnalisation : enseignes, trophées, plaques et décoration sur mesure.</p>
    <p style="margin:0 0 8px;">Un projet en tête ? Parcourez la boutique, ou décrivez-nous votre idée : nous la rendons concrète avec vous.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => 'Découvrir la boutique'])

    @if ($quoteUrl)
        <p style="margin:16px 0 0;font-size:15px;">Vous préférez en parler ? <a class="brand-link" href="{{ $quoteUrl }}" style="color:#986848;font-weight:700;">Demandez un devis sur WhatsApp</a>.</p>
    @endif
@endsection
