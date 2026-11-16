@extends('emails.layouts.base')
@section('content')
    <h1 style="margin:0 0 16px;font:700 28px/34px Arial,Helvetica,sans-serif;color:#2F3BA2;">Nous avons bien reçu votre message.</h1>
    <p style="margin:0 0 8px;">Bonjour{{ $firstName !== '' ? ' ' . $firstName : '' }}, merci de nous avoir écrit. Un membre de l’équipe lit votre demande et vous répond dès que possible.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-soft" style="margin:16px 0;background-color:#f3f4fa;border-radius:8px;">
        <tr>
            <td class="txt" style="padding:14px 16px;font:14px/22px Arial,Helvetica,sans-serif;">
                <strong>Votre message</strong><br>
                {!! nl2br(e(\Illuminate\Support\Str::limit($messageText, 600))) !!}
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px;">Pour avancer plus vite, vous pouvez nous préciser l’usage prévu, les dimensions souhaitées et, si vous en avez un, un visuel ou un logo.</p>

    @include('emails.partials.button', ['url' => $ctaUrl, 'label' => $ctaLabel])
@endsection
