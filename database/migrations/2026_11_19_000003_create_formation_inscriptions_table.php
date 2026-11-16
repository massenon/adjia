<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormationInscriptionsTable extends Migration
{
    public function up()
    {
        Schema::create('formation_inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained('formations')->cascadeOnDelete();
            $table->foreignId('formation_session_id')->nullable()->constrained('formation_sessions')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
            $table->foreignId('opportunite_id')->nullable()->constrained('crm_opportunites')->nullOnDelete();
            $table->string('nom', 120);
            $table->string('telephone', 40);
            $table->string('email', 190);
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['formation_id', 'client_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('formation_inscriptions');
    }
}
