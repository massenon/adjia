<?php

namespace App\Models\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Crm\Client;
use App\Models\Facturation\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Vente de caisse validée. Immuable : un retour passe par un avoir (voir PosSaleService), jamais par une modification. */
class Vente extends Model
{
    public const ETATS = ['valide' => 'Validée', 'retour_partiel' => 'Retour partiel', 'annulee' => 'Annulée par retour'];

    public const BADGES = ['valide' => 'adm-badge--success', 'retour_partiel' => 'adm-badge--warning', 'annulee' => 'adm-badge--danger'];

    protected $table = 'caisse_ventes';

    protected $guarded = ['id'];

    protected $casts = [
        'vendu_le' => 'datetime', 'synchronise_le' => 'datetime', 'hors_ligne' => 'boolean', 'avertissements' => 'array',
        'sous_total' => 'integer', 'remise_totale' => 'integer', 'total_ht' => 'integer', 'total_tva' => 'integer', 'total_ttc' => 'integer',
        'montant_recu' => 'integer', 'rendu' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new CaisseException('Une vente validée ne peut plus être modifiée : utilisez un retour (avoir).'));
        static::deleting(fn () => throw new CaisseException('Une vente validée ne peut pas être supprimée.'));
    }

    public function session()
    {
        return $this->belongsTo(Session::class, 'session_id');
    }

    public function pointVente()
    {
        return $this->belongsTo(PointVente::class, 'point_vente_id');
    }

    public function caissier()
    {
        return $this->belongsTo(User::class, 'caissier_id');
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }

    public function lignes()
    {
        return $this->hasMany(VenteLigne::class, 'vente_id')->orderBy('id');
    }

    public function paiements()
    {
        return $this->hasMany(VentePaiement::class, 'vente_id')->orderBy('id');
    }

    public function retours()
    {
        return $this->hasMany(Retour::class, 'vente_id')->orderBy('id');
    }

    /** Filtres de l'historique : q (ticket, facture, client), du, au, point_vente_id, session_id, mode, etat. */
    public function scopeFiltrer(Builder $query, array $f): Builder
    {
        $q = is_string($f['q'] ?? null) ? trim($f['q']) : '';
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $query->where(fn (Builder $w) => $w->where('ticket_numero', 'like', $like)->orWhere('numero_provisoire', 'like', $like)
                ->orWhere('client_nom', 'like', $like)->orWhere('client_telephone', 'like', $like)
                ->orWhereHas('document', fn ($d) => $d->where('numero', 'like', $like)));
        }
        if (! empty($f['du']) && strtotime((string) $f['du'])) {
            $query->whereDate('vendu_le', '>=', $f['du']);
        }
        if (! empty($f['au']) && strtotime((string) $f['au'])) {
            $query->whereDate('vendu_le', '<=', $f['au']);
        }
        foreach (['point_vente_id', 'session_id'] as $cle) {
            if (! empty($f[$cle])) {
                $query->where($cle, (int) $f[$cle]);
            }
        }
        if (! empty($f['mode']) && is_string($f['mode'])) {
            $query->whereHas('paiements', fn ($p) => $p->where('mode', $f['mode']));
        }
        match ($f['etat'] ?? null) {
            'annulee' => $query->whereHas('document', fn ($d) => $d->where('statut', 'annulee')),
            'retour_partiel' => $query->whereHas('document', fn ($d) => $d->where('statut', '<>', 'annulee')->where('montant_avoirs', '>', 0)),
            'valide' => $query->whereHas('document', fn ($d) => $d->where('montant_avoirs', 0)),
            default => null,
        };

        return $query->orderByDesc('vendu_le')->orderByDesc('id');
    }

    /** Numéro à afficher : ticket définitif, sinon numéro provisoire hors ligne. */
    public function reference(): string
    {
        return $this->ticket_numero ?? ($this->numero_provisoire ?? ('#' . $this->id));
    }

    /** valide | retour_partiel | annulee, d'après la facture pro forma liée (qui doit être chargée). */
    public function etat(): string
    {
        $doc = $this->document;
        if ($doc === null) {
            return 'valide';
        }
        if ($doc->statut === 'annulee') {
            return 'annulee';
        }

        return $doc->montant_avoirs > 0 ? 'retour_partiel' : 'valide';
    }
}
