<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Caisse\Mouvement;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Models\User;
use App\Services\Facturation\NumberingService;
use App\Support\Facturation\Money;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Ouverture et clôture des sessions de caisse, mouvements hors vente.
 * Une seule session ouverte par point de vente (contrainte d'unicité en base) et par caissier. La clôture fige le rapport Z.
 */
class CashSessionService
{
    public function __construct(private CashReportService $rapports, private NumberingService $numerotation, private Audit $audit)
    {
    }

    public function ouverte(PointVente $pv): ?Session
    {
        return Session::where('point_vente_id', $pv->id)->where('statut', Session::OUVERTE)->first();
    }

    public function ouvrir(PointVente $pv, User $caissier, int $fond, ?string $note = null): Session
    {
        if (! $pv->actif) {
            throw new CaisseException('Ce point de vente est désactivé.');
        }
        if ($fond < 0) {
            throw new CaisseException('Le fond de caisse ne peut pas être négatif.');
        }
        if ($autre = Session::where('caissier_id', $caissier->id)->where('statut', Session::OUVERTE)->with('pointVente:id,nom')->first()) {
            throw new CaisseException('Vous avez déjà une caisse ouverte (' . $autre->pointVente->nom . ') : clôturez-la avant d’en ouvrir une autre.');
        }

        try {
            return DB::transaction(function () use ($pv, $caissier, $fond, $note) {
                if ($this->ouverte($pv)) {
                    throw new CaisseException('Une caisse est déjà ouverte sur ce point de vente.');
                }
                $session = Session::create([
                    'point_vente_id' => $pv->id, 'caissier_id' => $caissier->id, 'statut' => Session::OUVERTE, 'cle_ouverte' => $pv->id,
                    'fond_caisse' => $fond, 'ouverte_le' => now(), 'note_ouverture' => $note,
                ]);
                $this->audit->noter('ouverture', 'session', $session->id, 'Fond de caisse ' . Money::fcfa($fond), $caissier->id);

                return $session;
            });
        } catch (QueryException) {
            throw new CaisseException('Une caisse est déjà ouverte sur ce point de vente.');
        }
    }

    /**
     * Clôture : refusée tant que des ventes hors ligne attendent d'être synchronisées ($enAttente, compté par l'appareil).
     * Le rapport Z est calculé et figé dans la même transaction que le changement de statut.
     */
    public function cloturer(Session $session, User $user, int $especesComptees, ?string $note, int $enAttente = 0): Session
    {
        if ($enAttente > 0) {
            throw new CaisseException($enAttente . ' vente(s) hors ligne attendent d’être synchronisées : reconnectez l’appareil et synchronisez avant de clôturer.');
        }
        if ($especesComptees < 0) {
            throw new CaisseException('Le montant compté ne peut pas être négatif.');
        }

        return DB::transaction(function () use ($session, $user, $especesComptees, $note) {
            $session = Session::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if (! $session->estOuverte()) {
                throw new CaisseException('Cette session est déjà clôturée.');
            }
            $rapport = $this->rapports->rapport($session);
            $ecart = $especesComptees - $rapport['especes_theoriques'];
            $rapport += ['especes_comptees' => $especesComptees, 'ecart' => $ecart];

            $session->fill([
                'statut' => Session::CLOTUREE, 'cle_ouverte' => null, 'cloturee_le' => now(), 'cloturee_par' => $user->id,
                'especes_theoriques' => $rapport['especes_theoriques'], 'especes_comptees' => $especesComptees, 'ecart' => $ecart,
                'note_cloture' => $note, 'rapport' => $rapport,
                'numero_z' => $this->numerotation->prochain('z', null, 'Z')['numero'],
            ])->save();
            $this->audit->noter('cloture', 'session', $session->id, $session->numero_z . ' : écart ' . Money::fcfa($ecart), $user->id);

            return $session;
        });
    }

    /** Dépôt, retrait ou dépense en espèces dans le tiroir, avec motif et justificatif (référence et/ou fichier). */
    public function mouvement(Session $session, User $user, string $type, int $montant, string $motif, ?string $justificatif = null, ?UploadedFile $fichier = null): Mouvement
    {
        if (! in_array($type, Mouvement::MANUELS, true)) {
            throw new CaisseException('Type de mouvement inconnu.');
        }
        if ($montant < 1) {
            throw new CaisseException('Le montant doit être supérieur à zéro.');
        }
        if (trim($motif) === '') {
            throw new CaisseException('Indiquez le motif du mouvement.');
        }
        $chemin = $fichier?->store('caisse/justificatifs');

        return DB::transaction(function () use ($session, $user, $type, $montant, $motif, $justificatif, $chemin) {
            $session = Session::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if (! $session->estOuverte()) {
                throw new CaisseException('La session est clôturée : aucun mouvement ne peut être ajouté.');
            }
            $mouvement = Mouvement::create([
                'session_id' => $session->id, 'type' => $type, 'mode' => 'especes', 'montant' => $montant,
                'motif' => mb_substr(trim($motif), 0, 255), 'justificatif' => $justificatif !== null ? mb_substr(trim($justificatif), 0, 190) : null,
                'fichier' => $chemin, 'user_id' => $user->id,
            ]);
            if ($type !== Mouvement::DEPOT) {
                $this->audit->noter($type, 'session', $session->id, Money::fcfa($montant) . ' : ' . $mouvement->motif, $user->id);
            }

            return $mouvement;
        });
    }
}
