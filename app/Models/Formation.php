<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Formation proposée par l'atelier. Visible sur /formations uniquement si `publie` est vrai. */
class Formation extends Model
{
    public const NIVEAUX = ['initiation' => 'Initiation', 'perfectionnement' => 'Perfectionnement'];

    protected $guarded = [];

    protected $casts = ['publie' => 'boolean', 'prix' => 'integer', 'ordre' => 'integer'];

    protected static function booted()
    {
        static::saving(function (Formation $f) {
            if (!$f->slug) {
                $base = Str::slug($f->titre) ?: 'formation';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->where('id', '!=', (int) $f->id)->exists(); $i++) {
                    $slug = $base . '-' . $i;
                }
                $f->slug = $slug;
            }
        });
    }

    public function sessions()
    {
        return $this->hasMany(FormationSession::class)->orderBy('date_debut');
    }

    public function faqs()
    {
        return $this->hasMany(FormationFaq::class)->orderBy('ordre')->orderBy('id');
    }

    public function inscriptions()
    {
        return $this->hasMany(FormationInscription::class);
    }

    public function scopePubliees($query)
    {
        return $query->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    /** Transforme un champ « une ligne = un élément » en liste. */
    public static function lignes(?string $texte): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $texte))));
    }

    public function duree(): ?string
    {
        $parts = [];
        if ($this->duree_jours) {
            $parts[] = $this->duree_jours . ' ' . ($this->duree_jours > 1 ? 'jours' : 'jour');
        }
        if ($this->duree_heures) {
            $parts[] = $this->duree_heures . ' h';
        }

        return $parts ? implode(' · ', $parts) : null;
    }

    /** Sessions à venir et ouvertes aux inscriptions. */
    public function sessionsOuvertes()
    {
        return $this->sessions->filter(fn ($s) => $s->statut === 'ouverte' && $s->date_debut >= now()->startOfDay());
    }
}
