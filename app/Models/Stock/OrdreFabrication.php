<?php

namespace App\Models\Stock;

use App\Models\Admin\Order;
use App\Models\Facturation\Document;
use Illuminate\Database\Eloquent\Model;

/** Ordre de fabrication : à la validation, les matières de la nomenclature sortent du stock. */
class OrdreFabrication extends Model
{
    public const BROUILLON = 'brouillon';
    public const VALIDE = 'valide';
    public const ANNULE = 'annule';

    public const STATUTS = [self::BROUILLON => 'Brouillon', self::VALIDE => 'Validé', self::ANNULE => 'Annulé'];

    protected $table = 'stock_ordres_fabrication';

    protected $attributes = ['statut' => self::BROUILLON];

    protected $guarded = ['id', 'numero', 'statut'];

    protected $casts = ['date_prevue' => 'date', 'valide_le' => 'datetime'];

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }

    public function commande()
    {
        return $this->belongsTo(Order::class, 'commande_id');
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function lignes()
    {
        return $this->hasMany(OrdreFabricationLigne::class, 'ordre_id')->orderBy('id');
    }

    public function estBrouillon(): bool
    {
        return $this->statut === self::BROUILLON;
    }

    public function reference(): string
    {
        return $this->numero ?? 'Brouillon n° ' . $this->id;
    }
}
