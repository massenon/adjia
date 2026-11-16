<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Facturation : documents (devis, factures, avoirs), lignes, paiements, journal d'audit,
 * compteurs de numérotation et paramètres société. Tous les montants sont des entiers FCFA (XOF n'a pas de décimales).
 */
class CreateFacturationTables extends Migration
{
    public function up()
    {
        Schema::create('fact_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                       // devis | facture | avoir
            $table->string('numero', 40)->nullable()->unique(); // attribué à l'émission seulement (jamais de trou)
            $table->unsignedSmallInteger('annee')->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->string('statut', 30)->default('brouillon');
            $table->string('jeton', 40)->unique();             // identifiant opaque du lien client signé

            $table->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('fact_documents')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('opportunite_id')->nullable()->constrained('crm_opportunites')->nullOnDelete();
            $table->foreignId('devis_demande_id')->nullable()->constrained('devis_demandes')->nullOnDelete();

            // Copie des coordonnées du client (figée à l'émission).
            $table->string('client_nom', 150);
            $table->string('client_entreprise', 150)->nullable();
            $table->string('client_adresse', 255)->nullable();
            $table->string('client_email', 191)->nullable();
            $table->string('client_telephone', 30)->nullable();
            $table->string('client_ifu', 40)->nullable();

            $table->json('societe')->nullable();               // copie des paramètres société à l'émission
            $table->string('objet', 190)->nullable();
            $table->date('date_emission')->nullable();
            $table->date('date_echeance')->nullable();
            $table->date('validite_jusqu_au')->nullable();     // devis
            $table->boolean('tva_active')->default(true);

            $table->bigInteger('sous_total_brut')->default(0); // avant remises de lignes
            $table->bigInteger('remise_total')->default(0);
            $table->bigInteger('total_ht')->default(0);
            $table->bigInteger('total_tva')->default(0);
            $table->bigInteger('total_ttc')->default(0);
            $table->bigInteger('montant_paye')->default(0);    // factures : somme des paiements
            $table->bigInteger('montant_avoirs')->default(0);  // factures : somme des avoirs émis

            $table->text('conditions')->nullable();
            $table->text('mentions')->nullable();
            $table->text('notes')->nullable();
            $table->string('motif', 255)->nullable();          // avoir : motif

            $table->timestamp('envoye_le')->nullable();
            $table->timestamp('consulte_le')->nullable();
            $table->timestamp('accepte_le')->nullable();
            $table->string('accepte_nom', 150)->nullable();
            $table->timestamp('refuse_le')->nullable();

            // Facturation électronique normalisée (e-MECeF / DGI) : champs facultatifs, jamais renseignés par ce module.
            $table->string('mecef_numero', 80)->nullable();
            $table->string('mecef_code', 120)->nullable();
            $table->string('mecef_nim', 40)->nullable();
            $table->text('mecef_qr')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'annee', 'sequence']);
            $table->index(['type', 'statut']);
            $table->index(['type', 'date_emission']);
            $table->index('date_echeance');
            $table->index('client_nom');
        });

        Schema::create('fact_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('fact_documents')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('produit_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('ligne_source_id')->nullable()->constrained('fact_lignes')->nullOnDelete(); // avoir : ligne de facture créditée
            $table->string('designation', 190);
            $table->text('description')->nullable();
            $table->decimal('quantite', 12, 3)->default(1);
            $table->string('unite', 20)->default('unité');
            $table->bigInteger('prix_unitaire');                // HT, FCFA
            $table->decimal('remise', 5, 2)->default(0);        // pourcentage
            $table->decimal('tva_taux', 5, 2)->default(0);      // pourcentage
            $table->bigInteger('total_ht')->default(0);         // net de remise, arrondi au franc
            $table->timestamps();

            $table->index(['document_id', 'position']);
        });

        Schema::create('fact_paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('fact_documents')->restrictOnDelete();
            $table->bigInteger('montant');
            $table->date('date_paiement');
            $table->string('mode', 20);
            $table->string('reference', 120)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_id', 'date_paiement']);
            $table->index('date_paiement');
        });

        Schema::create('fact_journal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('fact_documents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acteur', 150)->nullable();          // « Client » pour les actions du lien public
            $table->string('action', 40);
            $table->string('details', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_id', 'created_at']);
        });

        Schema::create('fact_compteurs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('derniere_valeur')->default(0);
            $table->timestamps();

            $table->unique(['type', 'annee']);
        });

        Schema::create('fact_parametres', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach (['fact_parametres', 'fact_compteurs', 'fact_journal', 'fact_paiements', 'fact_lignes', 'fact_documents'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
