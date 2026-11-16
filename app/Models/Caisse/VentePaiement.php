<?php

namespace App\Models\Caisse;

use App\Models\Facturation\Paiement;
use Illuminate\Database\Eloquent\Model;

class VentePaiement extends Model
{
    public const OPERATEURS = ['mtn' => 'MTN', 'moov' => 'Moov'];

    protected $table = 'caisse_paiements';

    protected $guarded = ['id'];

    protected $casts = ['montant' => 'integer', 'recu' => 'integer', 'rendu' => 'integer'];

    public function libelleMode(): string
    {
        $libelle = Paiement::MODES[$this->mode] ?? $this->mode;

        return $this->operateur ? $libelle . ' ' . (self::OPERATEURS[$this->operateur] ?? $this->operateur) : $libelle;
    }
}
