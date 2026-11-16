@extends('emails.text.layout')
@section('content')
Alertes de stock et d'achats

Voici les points qui demandent votre attention aujourd'hui.
@foreach ($groupes as $groupe)

{!! $groupe['titre'] !!}
@foreach ($groupe['lignes'] as $ligne)
- {!! $ligne['libelle'] !!} : {!! $ligne['detail'] !!}
  {!! $ligne['url'] !!}
@endforeach
@endforeach

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
