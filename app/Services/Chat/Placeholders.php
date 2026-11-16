<?php

namespace App\Services\Chat;

use App\Models\Setting;

/**
 * Variables dynamiques des textes de la base de connaissances : {{whatsapp}}, {{telephone}}, {{adresse}}, {{email}},
 * {{delai_livraison}}. Elles sont lues dans les réglages du site à l'affichage (jamais écrites en dur dans les articles).
 */
class Placeholders
{
    public const VARIABLES = ['whatsapp', 'telephone', 'adresse', 'email', 'delai_livraison'];

    private ?array $valeurs = null;

    public function resolve(string $texte): string
    {
        if (! str_contains($texte, '{{')) {
            return $texte;
        }
        $valeurs = $this->valeurs();

        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => $valeurs[$m[1]] ?? $m[0], $texte);
    }

    /** @return array<string, string> */
    public function valeurs(): array
    {
        if ($this->valeurs !== null) {
            return $this->valeurs;
        }
        $s = Setting::whereIn('slug', ['whatsapp', 'call_us', 'address', 'state', 'country', 'email', 'estimating_delivery'])->pluck('value', 'slug');
        $adresse = implode(', ', array_filter([trim((string) ($s['address'] ?? '')), trim((string) ($s['state'] ?? '')), trim((string) ($s['country'] ?? ''))]));
        $tel = trim((string) ($s['call_us'] ?? ''));

        return $this->valeurs = [
            'whatsapp' => trim((string) ($s['whatsapp'] ?? '')) ?: ($tel ?: 'notre numéro WhatsApp (page Contact)'),
            'telephone' => $tel ?: 'notre numéro de téléphone (page Contact)',
            'adresse' => $adresse ?: 'notre atelier d’Abomey-Calavi',
            'email' => trim((string) ($s['email'] ?? '')) ?: 'l’adresse e-mail de la page Contact',
            'delai_livraison' => trim((string) ($s['estimating_delivery'] ?? '')) ?: 'indiqué dans votre devis',
        ];
    }
}
