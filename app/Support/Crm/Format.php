<?php

namespace App\Support\Crm;

class Format
{
    public static function fcfa($amount): string
    {
        return number_format((float) $amount, 0, ',', ' ') . ' FCFA';
    }
}
