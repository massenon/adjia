<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Compte du plan comptable SYSCOHADA révisé (importé du fichier du client) ou sous-compte créé par l'utilisateur. */
class Compte extends Model
{
    public const GENERAL = 'general';
    public const CLIENT = 'client';
    public const FOURNISSEUR = 'fournisseur';

    public const CLASSES = [
        1 => 'Ressources durables', 2 => 'Actif immobilisé', 3 => 'Stocks', 4 => 'Tiers', 5 => 'Trésorerie',
        6 => 'Charges des activités ordinaires', 7 => 'Produits des activités ordinaires', 8 => 'Autres charges et produits', 9 => 'Engagements hors bilan et comptabilité analytique',
    ];

    protected $table = 'compta_comptes';

    protected $guarded = ['id'];

    protected $casts = ['lettrable' => 'boolean', 'imputable' => 'boolean', 'actif' => 'boolean', 'classe' => 'integer', 'niveau' => 'integer'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Comptes sur lesquels on peut imputer une écriture. */
    public function scopeImputables(Builder $q): Builder
    {
        return $q->where('imputable', true)->where('actif', true);
    }

    /** Recherche par code (préfixe) ou par libellé. */
    public function scopeRecherche(Builder $q, string $texte): Builder
    {
        $like = addcslashes(trim($texte), '\\%_');

        return $q->where(fn ($w) => $w->where('code', 'like', $like . '%')->orWhere('libelle', 'like', '%' . $like . '%'));
    }

    public function estAuxiliaire(): bool
    {
        return $this->type !== self::GENERAL;
    }

    public function intitule(): string
    {
        return $this->code . ' - ' . $this->libelle;
    }
}
