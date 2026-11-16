@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">{{ $title }}</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, voici où en est votre commande <strong>n° {{ $order->Order_Number }}</strong>.</p>
    <p style="margin:0 0 8px;">{{ $lead }}</p>

    @include('emails.partials.steps', ['current' => $currentStep, 'steps' => $steps])
    @include('emails.partials.items', ['items' => $items, 'totals' => $totals])

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
@endsection
