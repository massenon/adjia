<?php

namespace App\Exceptions\Compta;

use RuntimeException;

/** Règle comptable non respectée : le message est rédigé en français pour être affiché tel quel à l'utilisateur. */
class ComptaException extends RuntimeException
{
}
