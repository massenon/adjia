<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Journal des mouvements de stock : APPEND-ONLY. Une ligne n'est jamais modifiée ni supprimée
 * (le modèle et son constructeur de requêtes le refusent) ; une erreur se corrige par un mouvement inverse.
 */
class Mouvement extends Model
{
    public const UPDATED_AT = null;

    public const ENTREE_ACHAT = 'entree_achat';
    public const ENTREE_FABRICATION = 'entree_fabrication';
    public const SORTIE_FABRICATION = 'sortie_fabrication';
    public const SORTIE_VENTE = 'sortie_vente';
    public const AJUSTEMENT = 'ajustement_inventaire';
    public const TRANSFERT = 'transfert';
    public const RETOUR = 'retour';
    public const PERTE = 'perte_casse';

    /** Type => [libellé, sens : 1 entrée, -1 sortie, 0 selon le signe de la quantité]. */
    public const TYPES = [
        self::ENTREE_ACHAT => ['Entrée (achat, réception)', 1],
        self::ENTREE_FABRICATION => ['Entrée de fabrication', 1],
        self::RETOUR => ['Retour', 1],
        self::SORTIE_FABRICATION => ['Sortie pour fabrication', -1],
        self::SORTIE_VENTE => ['Sortie pour vente', -1],
        self::PERTE => ['Perte ou casse', -1],
        self::AJUSTEMENT => ['Ajustement d’inventaire', 0],
        self::TRANSFERT => ['Transfert', 0],
    ];

    /** Types dont le coût entre dans le calcul du coût moyen pondéré. */
    public const TYPES_VALORISES = [self::ENTREE_ACHAT, self::ENTREE_FABRICATION, self::RETOUR];

    protected $table = 'stock_mouvements';

    protected $guarded = ['id'];

    protected $casts = ['date_mouvement' => 'datetime', 'cout_unitaire' => 'integer'];

    protected static function booted(): void
    {
        $refus = fn () => throw new LogicException('Le journal des mouvements de stock est en lecture seule : corrigez par un mouvement inverse.');
        static::updating($refus);
        static::deleting($refus);
    }

    public function newEloquentBuilder($query): Builder
    {
        return new class($query) extends Builder {
            public function update(array $values)
            {
                throw new LogicException('Le journal des mouvements de stock est en lecture seule.');
            }

            public function delete()
            {
                throw new LogicException('Le journal des mouvements de stock est en lecture seule.');
            }

            public function forceDelete()
            {
                throw new LogicException('Le journal des mouvements de stock est en lecture seule.');
            }
        };
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }
}
