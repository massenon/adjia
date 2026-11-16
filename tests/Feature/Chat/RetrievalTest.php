<?php

namespace Tests\Feature\Chat;

use App\Models\Chat\ChatKbArticle;
use App\Services\Chat\AnswerComposer;
use App\Services\Chat\Retriever;
use Database\Seeders\ChatKbSeeder;

class RetrievalTest extends ChatTestCase
{
    private function premier(string $requete): array
    {
        return app(Retriever::class)->search($requete, 3)[0] ?? [];
    }

    public function test_requetes_courantes_avec_fautes_et_accents_trouvent_le_bon_article()
    {
        $attendus = [
            'combien pour une enseigne' => 'prix-indication',
            'comment payer par whatsapp' => 'paiement-whatsapp',
            'suivre commande' => 'suivi-commande',
            'je veux commander par watsapp' => 'commande-whatsapp',
            'Quels FORMATS de fichier pour mon logo ?' => 'devis-fichiers',
            'délai de livraison' => 'livraison-zones-delais',
            'trophée personalisé' => 'trophees',
        ];
        foreach ($attendus as $requete => $cle) {
            $hit = $this->premier($requete);
            $this->assertSame('kb', $hit['type'] ?? null, $requete);
            $this->assertSame($cle, ChatKbArticle::find($hit['id'])->cle, $requete);
            $this->assertGreaterThanOrEqual(0.5, $hit['score'], $requete);
        }
    }

    public function test_question_hors_sujet_reste_sous_le_seuil_et_declenche_le_repli()
    {
        foreach (['quelle est la capitale de la France', 'qui a gagné le match hier', 'xqzvbn'] as $requete) {
            $hits = app(Retriever::class)->search($requete, 3);
            $this->assertLessThan(0.5, $hits[0]['score'] ?? 0, $requete);
            $reponse = app(AnswerComposer::class)->composer($hits, 0.5);
            $this->assertTrue($reponse['sans_reponse'], $requete);
            $this->assertStringContainsString('mettre en relation', $reponse['texte']);
            $this->assertNotEmpty($reponse['boutons']);
        }
    }

    public function test_placeholders_resolus_a_l_affichage_et_jamais_ecrits_en_dur()
    {
        $this->assertSame(0, ChatKbArticle::where('reponse', 'like', '%229%')->count());
        $this->assertSame(0, ChatKbArticle::where('reponse', 'like', '%@%')->count());

        $hits = app(Retriever::class)->search('comment commander par whatsapp', 3);
        $reponse = app(AnswerComposer::class)->composer($hits, 0.5);
        $this->assertStringContainsString('+229 63 77 87 79', $reponse['texte']);
        $this->assertStringNotContainsString('{{', $reponse['texte']);

        // Un changement de réglage se voit immédiatement, sans modifier l'article.
        \App\Models\Setting::where('slug', 'whatsapp')->update(['value' => '+229 11 22 33 44']);
        $reponse = app(AnswerComposer::class)->composer(app(Retriever::class)->search('comment commander par whatsapp', 3), 0.5);
        $this->assertStringContainsString('+229 11 22 33 44', $reponse['texte']);
    }

    public function test_delai_de_livraison_vient_du_reglage()
    {
        $reponse = app(AnswerComposer::class)->composer(app(Retriever::class)->search('délai de livraison', 3), 0.5);

        $this->assertStringContainsString('2 à 7 jours ouvrés', $reponse['texte']);
    }

    public function test_les_balises_de_la_base_sont_neutralisees_et_les_liens_hors_site_refuses()
    {
        ChatKbArticle::create([
            'titre' => 'Piège', 'question' => 'Comment voir la zone piégée ?', 'reponse' => 'Texte <script>alert(1)</script><b>gras</b> normal',
            'statut' => 'publie', 'priorite' => 10,
            'actions' => [['type' => 'lien', 'url' => '//evil.example/x', 'label' => '<i>Mauvais</i>'], ['type' => 'lien', 'url' => 'https://evil.example', 'label' => 'Externe'], ['type' => 'lien', 'url' => '/boutique', 'label' => 'Boutique'], ['type' => 'inconnu']],
        ]);

        $reponse = app(AnswerComposer::class)->composer(app(Retriever::class)->search('Comment voir la zone piégée ?', 3), 0.5);

        $this->assertStringNotContainsString('<script', $reponse['texte']);
        $this->assertStringNotContainsString('<b>', $reponse['texte']);
        $this->assertCount(1, $reponse['boutons']);
        $this->assertSame('/boutique', $reponse['boutons'][0]['url']);
    }

    public function test_un_article_brouillon_n_est_jamais_propose()
    {
        $id = ChatKbArticle::where('cle', 'trophees')->value('id');
        ChatKbArticle::whereKey($id)->update(['statut' => 'brouillon']);
        \Illuminate\Support\Facades\Cache::forget('chat.corpus');

        $ids = array_column(array_filter(app(Retriever::class)->search('trophées personnalisés', 10), fn ($h) => $h['type'] === 'kb'), 'id');

        $this->assertNotContains($id, $ids);
    }

    public function test_le_seeder_est_idempotent_marque_a_valider_et_ne_remplace_pas_une_modification()
    {
        $avant = ChatKbArticle::count();
        $this->assertGreaterThan(20, $avant);
        $this->assertSame($avant, ChatKbArticle::where('a_valider', true)->count());

        ChatKbArticle::where('cle', 'trophees')->update(['reponse' => 'Texte relu par le gérant.']);
        $this->seed(ChatKbSeeder::class);

        $this->assertSame($avant, ChatKbArticle::count());
        $this->assertSame('Texte relu par le gérant.', ChatKbArticle::where('cle', 'trophees')->value('reponse'));
    }
}
