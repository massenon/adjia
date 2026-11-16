@extends('emails.text.layout')
@section('content')
Votre demande de devis est bien reçue.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, merci de votre confiance. Nous étudions votre projet et revenons vers vous avec un devis détaillé et gratuit.

Votre demande :
Service : {!! $service !!}
@if ($produit)
Produit : {!! $produit !!}
@endif
@if ($dimensions)
Dimensions / quantité : {!! $dimensions !!}
@endif
@if ($messageText !== '')
{!! \Illuminate\Support\Str::limit($messageText, 600) !!}
@endif

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
