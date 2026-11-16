<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Réinitialisation du mot de passe') }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #222;">
    <h1 style="font-size: 20px;">{{ __('Réinitialisation du mot de passe') }}</h1>
    <p>{{ __('Vous avez demandé à réinitialiser votre mot de passe Adjia Company. Cliquez sur le lien ci-dessous pour en choisir un nouveau :') }}</p>
    <p><a href="{{ route('reset.password.get', $token) }}" style="color: #2F3BA2;">{{ __('Choisir un nouveau mot de passe') }}</a></p>
    <p style="color: #666; font-size: 13px;">{{ __('Si vous n’êtes pas à l’origine de cette demande, ignorez simplement cet e-mail.') }}</p>
</body>
</html>
