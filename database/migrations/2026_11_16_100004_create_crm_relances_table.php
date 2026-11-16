<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrmRelancesTable extends Migration
{
    public function up()
    {
        Schema::create('crm_relances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
            $table->foreignId('opportunite_id')->nullable()->constrained('crm_opportunites')->nullOnDelete();
            $table->string('canal', 20)->default('whatsapp');
            $table->dateTime('echeance');
            $table->string('statut', 20)->default('a_faire');
            $table->text('message')->nullable();
            $table->dateTime('fait_le')->nullable();
            $table->timestamps();

            $table->index(['statut', 'echeance']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('crm_relances');
    }
}
