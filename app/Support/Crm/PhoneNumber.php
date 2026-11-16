<?php

namespace App\Support\Crm;

/**
 * Normalisation des numéros de téléphone et construction des liens tel: / wa.me.
 */
class PhoneNumber
{
    /** Garde le « + » initial et les chiffres ; « 00 » devient « + ». */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $plus = str_starts_with($value, '+');
        $digits = preg_replace('/\D+/', '', $value);
        if ($digits === '') {
            return null;
        }
        if (! $plus && str_starts_with($digits, '00')) {
            $plus = true;
            $digits = substr($digits, 2);
        }

        return ($plus ? '+' : '') . $digits;
    }

    /** Chiffres au format international, sans « + » (attendu par wa.me). */
    public static function international(?string $value): ?string
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            return null;
        }
        if (str_starts_with($normalized, '+')) {
            return substr($normalized, 1);
        }

        return config('crm.indicatif_pays') . $normalized;
    }

    public static function whatsappUrl(?string $value, string $message = ''): ?string
    {
        $number = self::international($value);
        if ($number === null) {
            return null;
        }

        return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
    }

    public static function telUrl(?string $value): ?string
    {
        $normalized = self::normalize($value);

        return $normalized === null ? null : 'tel:' . $normalized;
    }
}
