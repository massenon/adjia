<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRealisationsTable extends Migration
{
    public function up()
    {
        Schema::create('realisations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->default('photo');
            $table->string('titre', 190);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            // Chemin relatif au dossier public (ex. uploaded_files/realisations/x.jpg) ou URL https:// d'un fichier vidéo hébergé ailleurs.
            $table->string('fichier', 500);
            $table->string('affiche', 500)->nullable();
            $table->unsignedSmallInteger('largeur')->nullable();
            $table->unsignedSmallInteger('hauteur')->nullable();
            $table->string('categorie', 20)->default('autres');
            $table->string('client_nom', 150)->nullable();
            $table->string('client_fonction', 150)->nullable();
            $table->text('citation')->nullable();
            $table->boolean('publie')->default(true);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();

            $table->index(['publie', 'ordre']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('realisations');
    }
}
