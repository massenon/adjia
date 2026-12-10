<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Réalisation ADJIA affichée sur /nos-realisations : photo, vidéo ou témoignage vidéo (citation et client facultatifs,
 * affichés seulement s'ils sont renseignés). Visible uniquement si `publie` est vrai.
 */
class Realisation extends Model
{
    public const TYPES = ['photo' => 'Photo', 'video' => 'Vidéo'];

    public const CATEGORIES = [
        'enseignes' => 'Enseignes',
        'trophees' => 'Trophées et plaques',
        'decoration' => 'Décoration',
        'autres' => 'Autres réalisations',
    ];

    public const DOSSIER = 'uploaded_files/realisations';

    protected $guarded = [];

    protected $casts = ['publie' => 'boolean', 'ordre' => 'integer', 'largeur' => 'integer', 'hauteur' => 'integer'];

    protected static function booted()
    {
        static::saving(function (Realisation $r) {
            if (! $r->slug) {
                $base = Str::slug($r->titre) ?: 'realisation';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->where('id', '!=', (int) $r->id)->exists(); $i++) {
                    $slug = $base . '-' . $i;
                }
                $r->slug = $slug;
            }
        });
    }

    /** Produits de la boutique que cette réalisation illustre. */
    public function produits()
    {
        return $this->belongsToMany(\App\Models\Admin\Product::class, 'product_realisation')->withPivot('ordre');
    }

    public function scopePubliees($query)
    {
        return $query->where('publie', true)->orderBy('ordre')->orderBy('id');
    }

    public function estVideo(): bool
    {
        return $this->type === 'video';
    }

    public function estExterne(): bool
    {
        return str_starts_with((string) $this->fichier, 'https://');
    }

    /** URL publique du fichier (photo ou vidéo). */
    public function urlFichier(): string
    {
        return $this->estExterne() ? $this->fichier : asset($this->fichier);
    }

    /** Chemin de l'image de présentation (la photo elle-même, ou l'affiche de la vidéo). */
    public function cheminImage(): ?string
    {
        return $this->estVideo() ? $this->affiche : $this->fichier;
    }

    public function typeMime(): string
    {
        return match (strtolower(pathinfo((string) $this->fichier, PATHINFO_EXTENSION))) {
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            default => 'video/mp4',
        };
    }

    public function libelleCategorie(): string
    {
        return self::CATEGORIES[$this->categorie] ?? self::CATEGORIES['autres'];
    }

    /** Carte « témoignage » : citation ou nom du client renseigné. */
    public function aTemoignage(): bool
    {
        return filled($this->citation) || filled($this->client_nom);
    }
}
