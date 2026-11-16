<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Article de la base de connaissances. Les textes peuvent contenir des variables {{whatsapp}}, {{telephone}},
 * {{adresse}}, {{email}}, {{delai_livraison}} : elles sont remplacées à l'affichage (jamais écrites en dur).
 */
class ChatKbArticle extends Model
{
    public const STATUTS = ['publie' => 'Publié', 'brouillon' => 'Brouillon'];

    /** Types d'action autorisés (liste blanche) : l'URL est toujours produite par le serveur. */
    public const ACTIONS = [
        'devis' => 'Ouvrir la demande de devis',
        'whatsapp' => 'Commander via WhatsApp',
        'lien' => 'Lien vers une page du site',
        'suivi' => 'Suivre ma commande (formulaire)',
        'rappel' => 'Être rappelé (formulaire)',
        'transfert' => 'Continuer sur WhatsApp (avec résumé)',
    ];

    protected $table = 'chat_kb_articles';

    protected $fillable = [
        'cle', 'categorie_id', 'titre', 'question', 'variantes', 'reponse', 'details', 'mots_cles', 'actions', 'langue',
        'statut', 'priorite', 'ordre', 'a_valider', 'relu_le',
    ];

    protected $casts = [
        'variantes' => 'array', 'mots_cles' => 'array', 'actions' => 'array', 'a_valider' => 'boolean',
        'relu_le' => 'date', 'priorite' => 'integer', 'ordre' => 'integer',
    ];

    protected static function booted()
    {
        $oublier = fn () => Cache::forget('chat.corpus');
        static::saved($oublier);
        static::deleted($oublier);
    }

    public function categorie()
    {
        return $this->belongsTo(ChatKbCategory::class, 'categorie_id');
    }

    public function scopePublies(Builder $q): Builder
    {
        return $q->where('statut', 'publie')->where('langue', 'fr');
    }
}
