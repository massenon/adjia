<?php

namespace App\Exceptions\Facturation;

/** Tentative de modifier ou supprimer un document déjà émis (la correction passe par un avoir). */
class DocumentImmuableException extends FacturationException
{
}
