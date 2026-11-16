<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddModerationToProductReviews extends Migration
{
    public function up()
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('feedback'); // pending | approved | rejected
            $table->boolean('verified_purchase')->default(false)->after('status');
            $table->timestamp('moderated_at')->nullable();
            $table->unsignedBigInteger('moderated_by')->nullable();
            $table->index(['product_id', 'status']);
        });

        // Les notes aberrantes (15, 55…) viennent d'une saisie erronée : on les ramène dans l'intervalle 1 à 5.
        DB::table('product_reviews')->where('rating', '>', 5)->update(['rating' => 5]);
        DB::table('product_reviews')->where('rating', '<', 1)->update(['rating' => 1]);
        // Aucun avis existant n'a été modéré : tous repassent « en attente » et devront être validés par un administrateur.
        DB::table('product_reviews')->update(['status' => 'pending']);
    }

    public function down()
    {
        // Les anciennes valeurs de note ne sont pas restituées (donnée erronée).
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'status']);
            $table->dropColumn(['status', 'verified_purchase', 'moderated_at', 'moderated_by']);
        });
    }
}
