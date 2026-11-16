<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Fournisseur de matières, consommables ou produits. */
class Fournisseur extends Model
{
    protected $table = 'stock_fournisseurs';

    protected $guarded = ['id'];

    protected $casts = ['actif' => 'boolean'];

    public function prix()
    {
        return $this->hasMany(FournisseurArticle::class, 'fournisseur_id');
    }

    public function bonsCommande()
    {
        return $this->hasMany(BonCommande::class, 'fournisseur_id');
    }

    /** Numéro WhatsApp (ou, à défaut, téléphone) réduit aux chiffres, pour un lien wa.me ; null s'il est inutilisable. */
    public function numeroWhatsapp(): ?string
    {
        $chiffres = preg_replace('/\D+/', '', (string) ($this->whatsapp ?: $this->telephone));

        return strlen($chiffres) >= 8 ? $chiffres : null;
    }
}
