<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $introuvable ? 'Document introuvable' : 'Lien non valable' }}</title>
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/facturation-client.css') }}">
</head>
<body class="fc">
    <main class="fc-wrap" id="contenu">
        <section class="fc-card" aria-labelledby="titre">
            <h1 id="titre">{{ $introuvable ? 'Document introuvable' : 'Ce lien n’est plus valable' }}</h1>
            <p>{{ $introuvable ? 'Ce document n’existe pas ou n’est pas encore disponible.' : 'Le lien a expiré ou est incomplet. Demandez-nous de vous en renvoyer un nouveau : nous vous répondons rapidement.' }}</p>
        </section>
    </main>
</body>
</html>
