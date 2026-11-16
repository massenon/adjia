@extends('emails.text.layout')
@section('content')
Votre demande d'inscription est enregistrée.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, merci pour votre intérêt. Nous avons bien reçu votre demande pour la formation suivante. Un membre de l'équipe vous contacte pour confirmer la date et les modalités.

Formation : {!! $formation !!}
@if ($duree)Durée : {!! $duree !!}
@endif
@if ($session)Session souhaitée : {!! $session !!}
@endif
@if ($lieu)Lieu : {!! $lieu !!}
@endif
@if ($prix)Prix indicatif : {!! $prix !!}
@endif

Votre inscription n'est définitive qu'après confirmation de notre part.

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
