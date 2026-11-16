<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDevisDemandesTable extends Migration
{
    public function up()
    {
        Schema::create('devis_demandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
            $table->foreignId('opportunite_id')->nullable()->constrained('crm_opportunites')->nullOnDelete();
            $table->unsignedBigInteger('contactus_id')->nullable();
            $table->string('service', 60);
            $table->string('produit', 190)->nullable();
            $table->string('dimensions', 190)->nullable();
            $table->text('message')->nullable();
            $table->string('fichier_chemin', 190)->nullable();
            $table->string('fichier_nom', 190)->nullable();
            $table->string('fichier_mime', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('devis_demandes');
    }
}
