<?php

namespace App\Services\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Models\Crm\Opportunite;
use App\Models\Facturation\Document;
use App\Models\Facturation\Ligne;
use App\Services\Crm\OpportuniteService;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use Illuminate\Support\Facades\DB;

/**
 * Cycle de vie des documents : enregistrement des brouillons, émission (numérotation, gel), statuts du devis,
 * duplication, suppression des brouillons. Toute écriture est transactionnelle et journalisée.
 */
class DocumentService
{
    /** Champs de l'en-tête acceptés à l'enregistrement d'un brouillon. */
    private const CHAMPS = [
        'client_id', 'client_nom', 'client_entreprise', 'client_adresse', 'client_email', 'client_telephone', 'client_ifu',
        'objet', 'date_echeance', 'validite_jusqu_au', 'conditions', 'notes', 'motif',
        'parent_id', 'order_id', 'opportunite_id', 'devis_demande_id',
    ];

    /** Champs repris par une duplication (aucun lien vers commande, opportunité ou devis d'origine). */
    private const CHAMPS_COPIE = ['client_id', 'client_nom', 'client_entreprise', 'client_adresse', 'client_email', 'client_telephone', 'client_ifu', 'objet', 'conditions', 'notes'];

    public function __construct(
        private TotalsCalculator $totaux,
        private NumberingService $numerotation,
        private PaymentService $paiements,
        private Parametres $parametres,
        private Journal $journal,
        private OpportuniteService $opportunites,
    ) {
    }

    /**
     * Crée ou met à jour un brouillon, avec ses lignes. Les totaux sont toujours recalculés ici.
     *
     * @param array<string, mixed> $donnees en-tête (voir CHAMPS)
     * @param array<int, array<string, mixed>> $lignes designation, description, quantite, unite, prix_unitaire, remise, tva_taux, produit_id, ligne_source_id
     */
    public function enregistrer(?Document $document, string $type, array $donnees, array $lignes, ?int $userId): Document
    {
        if (! array_key_exists($type, Document::TYPES)) {
            throw new FacturationException('Type de document inconnu.');
        }
        if ($lignes === []) {
            throw new FacturationException('Ajoutez au moins une ligne.');
        }

        return DB::transaction(function () use ($document, $type, $donnees, $lignes, $userId) {
            if ($document !== null) {
                $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
                if (! $document->estBrouillon()) {
                    throw new FacturationException('Ce document est émis : il ne peut plus être modifié.');
                }
            }

            $creation = $document === null;
            $document ??= new Document(['type' => $type, 'statut' => Document::BROUILLON, 'created_by' => $userId]);
            $tvaActive = $this->parametres->tvaActive();
            $calcul = $this->totaux->calculer($lignes, $tvaActive);

            $document->fill(array_intersect_key($donnees, array_flip(self::CHAMPS)) + [
                'tva_active' => $tvaActive,
                'sous_total_brut' => $calcul['sous_total_brut'],
                'remise_total' => $calcul['remise_total'],
                'total_ht' => $calcul['total_ht'],
                'total_tva' => $calcul['total_tva'],
                'total_ttc' => $calcul['total_ttc'],
                'updated_by' => $userId,
            ]);
            $document->save();

            $document->lignes()->delete();
            foreach (array_values($lignes) as $i => $l) {
                $ligne = new Ligne([
                    'position' => $i,
                    'produit_id' => $l['produit_id'] ?? null,
                    'ligne_source_id' => $l['ligne_source_id'] ?? null,
                    'designation' => $l['designation'],
                    'description' => $l['description'] ?? null,
                    'quantite' => Decimals::texte(Decimals::scaled($l['quantite'], 3), 3),
                    'unite' => ($l['unite'] ?? '') !== '' ? $l['unite'] : 'unité',
                    'prix_unitaire' => (int) $l['prix_unitaire'],
                    'remise' => Decimals::texte(Decimals::scaled($l['remise'] ?? 0, 2), 2),
                    'tva_taux' => $calcul['lignes'][$i]['tva_taux'],
                    'total_ht' => $calcul['lignes'][$i]['total_ht'],
                ]);
                $ligne->document_id = $document->id;
                $ligne->setRelation('document', $document);
                $ligne->save();
            }

            $this->journal->noter($document, $creation ? 'creation' : 'modification', null, $userId);

            return $document->load('lignes');
        });
    }

    /**
     * Émet le document : numéro définitif, date, photo des paramètres société, gel des données. Pour un devis, « émettre »
     * signifie « finaliser et marquer comme envoyé ». Idempotent côté sécurité : un document déjà émis est refusé.
     */
    public function emettre(Document $document, ?int $userId): Document
    {
        return DB::transaction(function () use ($document, $userId) {
            $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            if (! $document->estBrouillon()) {
                throw new FacturationException('Ce document est déjà émis.');
            }
            $lignes = $document->lignes()->get();
            if ($lignes->isEmpty()) {
                throw new FacturationException('Ajoutez au moins une ligne avant d’émettre.');
            }
            if (trim((string) $document->client_nom) === '') {
                throw new FacturationException('Renseignez le client avant d’émettre.');
            }

            // Les totaux sont recalculés une dernière fois à partir des lignes enregistrées.
            $calcul = $this->totaux->calculer($lignes->map(fn ($l) => $l->only(['quantite', 'prix_unitaire', 'remise', 'tva_taux']))->all(), $document->tva_active);
            if ($document->estAvoir() || $document->estFacture()) {
                if ($calcul['total_ttc'] <= 0) {
                    throw new FacturationException('Le total doit être supérieur à zéro pour émettre ce document.');
                }
            }
            if ($document->estAvoir()) {
                $this->verifierAvoir($document, $calcul['total_ttc']);
            }

            $parametres = $this->parametres;
            $numero = $this->numerotation->prochain($document->type);
            $aujourdhui = today();
            $document->fill($numero + [
                'date_emission' => $aujourdhui,
                'societe' => $parametres->societe(),
                'total_ht' => $calcul['total_ht'], 'total_tva' => $calcul['total_tva'], 'total_ttc' => $calcul['total_ttc'],
                'sous_total_brut' => $calcul['sous_total_brut'], 'remise_total' => $calcul['remise_total'],
                'conditions' => $document->conditions ?: ($document->estDevis() ? $parametres->get('conditions_devis') : $parametres->get('conditions_paiement')),
                'mentions' => $document->tva_active ? $parametres->get('mentions_legales') : trim($parametres->get('mention_sans_tva') . "\n" . $parametres->get('mentions_legales')),
                'updated_by' => $userId,
            ]);
            if ($document->estFacture() && $document->date_echeance === null) {
                $document->date_echeance = $aujourdhui->copy()->addDays((int) $parametres->get('delai_echeance_jours'));
            }
            if ($document->estDevis() && $document->validite_jusqu_au === null) {
                $document->validite_jusqu_au = $aujourdhui->copy()->addDays((int) $parametres->get('validite_devis_jours'));
            }
            $document->statut = ['devis' => 'envoye', 'facture' => 'emise', 'avoir' => 'emis'][$document->type];
            if ($document->estDevis()) {
                $document->envoye_le = now();
            }
            $document->save();

            $this->journal->noter($document, 'emission', $document->numero, $userId);
            if ($document->estAvoir() && $document->parent_id) {
                $this->paiements->recalculer(Document::findOrFail($document->parent_id));
            }
            if ($document->estDevis()) {
                $this->avancerOpportunite($document, 'devis_envoye');
            }

            return $document;
        });
    }

    /** Un avoir ne peut pas créditer plus que le solde créditable de sa facture pro forma. */
    private function verifierAvoir(Document $avoir, int $total): void
    {
        $facture = $avoir->parent_id ? Document::lockForUpdate()->find($avoir->parent_id) : null;
        if ($facture === null || ! $facture->estFacture() || $facture->estBrouillon()) {
            throw new FacturationException('Un avoir doit référencer une facture pro forma émise.');
        }
        $deja = (int) Document::where('parent_id', $facture->id)->where('type', Document::AVOIR)->where('statut', 'emis')->sum('total_ttc');
        if ($deja + $total > $facture->total_ttc) {
            throw new FacturationException('L’avoir dépasse le montant restant à créditer de la facture pro forma (' . Money::fcfa($facture->total_ttc - $deja) . ').');
        }
    }

    /** Devis : accepté, refusé ou expiré. L'acceptation fait gagner l'opportunité liée. */
    public function changerStatutDevis(Document $devis, string $statut, ?int $userId, ?string $acteur = null, ?string $nomAccepte = null): Document
    {
        if (! in_array($statut, ['accepte', 'refuse', 'expire'], true)) {
            throw new FacturationException('Statut de devis inconnu.');
        }

        return DB::transaction(function () use ($devis, $statut, $userId, $acteur, $nomAccepte) {
            $devis = Document::whereKey($devis->id)->lockForUpdate()->firstOrFail();
            if (! $devis->estDevis() || $devis->statut !== 'envoye') {
                throw new FacturationException('Seul un devis envoyé peut être accepté, refusé ou marqué expiré.');
            }
            if ($statut === 'accepte' && $devis->estPerime()) {
                throw new FacturationException('Ce devis a expiré le ' . $devis->validite_jusqu_au->format('d/m/Y') . '.');
            }

            $devis->statut = $statut;
            if ($statut === 'accepte') {
                $devis->accepte_le = now();
                $devis->accepte_nom = $nomAccepte;
            } elseif ($statut === 'refuse') {
                $devis->refuse_le = now();
            }
            $devis->updated_by = $userId;
            $devis->save();

            $this->journal->noter($devis, ['accepte' => 'acceptation', 'refuse' => 'refus', 'expire' => 'expiration'][$statut], $nomAccepte, $userId, $acteur);
            if ($statut === 'accepte') {
                $this->avancerOpportunite($devis, 'gagne');
            }

            return $devis;
        });
    }

    /** Passe en « expiré » les devis envoyés dont la validité est dépassée. @return int nombre de devis expirés */
    public function expirerDevis(): int
    {
        $n = 0;
        Document::where('type', Document::DEVIS)->where('statut', 'envoye')->whereDate('validite_jusqu_au', '<', today())->get()
            ->each(function (Document $devis) use (&$n) {
                try {
                    $this->changerStatutDevis($devis, 'expire', null, 'Système');
                    $n++;
                } catch (FacturationException) {
                    // Statut changé entre-temps : ignoré.
                }
            });

        return $n;
    }

    /** Copie d'un document en nouveau brouillon (même type, sans lien avec l'original ni numéro). */
    public function dupliquer(Document $source, ?int $userId): Document
    {
        if ($source->estAvoir()) {
            throw new FacturationException('Un avoir ne peut pas être dupliqué : créez-le depuis la facture pro forma.');
        }
        $lignes = $source->lignes->map(fn (Ligne $l) => [
            'designation' => $l->designation, 'description' => $l->description, 'quantite' => $l->quantite, 'unite' => $l->unite,
            'prix_unitaire' => $l->prix_unitaire, 'remise' => $l->remise, 'tva_taux' => $l->tva_taux, 'produit_id' => $l->produit_id,
        ])->all();
        $copie = $this->enregistrer(null, $source->type, $source->only(self::CHAMPS_COPIE), $lignes, $userId);
        $this->journal->noter($copie, 'duplication', 'Copie de ' . $source->reference(), $userId);

        return $copie;
    }

    public function supprimerBrouillon(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $document = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $document->delete(); // refusé par le modèle si le document est émis
        });
    }

    /** Fait avancer l'opportunité CRM liée (devis envoyé, puis gagné à l'acceptation) et met son montant à jour. */
    private function avancerOpportunite(Document $devis, string $etape): void
    {
        $opportunite = $devis->opportunite_id ? Opportunite::find($devis->opportunite_id) : null;
        if ($opportunite === null || in_array($opportunite->etape, ['gagne', 'perdu'], true)) {
            return;
        }
        $ordre = array_keys(Opportunite::ETAPES);
        if (array_search($etape, $ordre, true) <= array_search($opportunite->etape, $ordre, true) && $etape !== 'gagne') {
            return;
        }
        $this->opportunites->enregistrer($opportunite, ['etape' => $etape, 'montant' => $devis->total_ttc, 'probabilite' => null]);
    }
}
