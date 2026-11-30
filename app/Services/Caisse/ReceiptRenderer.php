<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Mail\RecuCaisseMail;
use App\Models\Caisse\Vente;
use App\Services\Emails\SafeMailer;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\LienClient;
use App\Services\Facturation\Parametres;
use App\Services\Facturation\PdfRenderer;
use App\Support\Crm\PhoneNumber;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;

/**
 * Tout ce que le client emporte : ticket thermique 80/58 mm (HTML d'impression), reçu court PDF A5/A4, facture pro forma PDF,
 * message WhatsApp avec lien signé, e-mail. Les mentions fiscales ne sont jamais inventées : tant qu'aucun code e-MECeF
 * n'est saisi sur la facture pro forma, le ticket porte « non fiscal ».
 */
class ReceiptRenderer
{
    public function __construct(
        private Parametres $parametres,
        private CaisseSettings $reglages,
        private LienClient $liens,
        private PdfRenderer $pdf,
        private DocumentPresenter $presentateur,
        private SafeMailer $mailer,
    ) {
    }

    /** @return array<string, mixed> données d'affichage communes au ticket et au reçu PDF */
    public function donnees(Vente $vente, bool $duplicata = false): array
    {
        $vente->loadMissing('lignes', 'paiements', 'document', 'pointVente', 'caissier:id,name');
        $document = $vente->document;
        $societe = $document->societe ?? $this->parametres->societe();
        $logo = $this->parametres->cheminLogo($societe['logo'] ?? null);

        return [
            'vente' => $vente,
            'document' => $document,
            'societe' => $societe,
            'mention' => $this->presentateur->mention($document),
            'logo' => $logo,
            'logoUrl' => $logo ? asset(ltrim(str_replace('\\', '/', substr($logo, strlen(public_path()))), '/')) : null,
            'duplicata' => $duplicata,
            'format' => $vente->pointVente?->format_ticket === '58' ? '58' : '80',
            'entete' => $this->reglages->get('ticket_entete'),
            'remerciement' => $this->reglages->get('ticket_remerciement'),
            'pied' => $this->reglages->get('ticket_pied'),
            'lignes' => $vente->lignes->map(fn ($l) => [
                'designation' => $l->designation,
                'quantite' => Decimals::texte(Decimals::scaled($l->quantite, 3), 3),
                'prix_unitaire' => $this->nombre($l->prix_unitaire),
                'remise' => Decimals::scaled($l->remise, 2) > 0 ? Decimals::texte(Decimals::scaled($l->remise, 2), 2) . ' %' : '',
                'total' => $this->nombre($l->total_ht),
                'est_remise' => $l->type === 'remise',
            ])->all(),
            'tvaActive' => (bool) $document->tva_active,
            'paiements' => $vente->paiements->map(fn ($p) => ['libelle' => $p->libelleMode(), 'montant' => $this->fcfa($p->montant), 'reference' => $p->reference])->all(),
            'totaux' => [
                'sous_total' => $this->fcfa($vente->sous_total), 'remise' => $this->fcfa($vente->remise_totale), 'ht' => $this->fcfa($vente->total_ht),
                'tva' => $this->fcfa($vente->total_tva), 'ttc' => $this->fcfa($vente->total_ttc), 'recu' => $this->fcfa($vente->montant_recu), 'rendu' => $this->fcfa($vente->rendu),
            ],
            'qr' => $this->reglages->get('ticket_qr') === '1' ? $this->lienClient($vente) : null,
        ];
    }

    /** Montants sans espaces insécables : les polices des imprimantes thermiques n'ont pas toujours ces glyphes. */
    private function nombre(int $montant): string
    {
        return str_replace(["\u{202F}", "\u{00A0}"], ' ', Money::nombre($montant));
    }

    private function fcfa(int $montant): string
    {
        return $this->nombre($montant) . ' FCFA';
    }

    public function ticketHtml(Vente $vente, bool $duplicata = false): string
    {
        return view('caisse.ticket', $this->donnees($vente, $duplicata))->render();
    }

    /** Reçu court (une page A5 par défaut) : distinct de la facture pro forma complète. */
    public function recuPdf(Vente $vente, string $papier = 'A5'): string
    {
        $papier = in_array($papier, ['A4', 'A5'], true) ? $papier : 'A5';
        $donnees = $this->donnees($vente);

        return $this->pdf->depuisHtml(view('caisse.recu-pdf', $donnees)->render(), 'Reçu ' . $vente->reference(), (string) ($donnees['societe']['raison_sociale'] ?? config('app.name')), $papier);
    }

    public function facturePdf(Vente $vente): string
    {
        return $this->pdf->rendre($vente->document);
    }

    public function lienClient(Vente $vente): string
    {
        return $this->liens->url($vente->document);
    }

    public function messageWhatsapp(Vente $vente): string
    {
        $societe = $vente->document->societe['raison_sociale'] ?? config('app.name');
        $prenom = trim(explode(' ', trim((string) $vente->client_nom))[0]);

        return 'Bonjour' . ($prenom !== '' ? ' ' . $prenom : '') . ', merci pour votre achat chez ' . $societe . '. Ticket ' . $vente->reference()
            . ' : ' . Money::fcfa($vente->total_ttc) . ' (facture pro forma ' . $vente->document->numero . '). Retrouvez votre facture pro forma ici : ' . $this->lienClient($vente);
    }

    /** Lien wa.me pré-rempli ; le numéro est saisi sur place (ou repris de la fiche client). */
    public function lienWhatsapp(Vente $vente, ?string $telephone): string
    {
        $url = PhoneNumber::whatsappUrl($telephone ?: $vente->client_telephone, $this->messageWhatsapp($vente));
        if ($url === null) {
            throw new CaisseException('Saisissez le numéro WhatsApp du client.');
        }

        return $url;
    }

    public function envoyerEmail(Vente $vente, ?string $email): void
    {
        if (! $this->mailer->send($email, new RecuCaisseMail($vente->loadMissing('document', 'lignes', 'paiements', 'pointVente'), $this->lienClient($vente)))) {
            throw new CaisseException('Envoi impossible : adresse e-mail absente ou invalide.');
        }
    }
}
