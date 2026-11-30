<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Caisse\Vente;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Réception des ventes envoyées par l'appareil (en ligne comme hors ligne). Chaque vente est traitée dans sa propre transaction :
 * une vente en erreur n'empêche pas les autres, et le rapport détaille le sort de chacune. Idempotent : un UUID déjà enregistré
 * renvoie la même vente (statut « doublon »), sans nouveau ticket, nouvelle facture pro forma ni nouveau paiement.
 */
class SyncService
{
    public const LOT_MAX = 50;

    private const REGLES = [
        'uuid' => ['required', 'uuid'],
        'point_vente_id' => ['required', 'integer'],
        'session_id' => ['nullable', 'integer'],
        'numero_provisoire' => ['nullable', 'string', 'max:30'],
        'vendu_le' => ['nullable', 'date'],
        'hors_ligne' => ['nullable', 'boolean'],
        'note' => ['nullable', 'string', 'max:1000'],
        'lignes' => ['required', 'array', 'min:1', 'max:100'],
        'lignes.*.produit_id' => ['nullable', 'integer'],
        'lignes.*.designation' => ['nullable', 'string', 'max:190'],
        'lignes.*.quantite' => ['required', 'numeric'],
        'lignes.*.prix_unitaire' => ['nullable', 'integer'],
        'lignes.*.remise' => ['nullable', 'numeric'],
        'remise_globale' => ['nullable', 'array'],
        'remise_globale.type' => ['nullable', 'in:pct,montant'],
        'remise_globale.valeur' => ['nullable', 'numeric'],
        'client' => ['nullable', 'array'],
        'client.id' => ['nullable', 'integer'],
        'client.nom' => ['nullable', 'string', 'max:150'],
        'client.telephone' => ['nullable', 'string', 'max:30'],
        'paiements' => ['required', 'array', 'min:1', 'max:10'],
        'paiements.*.mode' => ['required', 'string', 'max:20'],
        'paiements.*.montant' => ['required', 'integer'],
        'paiements.*.reference' => ['nullable', 'string', 'max:120'],
        'paiements.*.operateur' => ['nullable', 'string', 'max:10'],
    ];

    public function __construct(private PosSaleService $ventes)
    {
    }

    /**
     * @param array<int, mixed> $ventes
     * @return array{resultats: array<int, array<string, mixed>>, ok: int, doublons: int, erreurs: int}
     */
    public function synchroniser(array $ventes, User $user): array
    {
        $resultats = [];
        $compte = ['ok' => 0, 'doublon' => 0, 'erreur' => 0];

        foreach (array_slice($ventes, 0, self::LOT_MAX) as $v) {
            $r = $this->traiter(is_array($v) ? $v : [], $user);
            $compte[$r['statut']]++;
            $resultats[] = $r;
        }
        foreach (array_slice($ventes, self::LOT_MAX) as $v) {
            // Au-delà du lot : explicitement renvoyées en erreur « à renvoyer » plutôt qu'ignorées en silence.
            $resultats[] = ['uuid' => is_array($v) ? ($v['uuid'] ?? null) : null, 'statut' => 'erreur', 'erreur' => 'Lot trop volumineux : renvoyez cette vente.', 'reessayer' => true];
            $compte['erreur']++;
        }

        return ['resultats' => $resultats, 'ok' => $compte['ok'], 'doublons' => $compte['doublon'], 'erreurs' => $compte['erreur']];
    }

    /** @return array<string, mixed> */
    private function traiter(array $v, User $user): array
    {
        $uuid = isset($v['uuid']) && is_string($v['uuid']) ? $v['uuid'] : null;
        try {
            $validateur = Validator::make($v, self::REGLES, [], ['uuid' => 'identifiant de la vente', 'lignes' => 'lignes', 'paiements' => 'paiements']);
            if ($validateur->fails()) {
                throw new CaisseException('Vente invalide : ' . $validateur->errors()->first());
            }
            [$vente, $doublon] = $this->ventes->valider($v, $user);

            return $this->succes($vente, $doublon);
        } catch (CaisseException $e) {
            return ['uuid' => $uuid, 'statut' => 'erreur', 'erreur' => $e->getMessage(), 'reessayer' => false];
        } catch (Throwable $e) {
            report($e);

            return ['uuid' => $uuid, 'statut' => 'erreur', 'erreur' => 'Erreur technique sur le serveur : la vente est conservée sur l’appareil, réessayez plus tard.', 'reessayer' => true];
        }
    }

    /** @return array<string, mixed> */
    public function succes(Vente $vente, bool $doublon): array
    {
        return [
            'uuid' => $vente->uuid,
            'statut' => $doublon ? 'doublon' : 'ok',
            'vente_id' => $vente->id,
            'ticket_numero' => $vente->ticket_numero,
            'facture_numero' => $vente->document?->numero,
            'total_ttc' => $vente->total_ttc,
            'rendu' => $vente->rendu,
            'avertissements' => $vente->avertissements ?? [],
            'url_ticket' => route('admin.caisse.ventes.ticket', $vente),
        ];
    }
}
