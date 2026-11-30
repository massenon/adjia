<?php

namespace App\Models\Facturation;

use App\Exceptions\Facturation\DocumentImmuableException;
use App\Models\Admin\Order;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\DevisDemande;
use App\Models\User;
use App\Support\Facturation\ProForma;
use App\Support\Crm\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Devis, facture (pro forma : le type technique reste « facture ») ou avoir. Un document n'est librement modifiable qu'à l'état de brouillon : dès qu'il est émis
 * (numéro attribué), seuls le statut, les montants encaissés et quelques horodatages peuvent encore changer.
 */
class Document extends Model
{
    public const DEVIS = 'devis';
    public const FACTURE = 'facture';
    public const AVOIR = 'avoir';

    public const TYPES = [self::DEVIS => 'Devis', self::FACTURE => ProForma::LIBELLE, self::AVOIR => ProForma::LIBELLE_AVOIR];

    /** Segment d'URL (pluriel) => type. */
    public const SEGMENTS = ['devis' => self::DEVIS, 'factures' => self::FACTURE, 'avoirs' => self::AVOIR];

    public const BROUILLON = 'brouillon';

    public const STATUTS = [
        self::DEVIS => ['brouillon' => 'Brouillon', 'envoye' => 'Envoyé', 'accepte' => 'Accepté', 'refuse' => 'Refusé', 'expire' => 'Expiré'],
        self::FACTURE => ['brouillon' => 'Brouillon', 'emise' => 'Émise', 'partiellement_payee' => 'Partiellement payée', 'payee' => ProForma::ACQUITTEE, 'annulee' => 'Annulée'],
        self::AVOIR => ['brouillon' => 'Brouillon', 'emis' => 'Émis'],
    ];

    /** Classe de badge (adjia-admin.css) par statut. */
    public const BADGES = [
        'brouillon' => 'adm-badge--muted', 'envoye' => 'adm-badge--info', 'accepte' => 'adm-badge--success', 'refuse' => 'adm-badge--danger',
        'expire' => 'adm-badge--warning', 'emise' => 'adm-badge--info', 'partiellement_payee' => 'adm-badge--warning',
        'payee' => 'adm-badge--success', 'annulee' => 'adm-badge--danger', 'emis' => 'adm-badge--primary',
    ];

    /** Colonnes autorisées pour le tri de la liste. */
    public const TRIS = ['numero', 'client_nom', 'date_emission', 'date_echeance', 'total_ttc', 'statut', 'created_at'];

    /** Expression SQL du solde restant dû, pour filtres et totaux. */
    public const SQL_SOLDE = '(total_ttc - montant_avoirs - montant_paye)';

    /** Seuls champs modifiables une fois le document émis. */
    private const MUTABLES = [
        'statut', 'montant_paye', 'montant_avoirs', 'envoye_le', 'consulte_le', 'accepte_le', 'accepte_nom', 'refuse_le',
        'mecef_numero', 'mecef_code', 'mecef_nim', 'mecef_qr', 'jeton', 'updated_by', 'updated_at',
    ];

    protected $table = 'fact_documents';

    protected $guarded = ['id'];

    protected $casts = [
        'societe' => 'array',
        'date_emission' => 'date',
        'date_echeance' => 'date',
        'validite_jusqu_au' => 'date',
        'tva_active' => 'boolean',
        'envoye_le' => 'datetime',
        'consulte_le' => 'datetime',
        'accepte_le' => 'datetime',
        'refuse_le' => 'datetime',
        'sous_total_brut' => 'integer', 'remise_total' => 'integer', 'total_ht' => 'integer', 'total_tva' => 'integer',
        'total_ttc' => 'integer', 'montant_paye' => 'integer', 'montant_avoirs' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $d) {
            $d->jeton ??= Str::random(40);
        });

        static::updating(function (self $d) {
            if ($d->getOriginal('statut') === self::BROUILLON) {
                return;
            }
            if (array_diff(array_keys($d->getDirty()), self::MUTABLES) !== []) {
                throw new DocumentImmuableException('Ce document est émis : il ne peut plus être modifié. Corrigez-le par un avoir sur facture pro forma.');
            }
        });

        static::deleting(function (self $d) {
            if ($d->getOriginal('statut') !== self::BROUILLON || $d->numero !== null) {
                throw new DocumentImmuableException('Un document émis ne peut pas être supprimé. Annulez une facture pro forma par un avoir.');
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function commande()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function opportunite()
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    public function demande()
    {
        return $this->belongsTo(DevisDemande::class, 'devis_demande_id');
    }

    public function lignes()
    {
        return $this->hasMany(Ligne::class, 'document_id')->orderBy('position')->orderBy('id');
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class, 'document_id')->orderBy('date_paiement')->orderBy('id');
    }

    public function journal()
    {
        return $this->hasMany(JournalEntry::class, 'document_id')->latest('created_at')->latest('id');
    }

    public function estBrouillon(): bool
    {
        return $this->statut === self::BROUILLON;
    }

    public function estDevis(): bool
    {
        return $this->type === self::DEVIS;
    }

    public function estFacture(): bool
    {
        return $this->type === self::FACTURE;
    }

    /** Facture pro forma ou avoir sur facture pro forma : documents qui portent la mention « non valable comme facture normalisée ». */
    public function estProForma(): bool
    {
        return $this->estFacture() || $this->estAvoir();
    }

    public function estAvoir(): bool
    {
        return $this->type === self::AVOIR;
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->type][$this->statut] ?? $this->statut;
    }

    public function classeBadge(): string
    {
        return self::BADGES[$this->statut] ?? 'adm-badge--muted';
    }

    /** Numéro, ou « Brouillon » tant que le numéro n'est pas attribué. */
    public function reference(): string
    {
        return $this->numero ?? ('Brouillon (' . Str::lower($this->libelleType()) . ')');
    }

    /** Solde restant dû d'une facture pro forma (négatif : trop-perçu à rembourser après un avoir). */
    public function solde(): int
    {
        return $this->total_ttc - $this->montant_avoirs - $this->montant_paye;
    }

    public function estEnRetard(): bool
    {
        return $this->estFacture()
            && in_array($this->statut, ['emise', 'partiellement_payee'], true)
            && $this->date_echeance !== null
            && $this->date_echeance->lt(today())
            && $this->solde() > 0;
    }

    public function estPerime(): bool
    {
        return $this->estDevis() && $this->validite_jusqu_au !== null && $this->validite_jusqu_au->lt(today());
    }

    public function peutEtreAccepte(): bool
    {
        return $this->estDevis() && $this->statut === 'envoye' && ! $this->estPerime();
    }

    /** Factures pro forma à encaisser (émises ou partiellement payées). */
    public function scopeAEncaisser(Builder $q): Builder
    {
        return $q->where('type', self::FACTURE)->whereIn('statut', ['emise', 'partiellement_payee']);
    }

    /** Filtres de liste : q, statut (ou « en_retard »), client_id, du, au, tri, sens. */
    public function scopeFiltrer(Builder $query, array $f): Builder
    {
        $q = is_string($f['q'] ?? null) ? trim($f['q']) : '';
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $query->where(fn (Builder $w) => $w->where('numero', 'like', $like)
                ->orWhere('client_nom', 'like', $like)
                ->orWhere('client_entreprise', 'like', $like)
                ->orWhere('objet', 'like', $like));
        }
        if (! empty($f['client_id'])) {
            $query->where('client_id', (int) $f['client_id']);
        }
        if (! empty($f['du']) && strtotime((string) $f['du'])) {
            $query->whereDate('date_emission', '>=', $f['du']);
        }
        if (! empty($f['au']) && strtotime((string) $f['au'])) {
            $query->whereDate('date_emission', '<=', $f['au']);
        }
        if (($f['statut'] ?? null) === 'en_retard') {
            $query->aEncaisser()->whereDate('date_echeance', '<', today())->whereRaw(self::SQL_SOLDE . ' > 0');
        } elseif (! empty($f['statut']) && is_string($f['statut'])) {
            $query->where('statut', $f['statut']);
        }

        $tri = in_array($f['tri'] ?? '', self::TRIS, true) ? $f['tri'] : 'created_at';
        $sens = ($f['sens'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($tri, $sens)->orderBy('id', 'desc');
    }

    /** Lien WhatsApp du client avec le message fourni (null si aucun numéro). */
    public function lienWhatsapp(string $message): ?string
    {
        return PhoneNumber::whatsappUrl($this->client_telephone, $message);
    }
}
