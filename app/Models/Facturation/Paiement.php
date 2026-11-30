<?php

namespace App\Models\Facturation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Encaissement (total ou partiel) d'une facture pro forma. Créé et supprimé uniquement par PaymentService. */
class Paiement extends Model
{
    public const MODES = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'carte' => 'Carte bancaire / TPE',
        'virement' => 'Virement bancaire',
        'fedapay' => 'FedaPay',
        'kkiapay' => 'KKiaPay',
        'cheque' => 'Chèque',
        'autre' => 'Autre',
    ];

    protected $table = 'fact_paiements';

    protected $guarded = ['id'];

    protected $casts = ['montant' => 'integer', 'date_paiement' => 'date'];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function libelleMode(): string
    {
        return self::MODES[$this->mode] ?? $this->mode;
    }
}
