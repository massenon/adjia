<?php

namespace App\Services\Compta;

use App\Models\Compta\Compte;
use Illuminate\Support\Facades\DB;

/**
 * Table de correspondance (événement / mode de paiement / type de produit => compte), éditable en administration.
 * Les valeurs par défaut ci-dessous sont des COMPTES PRÉSENTS dans le plan SYSCOHADA fourni ; ce sont des hypothèses de
 * travail à faire valider par un expert-comptable. Une clé vide (ex. mode de paiement « Autre ») n'est jamais devinée :
 * l'écriture correspondante reste en brouillon avec un message clair.
 */
class AccountMapping
{
    /** Groupe => [clé => [libellé, compte par défaut]]. */
    public const DEFINITION = [
        'Tiers' => [
            'client' => ['Clients (compte collectif, auxiliaire par client)', '4111'],
            'fournisseur' => ['Fournisseurs (compte collectif, auxiliaire par fournisseur)', '4011'],
        ],
        'Ventes (selon le type de produit de la ligne de facture pro forma)' => [
            'vente.marchandise' => ['Marchandises revendues en l’état (article de stock acheté)', '701'],
            'vente.produit_fini' => ['Produits fabriqués (produit du catalogue ou article « produit fini »)', '702'],
            'vente.service' => ['Travaux, services et lignes libres', '706'],
        ],
        'TVA' => [
            'tva.collectee' => ['TVA facturée sur ventes', '4431'],
            'tva.deductible' => ['TVA récupérable sur achats et charges', '4452'],
        ],
        'Trésorerie (selon le mode de règlement)' => [
            'paiement.especes' => ['Espèces : caisse', '5711'],
            'paiement.mobile_money' => ['Mobile Money', '551'],
            'paiement.carte' => ['Carte bancaire / TPE : banque', '521'],
            'paiement.virement' => ['Virement bancaire : banque', '521'],
            'paiement.cheque' => ['Chèque : banque', '521'],
            'paiement.fedapay' => ['FedaPay (passerelle de paiement mobile)', '551'],
            'paiement.kkiapay' => ['KKiaPay (passerelle de paiement mobile)', '551'],
            'paiement.autre' => ['Autre mode de paiement (à choisir : rien n’est deviné)', ''],
        ],
        'Stocks (selon le type d’article reçu)' => [
            'stock.matiere_premiere' => ['Matières premières', '321'],
            'stock.consommable' => ['Consommables', '331'],
            'stock.fourniture' => ['Fournitures', '323'],
            'stock.produit_fini' => ['Produits finis', '361'],
        ],
        'Divers' => [
            'virement_interne' => ['Virements de fonds (dépôt ou retrait de caisse)', '585'],
            'depense_caisse' => ['Dépense de caisse (nature à préciser avant validation)', '6588'],
            'ecart_caisse_perte' => ['Manquant constaté à la clôture de caisse', '6588'],
            'ecart_caisse_gain' => ['Excédent constaté à la clôture de caisse', '7588'],
        ],
        'Clôture d’exercice' => [
            'resultat.benefice' => ['Résultat net : bénéfice', '131'],
            'resultat.perte' => ['Résultat net : perte', '139'],
        ],
    ];

    /** Mode de paiement de la facturation => journal de trésorerie. */
    public const JOURNAL_PAR_MODE = ['especes' => 'CA', 'mobile_money' => 'MM', 'fedapay' => 'MM', 'kkiapay' => 'MM'];

    private ?array $cache = null;

    /** @return array<string, string> clé => code de compte (vide si non renseigné) */
    public function tous(): array
    {
        if ($this->cache === null) {
            $defauts = [];
            foreach (self::DEFINITION as $cles) {
                foreach ($cles as $cle => [, $code]) {
                    $defauts[$cle] = $code;
                }
            }
            $this->cache = array_replace($defauts, array_map(fn ($v) => (string) $v, DB::table('compta_mappings')->pluck('compte_code', 'cle')->all()));
        }

        return $this->cache;
    }

    public function code(string $cle): ?string
    {
        $code = trim($this->tous()[$cle] ?? '');

        return $code === '' ? null : $code;
    }

    public function compte(string $cle): ?Compte
    {
        $code = $this->code($cle);

        return $code === null ? null : Compte::where('code', $code)->first();
    }

    /** @param array<string, ?string> $valeurs seules les clés connues sont enregistrées */
    public function enregistrer(array $valeurs): void
    {
        $connues = array_keys($this->tousLesLibelles());
        $lignes = [];
        foreach (array_intersect_key($valeurs, array_flip($connues)) as $cle => $code) {
            $lignes[] = ['cle' => $cle, 'compte_code' => trim((string) $code), 'created_at' => now(), 'updated_at' => now()];
        }
        if ($lignes !== []) {
            DB::table('compta_mappings')->upsert($lignes, ['cle'], ['compte_code', 'updated_at']);
        }
        $this->cache = null;
    }

    /** Crée les clés manquantes avec leur valeur par défaut, sans toucher aux valeurs déjà choisies (seeder idempotent). */
    public function installerDefauts(): void
    {
        $lignes = [];
        foreach ($this->tousLesLibelles() as $cle => $libelle) {
            $lignes[] = ['cle' => $cle, 'compte_code' => $this->defaut($cle), 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('compta_mappings')->insertOrIgnore($lignes);
        $this->cache = null;
    }

    /** @return array<string, string> clé => libellé */
    public function tousLesLibelles(): array
    {
        $libelles = [];
        foreach (self::DEFINITION as $cles) {
            foreach ($cles as $cle => [$libelle]) {
                $libelles[$cle] = $libelle;
            }
        }

        return $libelles;
    }

    private function defaut(string $cle): string
    {
        foreach (self::DEFINITION as $cles) {
            if (isset($cles[$cle])) {
                return $cles[$cle][1];
            }
        }

        return '';
    }

    public function oublier(): void
    {
        $this->cache = null;
    }
}
