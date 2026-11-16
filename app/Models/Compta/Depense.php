<?php

namespace App\Models\Compta;

use App\Models\Stock\Fournisseur;
use Illuminate\Database\Eloquent\Model;

/** Dépense ou charge courante saisie par le formulaire simplifié ; son écriture est générée par DepensePoster. */
class Depense extends Model
{
    public const MODES = [
        'especes' => 'Espèces (caisse)',
        'mobile_money' => 'Mobile Money',
        'virement' => 'Virement bancaire',
        'carte' => 'Carte bancaire',
        'cheque' => 'Chèque',
        'credit' => 'À payer plus tard (dette fournisseur)',
    ];

    protected $table = 'compta_depenses';

    protected $guarded = ['id'];

    protected $casts = ['date_depense' => 'date', 'montant_ht' => 'integer', 'montant_tva' => 'integer', 'montant_ttc' => 'integer'];

    public function compte()
    {
        return $this->belongsTo(Compte::class, 'compte_id');
    }

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class, 'fournisseur_id');
    }

    public function libelleMode(): string
    {
        return self::MODES[$this->mode] ?? $this->mode;
    }
}
