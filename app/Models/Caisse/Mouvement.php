<?php

namespace App\Models\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Mouvement de caisse hors vente (dépôt, retrait, dépense) ou remboursement d'un retour. Append-only. */
class Mouvement extends Model
{
    public const UPDATED_AT = null;

    public const DEPOT = 'depot';
    public const RETRAIT = 'retrait';
    public const DEPENSE = 'depense';
    public const RETOUR = 'retour';

    /** Type => [libellé, sens sur le tiroir : 1 entrée, -1 sortie]. */
    public const TYPES = [self::DEPOT => ['Dépôt', 1], self::RETRAIT => ['Retrait', -1], self::DEPENSE => ['Dépense', -1], self::RETOUR => ['Remboursement de retour', -1]];

    /** Types saisissables à la main. */
    public const MANUELS = [self::DEPOT, self::RETRAIT, self::DEPENSE];

    protected $table = 'caisse_mouvements';

    protected $guarded = ['id'];

    protected $casts = ['montant' => 'integer'];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (Session::whereKey($m->session_id)->value('statut') !== Session::OUVERTE) {
                throw new CaisseException('Aucun mouvement ne peut être ajouté à une session clôturée.');
            }
        });
        static::updating(fn () => throw new CaisseException('Un mouvement de caisse ne peut pas être modifié.'));
        static::deleting(fn () => throw new CaisseException('Un mouvement de caisse ne peut pas être supprimé.'));
    }

    public function session()
    {
        return $this->belongsTo(Session::class, 'session_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }
}
