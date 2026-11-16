<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormationsTables extends Migration
{
    public function up()
    {
        Schema::create('formations', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->string('slug')->unique();
            $table->text('resume')->nullable();
            $table->text('objectifs')->nullable();      // une ligne = un objectif
            $table->text('public_vise')->nullable();
            $table->text('prerequis')->nullable();
            $table->string('niveau', 20)->default('initiation'); // initiation | perfectionnement
            $table->longText('programme')->nullable();   // une ligne = un module / un jour
            $table->unsignedSmallInteger('duree_jours')->nullable();
            $table->unsignedSmallInteger('duree_heures')->nullable();
            $table->unsignedSmallInteger('effectif_max')->nullable();
            $table->string('lieu')->nullable();
            $table->text('materiel_fourni')->nullable(); // une ligne = un élément
            $table->string('livrable')->nullable();
            $table->unsignedInteger('prix')->nullable(); // FCFA
            $table->string('image')->nullable();
            $table->boolean('publie')->default(false);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('formation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained('formations')->cascadeOnDelete();
            $table->date('date_debut');
            $table->unsignedSmallInteger('places')->nullable();
            $table->string('statut', 20)->default('ouverte'); // ouverte | complete | annulee
            $table->timestamps();
        });

        Schema::create('formation_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained('formations')->cascadeOnDelete();
            $table->string('question');
            $table->text('reponse');
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('formation_faqs');
        Schema::dropIfExists('formation_sessions');
        Schema::dropIfExists('formations');
    }
}
