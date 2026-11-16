@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#986848;">Votre demande de devis est bien reçue.</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, merci de votre confiance. Nous étudions votre projet et revenons vers vous avec un devis détaillé et gratuit.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-soft" style="margin:16px 0;background-color:#f3f4fa;border-radius:8px;">
        <tr>
            <td class="txt" style="padding:14px 16px;font:14px/22px Arial,Helvetica,sans-serif;">
                <strong>Votre demande</strong><br>
                Service : {{ $service }}<br>
                @if ($produit) Produit : {{ $produit }}<br> @endif
                @if ($dimensions) Dimensions / quantité : {{ $dimensions }}<br> @endif
                @if ($messageText !== '') {!! nl2br(e(\Illuminate\Support\Str::limit($messageText, 600))) !!} @endif
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px;">Pour aller plus vite, vous pouvez nous répondre avec un visuel ou un logo, ou nous écrire directement sur WhatsApp.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
@endsection
