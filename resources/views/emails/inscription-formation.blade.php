@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Votre demande d’inscription est enregistrée.</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, merci pour votre intérêt. Nous avons bien reçu votre demande pour la formation suivante. Un membre de l’équipe vous contacte pour confirmer la date et les modalités.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-soft" style="margin:16px 0;background-color:#f3f4fa;border-radius:8px;">
        <tr>
            <td class="txt" style="padding:14px 16px;font:14px/22px Arial,Helvetica,sans-serif;">
                <strong>{{ $formation }}</strong><br>
                @if ($duree) Durée : {{ $duree }}<br> @endif
                @if ($session) Session souhaitée : {{ $session }}<br> @endif
                @if ($lieu) Lieu : {{ $lieu }}<br> @endif
                @if ($prix) Prix indicatif : {{ $prix }}<br> @endif
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px;">Votre inscription n’est définitive qu’après confirmation de notre part. Une question ? Répondez à ce message ou écrivez-nous sur WhatsApp.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
@endsection
