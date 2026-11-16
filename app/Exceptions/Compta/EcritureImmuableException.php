<?php

namespace App\Exceptions\Compta;

/** Tentative de modifier ou supprimer une écriture validée (la correction passe par une extourne). */
class EcritureImmuableException extends ComptaException
{
}
