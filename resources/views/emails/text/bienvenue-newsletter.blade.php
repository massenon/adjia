@extends('emails.text.layout')
@section('content')
Bienvenue chez {!! $brand->name !!}.

Merci de vous être inscrit. Vous recevrez de temps en temps nos nouvelles créations et nos idées de personnalisation : enseignes, trophées, plaques et décoration sur mesure.

Un projet en tête ? Parcourez la boutique, ou décrivez-nous votre idée : nous la rendons concrète avec vous.

Découvrir la boutique : {!! $ctaUrl !!}
@if ($quoteUrl)
Demander un devis sur WhatsApp : {!! $quoteUrl !!}
@endif
@endsection
