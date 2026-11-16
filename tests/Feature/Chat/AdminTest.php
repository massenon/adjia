<?php

namespace Tests\Feature\Chat;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatKbCategory;
use App\Models\Chat\ChatMessage;
use App\Services\Chat\ConversationPurger;
use Illuminate\Http\UploadedFile;

class AdminTest extends ChatTestCase
{
    private function article(array $s = []): array
    {
        return $s + [
            'titre' => 'Test article', 'question' => 'Comment tester ?', 'variantes' => "essai\nvérification", 'reponse' => 'Réponse de test.',
            'mots_cles' => 'test, essai', 'statut' => 'publie', 'priorite' => 5, 'ordre' => 1,
            'actions' => [['type' => 'devis', 'label' => 'Devis'], ['type' => 'lien', 'url' => '/boutique', 'label' => 'Boutique'], ['type' => '']],
        ];
    }

    public function test_les_ecrans_repondent_200_pour_un_super_admin()
    {
        $admin = $this->superAdmin();
        $conversation = $this->conversation();
        ChatMessage::create(['conversation_id' => $conversation->id, 'role' => 'user', 'contenu' => 'question <b>x</b>', 'sans_reponse' => true, 'score' => 0.1, 'created_at' => now()]);

        foreach ([route('admin.chat.conversations.index'), route('admin.chat.conversations.show', $conversation), route('admin.chat.kb.index'),
            route('admin.chat.kb.index', ['nouvelle' => 'Garantie ?']), route('admin.chat.questions'), route('admin.chat.stats'), route('admin.chat.stats', ['jours' => 7]), route('admin.chat.settings.edit')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        // Le texte d'un visiteur est échappé.
        $this->actingAs($admin)->get(route('admin.chat.conversations.show', $conversation))->assertDontSee('<b>x</b>', false)->assertSee('&lt;b&gt;x&lt;/b&gt;', false);
    }

    public function test_anonymes_non_admins_et_admins_sans_permission_sont_refuses()
    {
        $this->get(route('admin.chat.kb.index'))->assertRedirect();

        $client = $this->creerUtilisateur(0);
        $this->actingAs($client)->get(route('admin.chat.kb.index'))->assertRedirect();

        $limite = $this->adminAvec(['chat-list']);
        $this->actingAs($limite)->get(route('admin.chat.kb.index'))->assertOk();
        $this->actingAs($limite)->get(route('admin.chat.settings.edit'))->assertForbidden();
        $this->actingAs($limite)->post(route('admin.chat.kb.store'), $this->article())->assertForbidden();
        $this->actingAs($limite)->put(route('admin.chat.kb.update', ChatKbArticle::first()), $this->article())->assertForbidden();
        $this->actingAs($limite)->delete(route('admin.chat.kb.destroy', ChatKbArticle::first()))->assertForbidden();
        $this->actingAs($limite)->get(route('admin.chat.kb.export'))->assertForbidden();
        $this->actingAs($limite)->post(route('admin.chat.kb.import'))->assertForbidden();
        $this->actingAs($limite)->delete(route('admin.chat.conversations.destroy', $this->conversation()))->assertForbidden();
        $this->actingAs($limite)->post(route('admin.chat.settings.purge'))->assertForbidden();
    }

    public function test_les_routes_d_ecriture_sont_dans_le_groupe_web_donc_protegees_par_csrf()
    {
        foreach (['admin.chat.kb.store', 'admin.chat.kb.update', 'admin.chat.kb.destroy', 'admin.chat.kb.import', 'admin.chat.settings.update', 'admin.chat.conversations.update', 'chat.message', 'chat.rappel', 'chat.suivi'] as $nom) {
            $this->assertContains('web', \Illuminate\Support\Facades\Route::getRoutes()->getByName($nom)->gatherMiddleware(), $nom);
        }
    }

    public function test_crud_dupliquer_publier_relire()
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article())->assertRedirect()->assertSessionHasNoErrors();
        $a = ChatKbArticle::where('titre', 'Test article')->firstOrFail();
        $this->assertSame(['essai', 'vérification'], $a->variantes);
        $this->assertSame(['test', 'essai'], $a->mots_cles);
        $this->assertCount(2, $a->actions);
        $this->assertSame('fr', $a->langue);

        $this->actingAs($admin)->put(route('admin.chat.kb.update', $a), $this->article(['titre' => 'Titre modifié', 'a_valider' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('Titre modifié', $a->fresh()->titre);
        $this->assertTrue($a->fresh()->a_valider);

        $this->actingAs($admin)->post(route('admin.chat.kb.relu', $a))->assertRedirect();
        $this->assertFalse($a->fresh()->a_valider);
        $this->assertNotNull($a->fresh()->relu_le);

        $this->actingAs($admin)->post(route('admin.chat.kb.publication', $a));
        $this->assertSame('brouillon', $a->fresh()->statut);

        $this->actingAs($admin)->post(route('admin.chat.kb.dupliquer', $a));
        $copie = ChatKbArticle::where('titre', 'like', 'Titre modifié (copie)')->firstOrFail();
        $this->assertSame('brouillon', $copie->statut);
        $this->assertNull($copie->cle);
        $this->assertTrue($copie->a_valider);

        $this->actingAs($admin)->delete(route('admin.chat.kb.destroy', $a))->assertRedirect();
        $this->assertNull(ChatKbArticle::find($a->id));
    }

    public function test_validation_des_articles_liens_externes_et_types_refuses()
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article(['actions' => [['type' => 'lien', 'url' => 'https://evil.example', 'label' => 'x']]]))->assertSessionHasErrors('actions.0.url');
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article(['actions' => [['type' => 'lien', 'url' => '//evil.example']]]))->assertSessionHasErrors('actions.0.url');
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article(['actions' => [['type' => 'script']]]))->assertSessionHasErrors('actions.0.type');
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article(['titre' => '', 'reponse' => '']))->assertSessionHasErrors(['titre', 'reponse']);
        $this->actingAs($admin)->post(route('admin.chat.kb.store'), $this->article(['priorite' => 99]))->assertSessionHasErrors('priorite');
    }

    public function test_apercu_ce_que_repondrait_l_assistant()
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->postJson(route('admin.chat.kb.tester'), ['q' => 'combien pour une enseigne'])->assertOk()
            ->assertJsonPath('reponse.sans_reponse', false)
            ->assertJsonStructure(['seuil', 'resultats' => [['type', 'titre', 'score']], 'reponse' => ['texte', 'boutons', 'cartes']]);
        $this->actingAs($admin)->postJson(route('admin.chat.kb.tester'), ['q' => 'xqzvbn'])->assertOk()->assertJsonPath('reponse.sans_reponse', true);
    }

    public function test_export_csv_neutralise_les_formules_et_l_import_aussi()
    {
        $admin = $this->superAdmin();
        ChatKbArticle::create(['titre' => '=HYPERLINK("http://x")', 'question' => '+cmd|calc', 'reponse' => '@SUM(A1)', 'variantes' => ['-1+1'], 'statut' => 'publie']);

        $csv = $this->actingAs($admin)->get(route('admin.chat.kb.export'))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd|calc", $csv);
        $this->assertStringContainsString("'@SUM(A1)", $csv);
        $flux = fopen('php://memory', 'r+');
        fwrite($flux, substr($csv, 3));
        rewind($flux);
        while (($ligne = fgetcsv($flux, 0, ';')) !== false) {
            foreach ($ligne as $cellule) {
                $this->assertDoesNotMatchRegularExpression('/^[=+\-@]/', (string) $cellule);
            }
        }

        $fichier = $this->csv([
            ['', 'Piège', '=1+1', 'Question piège ?', '', '=cmd|x', '', '', '', 'publie', '5'],
            ['import-ok', 'Import', 'Titre importé', 'Question importée ?', 'variante un | variante deux', 'Réponse importée.', '', 'mot | clé', 'devis | lien:/boutique:Voir', 'publie', '7'],
        ]);
        $this->actingAs($admin)->post(route('admin.chat.kb.import'), ['fichier' => $fichier])->assertSessionHas('success');

        $piege = ChatKbArticle::where('question', 'Question piège ?')->firstOrFail();
        $this->assertSame("'=1+1", $piege->titre);
        $this->assertSame("'=cmd|x", $piege->reponse);
        $this->assertTrue($piege->a_valider);
        $ok = ChatKbArticle::where('cle', 'import-ok')->firstOrFail();
        $this->assertSame(['variante un', 'variante deux'], $ok->variantes);
        $this->assertEquals([['type' => 'devis'], ['type' => 'lien', 'url' => '/boutique', 'label' => 'Voir']], $ok->actions);
        $this->assertSame(7, $ok->priorite);
        $this->assertSame('Import', ChatKbCategory::find($ok->categorie_id)->nom);
    }

    public function test_import_invalide_n_ecrit_rien_et_signale_la_ligne()
    {
        $admin = $this->superAdmin();
        $avant = ChatKbArticle::count();
        $fichier = $this->csv([
            ['', '', 'Bon', 'Q ?', '', 'R', '', '', '', 'publie', '5'],
            ['', '', 'Mauvais statut', 'Q ?', '', 'R', '', '', 'bouton-inconnu', 'publie', '5'],
            ['', '', '', '', '', '', '', '', '', '', ''],
            ['', '', 'Sans réponse', 'Q ?', '', '', '', '', '', 'publie', '5'],
        ]);

        $r = $this->actingAs($admin)->post(route('admin.chat.kb.import'), ['fichier' => $fichier]);

        $r->assertSessionHas('error');
        $this->assertStringContainsString('Ligne 3', session('error'));
        $this->assertStringContainsString('Ligne 5', session('error'));
        $this->assertSame($avant, ChatKbArticle::count());

        $this->actingAs($admin)->post(route('admin.chat.kb.import'), ['fichier' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('fichier');
        $this->actingAs($admin)->get(route('admin.chat.kb.modele'))->assertOk();
    }

    public function test_conversations_statut_notes_etiquettes_et_suppression()
    {
        $admin = $this->superAdmin();
        $c = $this->conversation();

        $this->actingAs($admin)->put(route('admin.chat.conversations.update', $c), ['statut' => 'resolue', 'notes' => 'Client rappelé.', 'etiquettes' => 'devis, vip'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('resolue', $c->statut);
        $this->assertSame(['devis', 'vip'], $c->etiquettes);
        $this->actingAs($admin)->put(route('admin.chat.conversations.update', $c), ['statut' => 'inconnu'])->assertSessionHasErrors('statut');

        $this->actingAs($admin)->delete(route('admin.chat.conversations.destroy', $c))->assertRedirect(route('admin.chat.conversations.index'));
        $this->assertNull(ChatConversation::find($c->id));
    }

    public function test_questions_sans_reponse_regroupees_par_similarite()
    {
        $admin = $this->superAdmin();
        $c = $this->conversation();
        foreach (['Quelle est la garantie des enseignes ?', 'garantie enseignes ?', 'Quelle garantie pour une enseigne', 'Avez-vous des cartes de visite ?'] as $q) {
            ChatMessage::create(['conversation_id' => $c->id, 'role' => 'user', 'contenu' => $q, 'sans_reponse' => true, 'score' => 0.1, 'created_at' => now()]);
        }

        $r = $this->actingAs($admin)->get(route('admin.chat.questions'))->assertOk();
        $r->assertSee('Créer un article', false)->assertSee('cartes de visite');
        $this->assertSame(2, substr_count($r->getContent(), 'Créer un article<span'));
    }

    public function test_statistiques_sans_donnee_inventee_et_cout_ia_seulement_si_appels()
    {
        $admin = $this->superAdmin();
        $r = $this->actingAs($admin)->get(route('admin.chat.stats'))->assertOk();
        $r->assertSee('Le mode IA n’est pas actif', false)->assertSee('Aucune question sur la période', false);

        $c = $this->conversation();
        ChatMessage::create(['conversation_id' => $c->id, 'role' => 'assistant', 'contenu' => 'x', 'mode' => 'ia', 'tokens_entree' => 1000000, 'tokens_sortie' => 0, 'created_at' => now()]);
        $this->actingAs($admin)->get(route('admin.chat.stats'))->assertSee('Coût estimé : 0,1000 $', false);
        // La période choisie est présélectionnée (30 jours par défaut).
        $this->actingAs($admin)->get(route('admin.chat.stats'))->assertSee('<option value="30" selected>', false);
        $this->actingAs($admin)->get(route('admin.chat.stats', ['jours' => 90]))->assertSee('<option value="90" selected>', false);
    }

    public function test_parametres_la_cle_n_est_jamais_affichee_et_les_valeurs_sont_enregistrees()
    {
        $admin = $this->superAdmin();
        config(['chat.anthropic.key' => 'sk-ant-secret-valeur-de-test']);

        $this->actingAs($admin)->get(route('admin.chat.settings.edit'))->assertOk()->assertSee('Configurée')->assertDontSee('sk-ant-secret-valeur-de-test');
        config(['chat.anthropic.key' => null]);
        $this->actingAs($admin)->get(route('admin.chat.settings.edit'))->assertSee('Non configurée');

        $this->actingAs($admin)->put(route('admin.chat.settings.update'), [
            'mode' => 'retrieval', 'modele' => 'claude-haiku-5-5', 'quota_ia_quotidien' => 10, 'seuil_confiance' => '0.6', 'accueil' => 'Salut {{whatsapp}}', 'retention_jours' => 30,
        ])->assertSessionHasNoErrors();
        $this->assertSame('0', \Illuminate\Support\Facades\DB::table('chat_parametres')->where('cle', 'actif')->value('valeur'));
        $this->assertSame('30', \Illuminate\Support\Facades\DB::table('chat_parametres')->where('cle', 'retention_jours')->value('valeur'));
        $this->actingAs($admin)->put(route('admin.chat.settings.update'), ['mode' => 'retrieval', 'modele' => 'claude-haiku-5-5', 'quota_ia_quotidien' => 10, 'seuil_confiance' => '5', 'accueil' => 'x', 'retention_jours' => 0])
            ->assertSessionHasErrors(['seuil_confiance', 'retention_jours']);
    }

    public function test_purge_supprime_les_anciennes_conversations_et_marque_les_abandonnees()
    {
        $vieille = $this->conversation();
        $vieille->forceFill(['derniere_activite_at' => now()->subDays(120)])->save();
        ChatMessage::create(['conversation_id' => $vieille->id, 'role' => 'user', 'contenu' => 'ancien', 'created_at' => now()->subDays(120)]);
        $recente = $this->conversation();
        $inactive = $this->conversation();
        $inactive->forceFill(['derniere_activite_at' => now()->subDays(3)])->save();

        $this->artisan('chat:purger')->assertExitCode(0);

        $this->assertNull(ChatConversation::find($vieille->id));
        $this->assertSame(0, ChatMessage::where('contenu', 'ancien')->count());
        $this->assertSame('ouverte', $recente->fresh()->statut);
        $this->assertSame('abandonnee', $inactive->fresh()->statut);

        $this->artisan('chat:purger', ['--jours' => 1])->assertExitCode(0);
        $this->assertNull(ChatConversation::find($inactive->id));
        $this->assertNotNull(ChatConversation::find($recente->id));
        $this->assertSame(0, app(ConversationPurger::class)->purger(365)['supprimees']);
    }

    public function test_la_purge_est_planifiee_quotidiennement()
    {
        $evenements = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'chat:purger'));

        $this->assertCount(1, $evenements);
        $this->assertSame('15 3 * * *', $evenements->first()->expression);
    }

    public function test_le_menu_contient_l_assistant_pour_un_admin_autorise()
    {
        $items = collect(\App\Support\Admin\Menu::definition())->firstWhere('id', 'marketing')['items'];

        $this->assertTrue(collect($items)->contains(fn ($i) => $i['label'] === 'Assistant de chat' && $i['route'] === 'admin.chat.conversations.index'));
    }

    private function csv(array $lignes): UploadedFile
    {
        $entete = ['Clé', 'Catégorie', 'Titre', 'Question', 'Variantes', 'Réponse', 'Détails', 'Mots-clés', 'Boutons', 'Statut', 'Priorité'];
        $contenu = "\xEF\xBB\xBF" . implode(';', $entete) . "\n";
        foreach ($lignes as $l) {
            $contenu .= implode(';', array_map(fn ($v) => '"' . str_replace('"', '""', $v) . '"', $l)) . "\n";
        }

        return UploadedFile::fake()->createWithContent('kb.csv', $contenu);
    }
}
