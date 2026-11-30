<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use App\Support\Facturation\AmountInWords;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use App\Support\Facturation\ProForma;

/**
 * Prépare les données d'affichage d'un document (PDF, page client, écran admin, e-mail) : aucune règle de calcul
 * dans les vues. Les montants affichés viennent des totaux enregistrés ; seule la ventilation de la TVA par taux
 * est recalculée à partir des lignes (même calcul que celui de l'émission).
 */
class DocumentPresenter
{
    public function __construct(private TotalsCalculator $totaux, private Parametres $parametres)
    {
    }

    public function donnees(Document $d): array
    {
        $d->loadMissing('lignes', 'paiements', 'parent');
        $calcul = $this->totaux->calculer(
            $d->lignes->map(fn ($l) => $l->only(['quantite', 'prix_unitaire', 'remise', 'tva_taux']))->all(),
            $d->tva_active
        );

        $lignes = $d->lignes->map(fn ($l) => [
            'designation' => $l->designation,
            'description' => $l->description,
            'quantite' => $this->nombre(Decimals::scaled($l->quantite, 3), 3),
            'unite' => $l->unite,
            'prix_unitaire' => Money::nombre($l->prix_unitaire),
            'remise' => Decimals::scaled($l->remise, 2) > 0 ? $this->nombre(Decimals::scaled($l->remise, 2), 2) . ' %' : '',
            'tva' => $d->tva_active ? $this->nombre(Decimals::scaled($l->tva_taux, 2), 2) . ' %' : '',
            'total_ht' => Money::nombre($l->total_ht),
        ])->all();

        $tva = [];
        foreach ($calcul['tva'] as $taux => $ligne) {
            $tva[] = ['taux' => $this->nombre(Decimals::scaled($taux, 2), 2) . ' %', 'base' => Money::fcfa($ligne['base']), 'montant' => Money::fcfa($ligne['montant'])];
        }

        $enLettres = AmountInWords::francs($d->total_ttc);

        return [
            'document' => $d,
            'societe' => $d->societe ?? $this->parametres->societe(),
            'lignes' => $lignes,
            'tva' => $tva,
            'avecRemise' => $d->remise_total !== 0,
            'mention' => $this->mention($d),
            'acquittee' => $d->estFacture() && $d->statut === 'payee',
            'enLettres' => $enLettres,
            'enLettresMaj' => mb_strtoupper(mb_substr($enLettres, 0, 1)) . mb_substr($enLettres, 1),
            'montants' => [
                'sous_total_brut' => Money::fcfa($d->sous_total_brut),
                'remise_total' => Money::fcfa($d->remise_total),
                'total_ht' => Money::fcfa($d->total_ht),
                'total_tva' => Money::fcfa($d->total_tva),
                'total_ttc' => Money::fcfa($d->total_ttc),
                'avoirs' => Money::fcfa($d->montant_avoirs),
                'paye' => Money::fcfa($d->montant_paye),
                'solde' => Money::fcfa($d->solde()),
            ],
            'logo' => $this->logoDataUri($d->societe['logo'] ?? null),
        ];
    }

    /** Mention « facture pro forma » (texte figé à l'émission, sinon paramètre actuel) ; null pour un devis. */
    public function mention(Document $d): ?string
    {
        if (! $d->estProForma()) {
            return null;
        }

        return ($d->societe['mention_pro_forma'] ?? $this->parametres->get('mention_pro_forma')) ?: ProForma::MENTION;
    }

    /** Logo en data URI (PDF autonome, aucune ressource distante) ; null si absent ou format non géré. */
    public function logoDataUri(?string $logoDocument = null): ?string
    {
        $chemin = $this->parametres->cheminLogo($logoDocument);
        if ($chemin === null || ! in_array(strtolower(pathinfo($chemin, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)) {
            return null;
        }
        $mime = strtolower(pathinfo($chemin, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($chemin));
    }

    /** 2500 (échelle 3) donne « 2,5 » ; 18 % (échelle 2, 1800) donne « 18 ». */
    private function nombre(int $valeur, int $echelle): string
    {
        return str_replace('.', ',', Decimals::texte($valeur, $echelle));
    }
}
