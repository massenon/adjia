<?php

namespace App\Http\Services\Payments;

/**
 * Transaction telle que rapportée par l'API du prestataire (jamais par le client).
 */
class VerifiedTransaction
{
    /** @var string */
    public $id;

    /** @var bool */
    public $paid;

    /** @var int Montant en unités entières de la devise */
    public $amount;

    /** @var string */
    public $currency;

    /** @var string Référence de commande renvoyée par le prestataire */
    public $reference;

    public function __construct(string $id, bool $paid, int $amount, string $currency, string $reference)
    {
        $this->id = $id;
        $this->paid = $paid;
        $this->amount = $amount;
        $this->currency = strtoupper($currency);
        $this->reference = $reference;
    }
}
