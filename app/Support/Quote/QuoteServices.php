<?php

namespace App\Support\Quote;

/** Services proposables dans le formulaire de devis (les cinq de config/adjia-services.php + « autre »). */
class QuoteServices
{
    public const AUTRE = 'autre';

    /** @return array<string, string> identifiant => libellé */
    public static function options(): array
    {
        $options = [];
        foreach (config('adjia-services') as $service) {
            $options[$service['id']] = $service['name'];
        }

        return $options + [self::AUTRE => 'Autre / produit du catalogue'];
    }

    public static function label(string $id): string
    {
        return self::options()[$id] ?? self::options()[self::AUTRE];
    }
}
