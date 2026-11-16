<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAbandonedCartsTable extends Migration
{
    public function up()
    {
        // Paniers dont le client a consenti à être relancé (e-mail / WhatsApp) : instantané du panier + suivi de la séquence.
        Schema::create('abandoned_carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->json('items');
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status', 20)->default('active'); // active | recovered | unsubscribed | expired
            $table->timestamp('consent_at')->nullable();
            $table->unsignedTinyInteger('emails_sent')->default(0);
            $table->timestamp('last_email_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->unsignedBigInteger('crm_relance_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_activity_at']);
        });

        // Adresses ayant demandé à ne plus recevoir de messages commerciaux (relances, avis, newsletter).
        Schema::create('email_optouts', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('review_requested_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('review_requested_at');
        });
        Schema::dropIfExists('email_optouts');
        Schema::dropIfExists('abandoned_carts');
    }
}
