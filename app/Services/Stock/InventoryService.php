<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Inventaire;
use App\Models\Stock\InventaireLigne;
use App\Models\Stock\Mouvement;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventaire : session de comptage d'un emplacement. La validation compare le comptage à la quantité réelle du moment
 * et génère un mouvement d'ajustement par écart (journal append-only : jamais de modification directe du stock).
 */
class InventoryService
{
    public function __construct(private StockService $stock)
    {
    }

    /** Ouvre une session : une ligne par article actif, avec la quantité théorique actuelle de l'emplacement. */
    public function ouvrir(int $emplacementId, string $date, ?string $notes, ?int $userId): Inventaire
    {
        return DB::transaction(function () use ($emplacementId, $date, $notes, $userId) {
            $inventaire = Inventaire::create(['emplacement_id' => $emplacementId, 'date_inventaire' => $date, 'notes' => $notes, 'cree_par' => $userId]);
            $niveaux = DB::table('stock_niveaux')->where('emplacement_id', $emplacementId)->pluck('quantite', 'article_id');
            $lignes = Article::where('actif', true)->orderBy('nom')->pluck('id')->map(fn ($id) => [
                'inventaire_id' => $inventaire->id, 'article_id' => $id, 'quantite_theorique' => $niveaux[$id] ?? 0,
                'created_at' => now(), 'updated_at' => now(),
            ])->all();
            foreach (array_chunk($lignes, 500) as $paquet) {
                InventaireLigne::insert($paquet);
            }

            return $inventaire;
        });
    }

    /**
     * Enregistre les quantités comptées (champ vide = non compté).
     *
     * @param array<int, array{comptee?: ?string, motif?: ?string}> $saisies indexées par id de ligne
     */
    public function saisir(Inventaire $inventaire, array $saisies): void
    {
        if (! $inventaire->estEnCours()) {
            throw ValidationException::withMessages(['statut' => 'Cet inventaire n’est plus modifiable.']);
        }
        DB::transaction(function () use ($inventaire, $saisies) {
            $lignes = $inventaire->lignes()->whereIn('id', array_keys($saisies))->get()->keyBy('id');
            foreach ($saisies as $ligneId => $saisie) {
                if (! isset($lignes[$ligneId])) {
                    continue;
                }
                $comptee = isset($saisie['comptee']) && trim((string) $saisie['comptee']) !== '' ? Qty::norm($saisie['comptee']) : null;
                $lignes[$ligneId]->update(['quantite_comptee' => $comptee, 'motif' => $saisie['motif'] ?? null]);
            }
        });
    }

    /** @return int nombre de mouvements d'ajustement générés */
    public function valider(Inventaire $inventaire, ?int $userId): int
    {
        return DB::transaction(function () use ($inventaire, $userId) {
            $inventaire = Inventaire::whereKey($inventaire->id)->lockForUpdate()->firstOrFail();
            if (! $inventaire->estEnCours()) {
                throw ValidationException::withMessages(['statut' => 'Cet inventaire n’est plus modifiable.']);
            }
            $comptees = $inventaire->lignes()->whereNotNull('quantite_comptee')->get();
            if ($comptees->isEmpty()) {
                throw ValidationException::withMessages(['statut' => 'Aucune quantité n’a été comptée.']);
            }

            $ajustements = 0;
            foreach ($comptees as $ligne) {
                $mouvement = $this->stock->ajusterVers($ligne->article_id, $inventaire->emplacement_id, (string) $ligne->quantite_comptee, [
                    'reference' => $inventaire->reference(),
                    'motif' => $ligne->motif ?: 'Écart constaté à l’inventaire ' . $inventaire->reference(),
                    'user_id' => $userId,
                    'cle' => 'inv:' . $inventaire->id . ':l:' . $ligne->id,
                ]);
                $ligne->update([
                    'ecart' => $mouvement?->quantite ?? 0,
                    'quantite_theorique' => Qty::sub((string) $ligne->quantite_comptee, (string) ($mouvement?->quantite ?? 0)),
                ]);
                $ajustements += $mouvement !== null ? 1 : 0;
            }
            $inventaire->forceFill(['statut' => Inventaire::VALIDE, 'valide_par' => $userId, 'valide_le' => now()])->save();

            return $ajustements;
        });
    }

    public function annuler(Inventaire $inventaire): void
    {
        if (! $inventaire->estEnCours()) {
            throw ValidationException::withMessages(['statut' => 'Cet inventaire n’est plus modifiable.']);
        }
        $inventaire->forceFill(['statut' => Inventaire::ANNULE])->save();
    }
}
