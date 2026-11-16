<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateClickEventsTable extends Migration
{
    public function up()
    {
        Schema::create('click_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();            // whatsapp, call, email, cta, product, other
            $table->string('label', 150)->nullable()->index();
            $table->string('target', 500)->nullable();       // tel:, wa.me, URL cible
            $table->string('page', 255)->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('visitor', 64)->nullable()->index(); // empreinte anonyme (hash), jamais l'IP brute
            $table->string('device', 10)->nullable();        // mobile, tablet, desktop
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down()
    {
        Schema::dropIfExists('click_events');
    }
}
