<?php

namespace App\Http\Controllers\Admin\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ReglagesRequest;
use App\Models\Chat\ChatMessage;
use App\Services\Chat\ChatSettings;
use App\Services\Chat\ClaudeClient;
use App\Services\Chat\ConversationPurger;

/** Paramètres de l'assistant. La clé d'API n'est jamais affichée : seulement « configurée » ou « non configurée ». */
class ReglagesController extends Controller
{
    public function edit(ChatSettings $reglages)
    {
        return view('admin.pages.chat.parametres', [
            'title' => 'Paramètres de l’assistant',
            'valeurs' => $reglages->all(),
            'cleConfiguree' => $reglages->cleIaConfiguree(),
            'modeles' => array_map(fn ($m) => $m['libelle'], ClaudeClient::MODELES),
            'utilisesAujourdhui' => ChatMessage::where('mode', 'ia')->where('role', 'assistant')->where('created_at', '>=', today())->count(),
        ]);
    }

    public function update(ReglagesRequest $request, ChatSettings $reglages)
    {
        $donnees = $request->validated();
        $donnees['actif'] = $request->boolean('actif') ? '1' : '0';
        $reglages->save($donnees);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    public function purger(ConversationPurger $purger)
    {
        $r = $purger->purger();

        return back()->with('success', $r['supprimees'] . ' conversation(s) supprimée(s).');
    }
}
