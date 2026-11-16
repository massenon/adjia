@extends('emails.text.layout')
@section('content')
Nous avons bien reçu votre message.

Bonjour{!! $firstName !== '' ? ' ' . $firstName : '' !!}, merci de nous avoir écrit. Un membre de l'équipe lit votre demande et vous répond dès que possible.

Votre message :
{!! \Illuminate\Support\Str::limit($messageText, 600) !!}

Pour avancer plus vite, vous pouvez nous préciser l'usage prévu, les dimensions souhaitées et, si vous en avez un, un visuel ou un logo.

{!! $ctaLabel !!} : {!! $ctaUrl !!}
@endsection
