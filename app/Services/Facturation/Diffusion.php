<?php

namespace App\Services\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Mail\DocumentMail;
use App\Models\Crm\Relance;
use App\Models\Facturation\Document;
use App\Services\Crm\InteractionService;
use App\Services\Emails\SafeMailer;
use App\Support\Facturation\Money;

/**
 * Envoi d'un document au client (e-mail avec PDF joint, message WhatsApp pré-rempli) et relance des factures pro forma impayées
 * (relance CRM à traiter par l'équipe, e-mail de rappel avec PDF).
 */
class Diffusion
{
    public function __construct(
        private SafeMailer $mailer,
        private LienClient $liens,
        private Journal $journal,
        private InteractionService $interactions,
    ) {
    }

    public function envoyerParEmail(Document $document, ?int $userId): void
    {
        $this->verifierEmis($document);
        if (! $this->mailer->send($document->client_email, new DocumentMail($document, $this->liens->url($document)))) {
            throw new FacturationException('Envoi impossible : adresse e-mail du client absente ou invalide.');
        }
        $this->journal->noter($document, 'envoi', $document->client_email, $userId);
    }

    /**
     * Relance d'une facture pro forma impayée : crée une relance CRM (WhatsApp ou appel, à traiter) et/ou envoie le rappel par e-mail.
     *
     * @return array{relance: ?Relance, email: bool}
     */
    public function relancer(Document $facture, string $canal, ?int $userId): array
    {
        if (! $facture->estFacture() || ! in_array($facture->statut, ['emise', 'partiellement_payee'], true) || $facture->solde() <= 0) {
            throw new FacturationException('Seule une facture pro forma émise et non soldée peut être relancée.');
        }
        if (! in_array($canal, ['whatsapp', 'appel', 'email'], true)) {
            throw new FacturationException('Canal de relance inconnu.');
        }

        if ($canal === 'email') {
            if (! $this->mailer->send($facture->client_email, new DocumentMail($facture, $this->liens->url($facture), DocumentMail::RELANCE))) {
                throw new FacturationException('Envoi impossible : adresse e-mail du client absente ou invalide.');
            }
            $this->enregistrerInteraction($facture, 'email', 'Rappel de la facture pro forma ' . $facture->numero . ' envoyé par e-mail.', $userId);
            $this->journal->noter($facture, 'relance', 'Rappel par e-mail', $userId);

            return ['relance' => null, 'email' => true];
        }

        if ($facture->client_id === null) {
            throw new FacturationException('Cette facture pro forma n’est liée à aucun client du CRM : rattachez-la à un client avant de créer une relance, ou utilisez le lien WhatsApp.');
        }
        // Une seule relance ouverte par facture et par canal (le message contient le numéro de facture pro forma).
        $relance = Relance::where('client_id', $facture->client_id)->where('statut', 'a_faire')->where('canal', $canal)
            ->where('message', 'like', '% ' . $facture->numero . ' %')->first()
            ?? Relance::create([
                'client_id' => $facture->client_id, 'opportunite_id' => $facture->opportunite_id, 'canal' => $canal,
                'echeance' => now(), 'statut' => 'a_faire', 'message' => $this->messageWhatsapp($facture),
            ]);
        $this->journal->noter($facture, 'relance', 'Relance CRM (' . Relance::CANAUX[$canal] . ')', $userId);

        return ['relance' => $relance, 'email' => false];
    }

    /** Message WhatsApp du lien « Envoyer sur WhatsApp » (document ou rappel de facture pro forma impayée). */
    public function messageWhatsapp(Document $document): string
    {
        $prenom = trim(explode(' ', trim($document->client_nom))[0]);
        $lien = $this->liens->url($document);
        $debut = 'Bonjour' . ($prenom !== '' ? ' ' . $prenom : '') . ', ';

        if ($document->estFacture() && in_array($document->statut, ['emise', 'partiellement_payee'], true) && $document->solde() > 0) {
            return $debut . 'sauf erreur de notre part, la facture pro forma ' . $document->numero . ' (reste à régler : ' . Money::fcfa($document->solde()) . ') est en attente de paiement. Vous pouvez la consulter ici : ' . $lien . ' Merci !';
        }

        return $debut . 'voici votre ' . mb_strtolower($document->libelleType()) . ' ' . $document->numero . ' (' . Money::fcfa($document->total_ttc) . ') : ' . $lien;
    }

    private function enregistrerInteraction(Document $facture, string $type, string $resume, ?int $userId): void
    {
        if ($facture->client) {
            $this->interactions->enregistrer($facture->client, ['type' => $type, 'resume' => $resume], $userId);
        }
    }

    private function verifierEmis(Document $document): void
    {
        if ($document->estBrouillon()) {
            throw new FacturationException('Émettez le document avant de l’envoyer.');
        }
    }
}
