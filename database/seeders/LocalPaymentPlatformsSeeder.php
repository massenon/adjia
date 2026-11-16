<?php

namespace Database\Seeders;

use App\Models\PaymentPlatform;
use Illuminate\Database\Seeder;

/**
 * Moyens de commande/paiement utilisés au Bénin : FedaPay, KKiaPay et WhatsApp.
 * Idempotent : peut être relancé sans créer de doublon.
 */
class LocalPaymentPlatformsSeeder extends Seeder
{
    public const PLATFORMS = [
        'fedapay' => 'FedaPay',
        'kkiapay' => 'KKiaPay',
        'whatsapp' => 'WhatsApp',
    ];

    public function run()
    {
        foreach (self::PLATFORMS as $slug => $name) {
            PaymentPlatform::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'image' => '', 'status' => ACTIVE]
            );
        }
    }
}
