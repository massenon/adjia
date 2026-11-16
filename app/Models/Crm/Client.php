<?php

namespace App\Models\Crm;

use App\Models\User;
use App\Support\Crm\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_clients';

    public const STATUTS = [
        'prospect' => 'Prospect',
        'actif' => 'Actif',
        'inactif' => 'Inactif',
        'perdu' => 'Perdu',
    ];

    public const SOURCES = [
        'site' => 'Site web',
        'whatsapp' => 'WhatsApp',
        'appel' => 'Appel',
        'boutique' => 'Boutique',
        'recommandation' => 'Recommandation',
        'autre' => 'Autre',
    ];

    /** Colonnes autorisées pour le tri. */
    public const TRIS = ['nom', 'entreprise', 'ville', 'statut', 'source', 'valeur_totale', 'derniere_interaction_at', 'created_at'];

    protected $fillable = [
        'nom', 'entreprise', 'telephone', 'whatsapp', 'email', 'adresse', 'ville', 'source', 'statut',
        'etiquettes', 'notes', 'responsable_id', 'consentement_newsletter', 'user_id',
        'derniere_interaction_at', 'valeur_totale',
    ];

    protected $casts = [
        'etiquettes' => 'array',
        'consentement_newsletter' => 'boolean',
        'derniere_interaction_at' => 'datetime',
        'valeur_totale' => 'integer',
    ];

    public function setTelephoneAttribute($value): void
    {
        $this->attributes['telephone'] = PhoneNumber::normalize($value);
    }

    public function setWhatsappAttribute($value): void
    {
        $this->attributes['whatsapp'] = PhoneNumber::normalize($value);
    }

    public function setEmailAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['email'] = $value === '' ? null : mb_strtolower($value);
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function interactions()
    {
        return $this->hasMany(Interaction::class, 'client_id');
    }

    public function opportunites()
    {
        return $this->hasMany(Opportunite::class, 'client_id');
    }

    public function relances()
    {
        return $this->hasMany(Relance::class, 'client_id');
    }

    /** Filtres de liste : q (recherche), statut, source, tri, sens. */
    public function scopeFiltrer(Builder $query, array $filtres): Builder
    {
        $q = is_string($filtres['q'] ?? null) ? trim($filtres['q']) : '';
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $query->where(function (Builder $w) use ($like) {
                $w->where('nom', 'like', $like)
                    ->orWhere('entreprise', 'like', $like)
                    ->orWhere('telephone', 'like', $like)
                    ->orWhere('whatsapp', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('ville', 'like', $like);
            });
        }
        if (in_array($filtres['statut'] ?? null, array_keys(self::STATUTS), true)) {
            $query->where('statut', $filtres['statut']);
        }
        if (in_array($filtres['source'] ?? null, array_keys(self::SOURCES), true)) {
            $query->where('source', $filtres['source']);
        }

        $tri = in_array($filtres['tri'] ?? '', self::TRIS, true) ? $filtres['tri'] : 'created_at';
        $sens = ($filtres['sens'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($tri, $sens)->orderBy('id', 'desc');
    }

    public function messageModele(): string
    {
        return str_replace('{nom}', $this->nom, config('crm.message_whatsapp'));
    }

    public function lienWhatsapp(?string $message = null): ?string
    {
        return PhoneNumber::whatsappUrl($this->whatsapp ?: $this->telephone, $message ?? $this->messageModele());
    }

    public function lienTelephone(): ?string
    {
        return PhoneNumber::telUrl($this->telephone ?: $this->whatsapp);
    }

    /** Recalcule la valeur totale (opportunités gagnées). */
    public function recalculerValeur(): void
    {
        $this->forceFill([
            'valeur_totale' => (int) $this->opportunites()->where('etape', 'gagne')->sum('montant'),
        ])->save();
    }
}
