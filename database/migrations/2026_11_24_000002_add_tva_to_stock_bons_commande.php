<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** TVA facultative d'un bon de commande fournisseur, utilisée par la comptabilité (TVA récupérable). Vide = pas de TVA. */
class AddTvaToStockBonsCommande extends Migration
{
    public function up()
    {
        Schema::table('stock_bons_commande', function (Blueprint $table) {
            $table->decimal('tva_taux', 5, 2)->nullable()->after('total');
        });
    }

    public function down()
    {
        Schema::table('stock_bons_commande', function (Blueprint $table) {
            $table->dropColumn('tva_taux');
        });
    }
}
