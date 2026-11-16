@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Alertes de stock et d’achats</h1>
    <p style="margin:0 0 16px;">Voici les points qui demandent votre attention aujourd’hui.</p>
    @foreach ($groupes as $groupe)
        <h2 style="margin:20px 0 8px;font:700 18px/24px Arial,Helvetica,sans-serif;color:#101010;">{{ $groupe['titre'] }}</h2>
        <ul style="margin:0;padding:0 0 0 20px;">
            @foreach ($groupe['lignes'] as $ligne)
                <li style="margin:0 0 8px;"><a href="{{ $ligne['url'] }}" style="color:#986848;font-weight:700;">{{ $ligne['libelle'] }}</a><br>{{ $ligne['detail'] }}</li>
            @endforeach
        </ul>
    @endforeach

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
    <p style="margin:16px 0 0;font-size:14px;">Chaque alerte n’est rappelée qu’une fois par jour tant que sa situation ne change pas.</p>
@endsection
