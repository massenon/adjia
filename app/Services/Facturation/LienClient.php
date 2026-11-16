<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Liens signés et à durée limitée vers un document (consultation, PDF, acceptation). La signature protège l'URL
 * contre toute falsification ; le jeton opaque du document évite d'exposer son identifiant.
 * Les liens de téléchargement et d'acceptation affichés sur la page héritent de l'expiration du lien d'origine.
 */
class LienClient
{
    public function __construct(private Parametres $parametres)
    {
    }

    public function url(Document $document, ?Carbon $expiration = null): string
    {
        return URL::temporarySignedRoute('facturation.public.show', $expiration ?? $this->expiration(), ['jeton' => $document->jeton]);
    }

    public function pdf(Document $document, Carbon $expiration): string
    {
        return URL::temporarySignedRoute('facturation.public.pdf', $expiration, ['jeton' => $document->jeton]);
    }

    public function accepter(Document $document, Carbon $expiration): string
    {
        return URL::temporarySignedRoute('facturation.public.accepter', $expiration, ['jeton' => $document->jeton]);
    }

    public function expiration(): Carbon
    {
        return now()->addDays(max(1, (int) $this->parametres->get('lien_validite_jours')));
    }
}
