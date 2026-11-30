<?php

namespace App\Models\Facturation;

use App\Exceptions\Facturation\DocumentImmuableException;
use App\Models\Admin\Product;
use Illuminate\Database\Eloquent\Model;

/** Ligne de document. Elle n'est modifiable que tant que le document est un brouillon. */
class Ligne extends Model
{
    protected $table = 'fact_lignes';

    protected $guarded = ['id'];

    protected $casts = ['prix_unitaire' => 'integer', 'total_ht' => 'integer'];

    protected static function booted(): void
    {
        $garde = function (self $ligne) {
            $document = $ligne->relationLoaded('document') ? $ligne->document : $ligne->document()->first();
            if ($document !== null && $document->getOriginal('statut') !== Document::BROUILLON) {
                throw new DocumentImmuableException('Les lignes d’un document émis ne peuvent plus être modifiées. Corrigez-le par un avoir sur facture pro forma.');
            }
        };
        static::creating($garde);
        static::updating($garde);
        static::deleting($garde);
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function produit()
    {
        return $this->belongsTo(Product::class, 'produit_id');
    }
}
