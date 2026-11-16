@extends('emails.text.layout')
@section('content')
{!! $title !!}

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, voici où en est votre commande n° {!! $order->Order_Number !!}.
{!! $lead !!}

Étape actuelle : {!! $steps[$currentStep - 1] !!} ({!! $currentStep !!}/{!! count($steps) !!}).

@include('emails.text.items', ['items' => $items, 'totals' => $totals])

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
