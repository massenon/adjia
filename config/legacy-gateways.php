<?php

/*
|--------------------------------------------------------------------------
| Passerelles et réglages hérités (administration « Moyens de paiement »)
|--------------------------------------------------------------------------
| Ces clés sont lues dans .env uniquement ici, afin que « php artisan config:cache »
| fonctionne : le reste de l'application utilise config('legacy-gateways.*').
| Les formulaires d'administration réécrivent .env ; après une modification en production,
| relancer « php artisan config:cache » pour que le changement soit pris en compte.
*/

return [
    'cod' => [
        'name' => env('COD_NAME'),
        'status' => env('COD_STATUS'),
        'image' => env('COD_IMAGE'),
    ],
    'paypal_sandbox' => env('PAYPAL_SANDBOX'),
    'sslcz' => [
        'store_id' => env('SSLCZ_STORE_ID'),
        'store_password' => env('SSLCZ_STORE_PASSWORD'),
    ],
    'mollie_key' => env('MOLLIE_KEY'),
    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'merchant_email' => env('MERCHANT_EMAIL', 'marchant@gmail.com'),
    ],
    'instamojo' => [
        'url' => env('IM_URL'),
        'api_key' => env('IM_API_KEY'),
        'auth_token' => env('IM_AUTH_TOKEN'),
    ],
    'bank' => [
        'name' => env('BANK_NAME'),
        'swift_code' => env('BANK_SWIFT_CODE'),
        'routing_number' => env('BANK_ROUTING_NUMBER'),
        'account_number' => env('BANK_ACCOUNT_NUMBER'),
        'account_holder_name' => env('BANK_ACCOUNT_HOLDER_NAME'),
        'account_branch' => env('BANK_ACCOUNT_BRANCH'),
    ],
    'mail_driver' => env('MAIL_DRIVER'),
];
