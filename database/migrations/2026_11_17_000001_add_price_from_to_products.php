<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPriceFromToProducts extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // Prix affiché « À partir de » (produits sur mesure dont le tarif dépend des dimensions)
            $table->boolean('price_from')->default(false)->after('Discount_Price');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('price_from');
        });
    }
}
