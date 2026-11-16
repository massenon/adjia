<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Assistant de chat : base de connaissances, conversations, messages et paramètres (voir docs/CHAT.md). */
class CreateChatTables extends Migration
{
    public function up()
    {
        Schema::create('chat_kb_categories', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 120);
            $t->string('slug', 120)->unique();
            $t->unsignedInteger('ordre')->default(0);
            $t->timestamps();
        });

        Schema::create('chat_kb_articles', function (Blueprint $t) {
            $t->id();
            $t->string('cle', 80)->nullable()->unique();
            $t->foreignId('categorie_id')->nullable()->constrained('chat_kb_categories')->nullOnDelete();
            $t->string('titre', 190);
            $t->string('question', 255);
            $t->json('variantes')->nullable();
            $t->text('reponse');
            $t->text('details')->nullable();
            $t->json('mots_cles')->nullable();
            $t->json('actions')->nullable();
            $t->string('langue', 5)->default('fr');
            $t->string('statut', 12)->default('brouillon')->index();
            $t->unsignedSmallInteger('priorite')->default(5);
            $t->unsignedInteger('ordre')->default(0);
            $t->boolean('a_valider')->default(false)->index();
            $t->date('relu_le')->nullable();
            $t->unsignedInteger('utilisations')->default(0);
            $t->unsignedInteger('votes_utiles')->default(0);
            $t->unsignedInteger('votes_inutiles')->default(0);
            $t->timestamps();
        });

        Schema::create('chat_conversations', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('statut', 12)->default('ouverte')->index();
            $t->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
            $t->string('ip_hash', 64)->nullable();
            $t->unsignedInteger('nb_messages')->default(0);
            $t->string('mode', 12)->default('retrieval');
            $t->text('notes')->nullable();
            $t->json('etiquettes')->nullable();
            $t->timestamp('derniere_activite_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $t->string('role', 10);
            $t->text('contenu');
            $t->string('mode', 12)->nullable();
            $t->float('score')->nullable();
            $t->boolean('sans_reponse')->default(false)->index();
            $t->unsignedBigInteger('article_id')->nullable();
            $t->json('meta')->nullable();
            $t->tinyInteger('vote')->nullable();
            $t->unsignedInteger('tokens_entree')->default(0);
            $t->unsignedInteger('tokens_sortie')->default(0);
            $t->timestamp('created_at')->nullable()->index();
        });

        Schema::create('chat_parametres', function (Blueprint $t) {
            $t->string('cle', 60)->primary();
            $t->text('valeur')->nullable();
            $t->timestamps();
        });
    }

    public function down()
    {
        foreach (['chat_parametres', 'chat_messages', 'chat_conversations', 'chat_kb_articles', 'chat_kb_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
