<?php

namespace App\Exceptions\Facturation;

use RuntimeException;

/** Règle métier de la facturation non respectée ; le message est en français et peut être affiché tel quel. */
class FacturationException extends RuntimeException
{
}
