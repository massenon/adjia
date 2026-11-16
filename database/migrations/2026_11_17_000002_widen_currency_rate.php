<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class WidenCurrencyRate extends Migration
{
    public function up()
    {
        // double(8,2) arrondissait 0,0016 à 0,00 : les taux depuis une monnaie faible (FCFA) devenaient nuls.
        DB::statement('ALTER TABLE currencies MODIFY convert_from_usd DOUBLE(16,8) NOT NULL');
    }

    public function down()
    {
        DB::statement('ALTER TABLE currencies MODIFY convert_from_usd DOUBLE(8,2) NOT NULL');
    }
}
