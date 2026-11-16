<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock et achats : articles, emplacements, niveaux, journal des mouvements (append-only), fournisseurs et prix,
 * bons de commande, inventaires, nomenclatures, ordres de fabrication, alertes.
 * Quantités DECIMAL(14,3), montants en FCFA entiers (BIGINT).
 */
class CreateStockTables extends Migration
{
    public function up()
    {
        Schema::create('stock_parametres', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120)->unique();
            $table->timestamps();
        });

        Schema::create('stock_unites', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle', 60);
            $table->string('symbole', 15);
            $table->timestamps();
        });

        Schema::create('stock_emplacements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('nom', 120);
            $table->boolean('par_defaut')->default(false);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_articles', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->string('nom', 190);
            $table->string('type', 30)->index();
            $table->foreignId('categorie_id')->nullable()->constrained('stock_categories')->nullOnDelete();
            $table->foreignId('unite_stock_id')->constrained('stock_unites');
            $table->foreignId('unite_achat_id')->nullable()->constrained('stock_unites');
            $table->decimal('coefficient_achat', 14, 3)->default(1);
            $table->decimal('seuil_minimum', 14, 3)->default(0);
            $table->decimal('point_commande', 14, 3)->default(0);
            $table->decimal('quantite_cible', 14, 3)->default(0);
            $table->unsignedBigInteger('produit_id')->nullable()->index();
            $table->boolean('suivre_ventes')->default(false);
            $table->unsignedBigInteger('cmp')->default(0);
            $table->unsignedBigInteger('dernier_prix_achat')->nullable();
            $table->boolean('actif')->default(true)->index();
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_niveaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('stock_articles')->cascadeOnDelete();
            $table->foreignId('emplacement_id')->constrained('stock_emplacements');
            $table->decimal('quantite', 14, 3)->default(0);
            $table->decimal('seuil_minimum', 14, 3)->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'emplacement_id']);
        });

        Schema::create('stock_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('stock_articles');
            $table->foreignId('emplacement_id')->constrained('stock_emplacements');
            $table->string('type', 30)->index();
            $table->decimal('quantite', 14, 3);
            $table->decimal('solde_apres', 14, 3);
            $table->unsignedBigInteger('cout_unitaire')->nullable();
            $table->string('reference_document', 80)->nullable()->index();
            $table->string('cle_idempotence', 120)->nullable()->unique();
            $table->string('groupe_transfert', 40)->nullable()->index();
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->string('motif', 255)->nullable();
            $table->dateTime('date_mouvement')->index();
            $table->timestamp('created_at')->nullable();

            $table->index(['article_id', 'date_mouvement']);
        });

        Schema::create('stock_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->string('raison_sociale', 190);
            $table->string('contact', 150)->nullable();
            $table->string('telephone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->string('ville', 120)->nullable();
            $table->string('pays', 120)->nullable();
            $table->string('ifu', 40)->nullable();
            $table->string('rccm', 60)->nullable();
            $table->string('conditions_paiement', 255)->nullable();
            $table->unsignedSmallInteger('delai_moyen_jours')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('actif')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('stock_fournisseur_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('stock_articles')->cascadeOnDelete();
            $table->foreignId('fournisseur_id')->constrained('stock_fournisseurs')->cascadeOnDelete();
            $table->string('reference_fournisseur', 80)->nullable();
            $table->unsignedBigInteger('prix_unitaire');
            $table->decimal('quantite_minimale', 14, 3)->default(0);
            $table->unsignedSmallInteger('delai_jours')->nullable();
            $table->date('valide_jusqu_au')->nullable();
            $table->boolean('prefere')->default(false);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['article_id', 'fournisseur_id']);
        });

        Schema::create('stock_prix_historique', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fournisseur_article_id')->constrained('stock_fournisseur_articles')->cascadeOnDelete();
            $table->unsignedBigInteger('prix_unitaire');
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('stock_bons_commande', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->nullable()->unique();
            $table->foreignId('fournisseur_id')->constrained('stock_fournisseurs');
            $table->foreignId('emplacement_id')->nullable()->constrained('stock_emplacements')->nullOnDelete();
            $table->string('statut', 30)->default('brouillon')->index();
            $table->date('date_emission')->nullable();
            $table->date('date_livraison_prevue')->nullable();
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_bon_commande_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_commande_id')->constrained('stock_bons_commande')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('stock_articles');
            $table->string('designation', 190);
            $table->string('unite', 30)->nullable();
            $table->decimal('coefficient', 14, 3)->default(1);
            $table->decimal('quantite_commandee', 14, 3);
            $table->decimal('quantite_recue', 14, 3)->default(0);
            $table->unsignedBigInteger('prix_unitaire');
            $table->unsignedBigInteger('total_ligne');
            $table->timestamps();
        });

        Schema::create('stock_inventaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emplacement_id')->constrained('stock_emplacements');
            $table->string('statut', 20)->default('en_cours')->index();
            $table->date('date_inventaire');
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_inventaire_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaire_id')->constrained('stock_inventaires')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('stock_articles');
            $table->decimal('quantite_theorique', 14, 3)->default(0);
            $table->decimal('quantite_comptee', 14, 3)->nullable();
            $table->decimal('ecart', 14, 3)->nullable();
            $table->string('motif', 255)->nullable();
            $table->timestamps();

            $table->unique(['inventaire_id', 'article_id']);
        });

        Schema::create('stock_nomenclatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->unique()->constrained('stock_articles')->cascadeOnDelete();
            $table->string('nom', 190);
            $table->text('notes')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_nomenclature_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nomenclature_id')->constrained('stock_nomenclatures')->cascadeOnDelete();
            $table->foreignId('composant_id')->constrained('stock_articles');
            $table->decimal('quantite', 14, 3);
            $table->decimal('perte_pct', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['nomenclature_id', 'composant_id']);
        });

        Schema::create('stock_ordres_fabrication', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->nullable()->unique();
            $table->foreignId('article_id')->constrained('stock_articles');
            $table->foreignId('emplacement_id')->constrained('stock_emplacements');
            $table->decimal('quantite', 14, 3);
            $table->string('statut', 20)->default('brouillon')->index();
            $table->unsignedBigInteger('commande_id')->nullable()->index();
            $table->unsignedBigInteger('document_id')->nullable()->index();
            $table->date('date_prevue')->nullable();
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_ordre_fabrication_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_id')->constrained('stock_ordres_fabrication')->cascadeOnDelete();
            $table->foreignId('composant_id')->constrained('stock_articles');
            $table->decimal('quantite', 14, 3);
            $table->unsignedBigInteger('cout_unitaire')->default(0);
            $table->timestamps();
        });

        Schema::create('stock_alertes', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->string('etat', 30);
            $table->date('notifie_le');
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach ([
            'stock_alertes', 'stock_ordre_fabrication_lignes', 'stock_ordres_fabrication', 'stock_nomenclature_lignes', 'stock_nomenclatures',
            'stock_inventaire_lignes', 'stock_inventaires', 'stock_bon_commande_lignes', 'stock_bons_commande', 'stock_prix_historique',
            'stock_fournisseur_articles', 'stock_fournisseurs', 'stock_mouvements', 'stock_niveaux', 'stock_articles', 'stock_emplacements',
            'stock_unites', 'stock_categories', 'stock_parametres',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
