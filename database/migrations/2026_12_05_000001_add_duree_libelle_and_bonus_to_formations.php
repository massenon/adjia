<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDureeLibelleAndBonusToFormations extends Migration
{
    public function up()
    {
        Schema::table('formations', function (Blueprint $table) {
            // Durée en toutes lettres (« 3 mois », « 2 semaines ») : les modules longs ne se comptent pas en jours.
            $table->string('duree_libelle', 60)->nullable()->after('duree_heures');
            // Avantages offerts avec la formation (une ligne = un élément).
            $table->text('bonus')->nullable()->after('livrable');
        });
    }

    public function down()
    {
        Schema::table('formations', function (Blueprint $table) {
            $table->dropColumn(['duree_libelle', 'bonus']);
        });
    }
}
