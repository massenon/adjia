<?php

namespace App\Exceptions\Caisse;

use RuntimeException;

/** Règle métier de la caisse non respectée ; le message est en français et affichable tel quel. */
class CaisseException extends RuntimeException
{
}
