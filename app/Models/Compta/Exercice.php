<?php

namespace App\Models\Compta;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Exercice extends Model
{
    public const OUVERT = 'ouvert';
    public const CLOTURE = 'cloture';

    protected $table = 'compta_exercices';

    protected $guarded = ['id'];

    protected $casts = ['date_debut' => 'date', 'date_fin' => 'date', 'a_nouveaux_generes' => 'boolean', 'resultat' => 'integer', 'cloture_le' => 'datetime'];

    public function periodes()
    {
        return $this->hasMany(Periode::class, 'exercice_id')->orderBy('date_debut');
    }

    public function scopeOuvert(Builder $q): Builder
    {
        return $q->where('statut', self::OUVERT);
    }

    public function estOuvert(): bool
    {
        return $this->statut === self::OUVERT;
    }

    public function contient(CarbonInterface $date): bool
    {
        return $date->toDateString() >= $this->date_debut->toDateString() && $date->toDateString() <= $this->date_fin->toDateString();
    }
}
