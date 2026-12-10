<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Réalisations (vidéos) présentées sur la fiche d'un produit : un produit peut en avoir plusieurs, une réalisation
        // peut illustrer plusieurs produits d'une même famille.
        Schema::create('product_realisation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('realisation_id');
            $table->smallInteger('ordre')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'realisation_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('realisation_id')->references('id')->on('realisations')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_realisation');
    }
};
