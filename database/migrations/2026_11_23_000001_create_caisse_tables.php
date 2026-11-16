<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Caisse (POS) : points de vente, sessions de caisse, ventes, paiements, mouvements hors vente, retours,
 * codes PIN des caissiers, réglages et journal d'audit. Montants en entiers FCFA. Les ventes validées pointent
 * vers une facture du module Facturation (fact_documents) ; le stock sort par le module Stock.
 */
class CreateCaisseTables extends Migration
{
    public function up()
    {
        Schema::create('caisse_parametres', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        Schema::create('caisse_points_vente', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('nom', 120);
            $table->foreignId('emplacement_id')->nullable()->constrained('stock_emplacements')->nullOnDelete();
            $table->string('format_ticket', 2)->default('80'); // 80 ou 58 (mm)
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('caisse_caissiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('pin_hash', 255);
            $table->unsignedTinyInteger('essais')->default(0);
            $table->timestamp('verrouille_jusqu')->nullable();
            $table->timestamps();
        });

        Schema::create('caisse_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_vente_id')->constrained('caisse_points_vente');
            $table->foreignId('caissier_id')->constrained('users');
            $table->string('statut', 12)->default('ouverte');           // ouverte | cloturee
            // = point_vente_id tant que la session est ouverte, NULL ensuite : l'unicité garantit une seule session ouverte par point de vente.
            $table->unsignedBigInteger('cle_ouverte')->nullable()->unique();
            $table->bigInteger('fond_caisse')->default(0);
            $table->timestamp('ouverte_le')->useCurrent();
            $table->text('note_ouverture')->nullable();
            $table->timestamp('cloturee_le')->nullable();
            $table->foreignId('cloturee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->bigInteger('especes_theoriques')->nullable();
            $table->bigInteger('especes_comptees')->nullable();
            $table->bigInteger('ecart')->nullable();
            $table->text('note_cloture')->nullable();
            $table->string('numero_z', 30)->nullable()->unique();
            $table->json('rapport')->nullable();                         // rapport Z, figé à la clôture
            $table->timestamps();

            $table->index(['point_vente_id', 'ouverte_le']);
            $table->index('statut');
        });

        Schema::create('caisse_ventes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                              // clé d'idempotence générée par l'appareil
            $table->string('ticket_numero', 30)->nullable()->unique();   // TK-AAAA-NNNN, attribué à la synchronisation
            $table->unsignedSmallInteger('ticket_annee')->nullable();
            $table->unsignedInteger('ticket_sequence')->nullable();
            $table->string('numero_provisoire', 30)->nullable();         // LOC-xxxx imprimé hors ligne
            $table->foreignId('session_id')->constrained('caisse_sessions');
            $table->foreignId('point_vente_id')->constrained('caisse_points_vente');
            $table->foreignId('caissier_id')->constrained('users');
            $table->foreignId('document_id')->nullable()->constrained('fact_documents')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
            $table->string('client_nom', 150)->nullable();
            $table->string('client_telephone', 30)->nullable();
            $table->bigInteger('sous_total')->default(0);
            $table->bigInteger('remise_totale')->default(0);
            $table->bigInteger('total_ht')->default(0);
            $table->bigInteger('total_tva')->default(0);
            $table->bigInteger('total_ttc')->default(0);
            $table->bigInteger('montant_recu')->default(0);              // espèces remises par le client
            $table->bigInteger('rendu')->default(0);                     // monnaie rendue
            $table->string('remise_globale_type', 8)->nullable();        // pct | montant
            $table->string('remise_globale_valeur', 20)->nullable();
            $table->text('note')->nullable();
            $table->boolean('hors_ligne')->default(false);
            $table->json('avertissements')->nullable();                  // stock insuffisant, prix modifié, rattachement…
            $table->timestamp('vendu_le');                               // heure de la vente sur l'appareil
            $table->timestamp('synchronise_le')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'vendu_le']);
            $table->index('vendu_le');
            $table->index('client_id');
        });

        Schema::create('caisse_vente_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vente_id')->constrained('caisse_ventes')->cascadeOnDelete();
            $table->foreignId('produit_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('stock_articles')->nullOnDelete();
            $table->string('type', 10)->default('article');              // article | remise (remise globale, ligne négative)
            $table->string('designation', 190);
            $table->decimal('quantite', 12, 3);
            $table->bigInteger('prix_unitaire');
            $table->decimal('remise', 5, 2)->default(0);
            $table->bigInteger('total_ht')->default(0);
            $table->boolean('libre')->default(false);
            $table->boolean('suivi')->default(false);                    // sortie de stock effectuée
            $table->unsignedBigInteger('ligne_document_id')->nullable(); // ligne de facture correspondante
            $table->timestamps();
        });

        Schema::create('caisse_paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vente_id')->constrained('caisse_ventes')->cascadeOnDelete();
            $table->string('mode', 20);                                  // especes | mobile_money | carte | virement | cheque
            $table->bigInteger('montant');                               // part imputée à la facture
            $table->bigInteger('recu')->nullable();                      // espèces : somme remise par le client
            $table->bigInteger('rendu')->default(0);
            $table->string('operateur', 20)->nullable();                 // mtn | moov (Mobile Money)
            $table->string('reference', 120)->nullable();
            $table->unsignedBigInteger('paiement_document_id')->nullable(); // fact_paiements.id
            $table->timestamps();

            $table->index(['vente_id', 'mode']);
        });

        Schema::create('caisse_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('caisse_sessions');
            $table->string('type', 12);                                  // depot | retrait | depense | retour
            $table->string('mode', 20)->default('especes');
            $table->bigInteger('montant');                               // toujours positif ; le sens vient du type
            $table->string('motif', 255);
            $table->string('justificatif', 190)->nullable();             // n° de pièce, facture fournisseur…
            $table->string('fichier', 255)->nullable();                  // justificatif scanné (stockage privé)
            $table->foreignId('retour_id')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['session_id', 'type']);
        });

        Schema::create('caisse_retours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vente_id')->constrained('caisse_ventes');
            $table->foreignId('avoir_id')->constrained('fact_documents');
            $table->foreignId('session_id')->constrained('caisse_sessions');  // session ouverte au moment du retour
            $table->string('motif', 255);
            $table->bigInteger('montant');
            $table->string('mode', 20)->default('especes');
            $table->boolean('remis_en_stock')->default(false);
            $table->json('avertissements')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('caisse_journal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('cible_type', 30)->nullable();
            $table->unsignedBigInteger('cible_id')->nullable();
            $table->string('details', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['cible_type', 'cible_id']);
            $table->index('action');
        });
    }

    public function down()
    {
        foreach (['caisse_journal', 'caisse_retours', 'caisse_mouvements', 'caisse_paiements', 'caisse_vente_lignes', 'caisse_ventes', 'caisse_sessions', 'caisse_caissiers', 'caisse_points_vente', 'caisse_parametres'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
