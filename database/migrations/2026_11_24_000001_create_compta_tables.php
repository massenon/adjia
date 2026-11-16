<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module Comptabilité (plan SYSCOHADA révisé) : plan de comptes, exercices et périodes, journaux, écritures et lignes,
 * lettrage, correspondance des comptes, dépenses, rapprochement bancaire et journal d'audit.
 * Tous les montants sont des entiers FCFA (BIGINT, aucune décimale).
 */
class CreateComptaTables extends Migration
{
    public function up()
    {
        Schema::create('compta_comptes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->text('libelle');                                   // libellé officiel complet (jamais tronqué)
            $table->unsignedTinyInteger('classe');                     // 1er chiffre du code
            $table->unsignedTinyInteger('niveau')->default(1);         // profondeur dans l'arbre des préfixes existants
            $table->foreignId('parent_id')->nullable()->constrained('compta_comptes')->nullOnDelete();
            $table->string('type', 12)->default('general');            // general | client | fournisseur (auxiliaires)
            $table->boolean('lettrable')->default(false);
            $table->boolean('imputable')->default(true);               // faux pour les classes et comptes à 1-2 chiffres (regroupements)
            $table->boolean('actif')->default(true);
            $table->string('source', 12)->default('syscohada');        // syscohada | utilisateur
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['classe', 'code']);
            $table->index('type');
        });

        Schema::create('compta_exercices', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 60);
            $table->date('date_debut')->unique();
            $table->date('date_fin');
            $table->string('statut', 10)->default('ouvert');           // ouvert | cloture
            // = 1 tant que l'exercice est ouvert, NULL ensuite : l'unicité garantit un seul exercice ouvert à la fois.
            $table->unsignedTinyInteger('cle_ouvert')->nullable()->unique();
            $table->boolean('a_nouveaux_generes')->default(false);
            $table->bigInteger('resultat')->nullable();                // résultat net figé à la clôture (bénéfice > 0, perte < 0)
            $table->timestamp('cloture_le')->nullable();
            $table->unsignedBigInteger('cloture_par')->nullable();
            $table->timestamps();
        });

        Schema::create('compta_periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercice_id')->constrained('compta_exercices')->cascadeOnDelete();
            $table->string('libelle', 40);
            $table->date('date_debut');
            $table->date('date_fin');
            $table->boolean('verrouillee')->default(false);
            $table->timestamp('verrouillee_le')->nullable();
            $table->unsignedBigInteger('verrouillee_par')->nullable();
            $table->timestamps();

            $table->unique(['exercice_id', 'date_debut']);
            $table->index(['date_debut', 'date_fin']);
        });

        Schema::create('compta_journaux', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('libelle', 80);
            $table->string('type', 14);                                // vente | achat | banque | caisse | mobile_money | od | a_nouveau
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('compta_ecritures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('compta_journaux');
            $table->foreignId('exercice_id')->nullable()->constrained('compta_exercices');
            $table->foreignId('periode_id')->nullable()->constrained('compta_periodes');
            $table->date('date_ecriture');
            $table->string('numero', 30)->nullable()->unique();       // attribué à la validation seulement (séquence sans trou)
            $table->unsignedInteger('sequence')->nullable();
            $table->string('nature', 12)->default('normale');          // normale | cloture | a_nouveau
            $table->string('piece', 80)->nullable();
            $table->string('libelle', 255);
            $table->string('source_type', 60)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_event', 40)->nullable();
            $table->string('statut', 10)->default('brouillon');        // brouillon | validee
            $table->text('message')->nullable();                       // pourquoi l'écriture reste en brouillon
            $table->bigInteger('total_debit')->default(0);
            $table->bigInteger('total_credit')->default(0);
            $table->foreignId('extourne_de_id')->nullable()->unique()->constrained('compta_ecritures')->restrictOnDelete();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('validee_par')->nullable();
            $table->timestamp('validee_le')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id', 'source_event'], 'compta_ecritures_source_unique'); // idempotence de la comptabilisation automatique
            $table->unique(['journal_id', 'exercice_id', 'sequence']);
            $table->index(['statut', 'date_ecriture']);
            $table->index(['exercice_id', 'date_ecriture']);
        });

        Schema::create('compta_lettrages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compte_id')->constrained('compta_comptes');
            $table->string('tiers_cle', 40);
            $table->string('lettre', 8);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['compte_id', 'tiers_cle', 'lettre']);
        });

        Schema::create('compta_rapprochements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compte_id')->constrained('compta_comptes');
            $table->date('date_releve');
            $table->bigInteger('solde_releve');                        // solde final du relevé (positif = en notre faveur)
            $table->string('statut', 10)->default('en_cours');         // en_cours | valide
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('valide_le')->nullable();
            $table->timestamps();

            $table->index(['compte_id', 'date_releve']);
        });

        Schema::create('compta_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecriture_id')->constrained('compta_ecritures')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('compte_id')->nullable()->constrained('compta_comptes'); // vide seulement dans un brouillon dont le compte manque
            $table->string('compte_code_attendu', 12)->nullable();
            $table->string('tiers_type', 12)->nullable();              // client | fournisseur
            $table->unsignedBigInteger('tiers_id')->nullable();
            $table->string('tiers_cle', 40)->nullable();               // « client:12 », « client:0 » (client de passage), « fournisseur:3 »
            $table->string('tiers_nom', 190)->nullable();
            $table->string('libelle', 255)->nullable();
            $table->bigInteger('debit')->default(0);
            $table->bigInteger('credit')->default(0);
            $table->foreignId('lettrage_id')->nullable()->constrained('compta_lettrages')->nullOnDelete();
            $table->foreignId('rapprochement_id')->nullable()->constrained('compta_rapprochements')->nullOnDelete();
            $table->timestamps();

            $table->index(['compte_id', 'tiers_cle']);
            $table->index(['compte_id', 'lettrage_id']);
        });
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE compta_lignes ADD CONSTRAINT compta_lignes_montants_ck CHECK (debit >= 0 AND credit >= 0 AND (debit = 0 OR credit = 0))');
        }

        Schema::create('compta_releve_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapprochement_id')->constrained('compta_rapprochements')->cascadeOnDelete();
            $table->date('date_operation');
            $table->string('libelle', 255);
            $table->bigInteger('montant');                             // signé : positif = entrée d'argent
            $table->string('reference', 120)->nullable();
            $table->foreignId('ligne_id')->nullable()->constrained('compta_lignes')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('compta_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->string('compte_code', 12)->nullable();
            $table->timestamps();
        });

        Schema::create('compta_parametres', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 60)->unique();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });

        Schema::create('compta_depenses', function (Blueprint $table) {
            $table->id();
            $table->date('date_depense');
            $table->string('libelle', 190);
            $table->foreignId('compte_id')->constrained('compta_comptes');       // compte de charge (classe 6)
            $table->foreignId('fournisseur_id')->nullable()->constrained('stock_fournisseurs')->nullOnDelete();
            $table->bigInteger('montant_ht');
            $table->decimal('tva_taux', 5, 2)->default(0);
            $table->bigInteger('montant_tva')->default(0);
            $table->bigInteger('montant_ttc');
            $table->string('mode', 20);                                // especes | mobile_money | virement | carte | cheque | credit
            $table->string('reference', 120)->nullable();
            $table->string('justificatif', 255)->nullable();           // stockage privé (storage/app), jamais public
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('date_depense');
        });

        Schema::create('compta_audit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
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
        foreach (['compta_audit', 'compta_depenses', 'compta_parametres', 'compta_mappings', 'compta_releve_lignes', 'compta_lignes', 'compta_rapprochements', 'compta_lettrages', 'compta_ecritures', 'compta_journaux', 'compta_periodes', 'compta_exercices', 'compta_comptes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
