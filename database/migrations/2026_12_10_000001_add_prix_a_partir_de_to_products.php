<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Prix de départ affiché « À partir de N FCFA » sur un produit sur demande (Price = 0) : n'ouvre aucun achat en ligne.
            $table->unsignedInteger('prix_a_partir_de')->nullable()->after('price_from');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('prix_a_partir_de');
        });
    }
};
