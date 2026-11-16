<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrmInteractionsTable extends Migration
{
    public function up()
    {
        Schema::create('crm_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
            $table->string('type', 20);
            $table->text('resume');
            $table->dateTime('date_interaction');
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'date_interaction']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('crm_interactions');
    }
}
