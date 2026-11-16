<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrmClientsTable extends Migration
{
    public function up()
    {
        Schema::create('crm_clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->string('entreprise', 150)->nullable();
            $table->string('telephone', 30)->nullable()->index();
            $table->string('whatsapp', 30)->nullable();
            $table->string('email', 191)->nullable()->index();
            $table->string('adresse', 255)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('source', 20)->default('autre')->index();
            $table->string('statut', 20)->default('prospect')->index();
            $table->json('etiquettes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('consentement_newsletter')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('derniere_interaction_at')->nullable()->index();
            $table->decimal('valeur_totale', 14, 0)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['statut', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('crm_clients');
    }
}
