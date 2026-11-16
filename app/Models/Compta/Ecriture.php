<?php

namespace App\Models\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Exceptions\Compta\EcritureImmuableException;
use Illuminate\Database\Eloquent\Model;

/**
 * En-tête d'écriture. Brouillon : modifiable. Validée : IMMUABLE (ni modification ni suppression, même en passant par
 * le modèle) ; on corrige par une écriture d'extourne. Une écriture ne peut être validée que si elle est équilibrée
 * (Σ débits = Σ crédits, entiers FCFA), numérotée et rattachée à un exercice et à une période : cette garde est ici,
 * en plus du contrôle du JournalEntryService.
 */
class Ecriture extends Model
{
    public const BROUILLON = 'brouillon';
    public const VALIDEE = 'validee';

    public const NORMALE = 'normale';
    public const CLOTURE = 'cloture';
    public const A_NOUVEAU = 'a_nouveau';

    public const STATUTS = [self::BROUILLON => 'Brouillon', self::VALIDEE => 'Validée'];

    protected $table = 'compta_ecritures';

    protected $guarded = ['id'];

    protected $casts = ['date_ecriture' => 'date', 'total_debit' => 'integer', 'total_credit' => 'integer', 'validee_le' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (self $e) {
            if ($e->getOriginal('statut') === self::VALIDEE) {
                throw new EcritureImmuableException('Une écriture validée ne peut plus être modifiée : corrigez-la par une écriture d’extourne.');
            }
            if ($e->statut === self::VALIDEE) {
                $e->garantirValidable();
            }
        });

        static::deleting(function (self $e) {
            if ($e->getOriginal('statut') === self::VALIDEE) {
                throw new EcritureImmuableException('Une écriture validée ne peut pas être supprimée : corrigez-la par une écriture d’extourne.');
            }
        });
    }

    private function garantirValidable(): void
    {
        $totaux = Ligne::where('ecriture_id', $this->id)->selectRaw('COALESCE(SUM(debit), 0) AS d, COALESCE(SUM(credit), 0) AS c, COUNT(*) AS n, SUM(compte_id IS NULL) AS sans_compte')->first();
        if ((int) $totaux->n < 2 || (int) $totaux->d <= 0 || (int) $totaux->d !== (int) $totaux->c) {
            throw new ComptaException('Écriture déséquilibrée : le total des débits (' . (int) $totaux->d . ') doit être égal au total des crédits (' . (int) $totaux->c . ').');
        }
        if ((int) $totaux->sans_compte > 0 || $this->numero === null || $this->exercice_id === null || $this->periode_id === null) {
            throw new ComptaException('Une écriture validée doit avoir tous ses comptes, un numéro, un exercice et une période.');
        }
    }

    public function journal()
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function exercice()
    {
        return $this->belongsTo(Exercice::class, 'exercice_id');
    }

    public function lignes()
    {
        return $this->hasMany(Ligne::class, 'ecriture_id')->orderBy('position')->orderBy('id');
    }

    public function extourneDe()
    {
        return $this->belongsTo(self::class, 'extourne_de_id');
    }

    /** Écriture d'extourne qui annule celle-ci, s'il y en a une. */
    public function extourne()
    {
        return $this->hasOne(self::class, 'extourne_de_id');
    }

    public function estValidee(): bool
    {
        return $this->statut === self::VALIDEE;
    }

    public function estBrouillon(): bool
    {
        return $this->statut === self::BROUILLON;
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function classeBadge(): string
    {
        return $this->estValidee() ? 'adm-badge--success' : 'adm-badge--warning';
    }

    /** Numéro, ou « Brouillon » tant qu'il n'est pas attribué. */
    public function reference(): string
    {
        return $this->numero ?? 'Brouillon';
    }
}
