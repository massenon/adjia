<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCrmOpportunitesTable extends Migration
{
    public function up()
    {
        Schema::create('crm_opportunites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
            $table->string('titre', 190);
            $table->decimal('montant', 14, 0)->default(0);
            $table->string('etape', 20)->default('nouveau');
            $table->unsignedTinyInteger('probabilite')->default(20);
            $table->date('date_cloture_prevue')->nullable()->index();
            $table->dateTime('cloture_le')->nullable()->index();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etape', 'montant']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('crm_opportunites');
    }
}
