<?php

namespace App\Support\Emails;

use App\Models\Setting;
use App\Support\Crm\PhoneNumber;

/**
 * Identité de l'expéditeur affichée dans tous les e-mails (logo, coordonnées), lue dans les réglages du site.
 */
class EmailBrand
{
    public const COLOR = '#986848';

    public function __construct(
        public string $name,
        public ?string $logoUrl,
        public string $email,
        public string $phone,
        public string $whatsappNumber,
        public string $address,
        public string $siteUrl,
    ) {
    }

    public static function current(): self
    {
        $s = Setting::whereIn('slug', ['app_title', 'main_logo', 'email', 'call_us', 'whatsapp', 'address', 'state', 'country'])
            ->pluck('value', 'slug');

        $logo = trim((string) ($s['main_logo'] ?? ''));
        $phone = trim((string) ($s['call_us'] ?? ''));
        $whatsapp = trim((string) ($s['whatsapp'] ?? '')) ?: $phone;

        return new self(
            name: trim((string) ($s['app_title'] ?? '')) ?: config('app.name'),
            logoUrl: $logo !== '' ? url(IMG_LOGO_PATH . $logo) : null,
            email: trim((string) ($s['email'] ?? '')),
            phone: $phone,
            whatsappNumber: (string) PhoneNumber::international($whatsapp),
            address: implode(', ', array_filter([$s['address'] ?? null, $s['state'] ?? null, $s['country'] ?? null])),
            siteUrl: url('/'),
        );
    }

    /** Lien WhatsApp avec message pré-rempli (null si aucun numéro n'est configuré). */
    public function whatsappUrl(string $message = ''): ?string
    {
        if ($this->whatsappNumber === '') {
            return null;
        }

        return 'https://wa.me/' . $this->whatsappNumber . ($message !== '' ? '?text=' . rawurlencode($message) : '');
    }
}
