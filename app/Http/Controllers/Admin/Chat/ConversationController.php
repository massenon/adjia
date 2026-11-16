<?php

namespace App\Http\Controllers\Admin\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ConversationUpdateRequest;
use App\Models\Chat\ChatConversation;
use App\Support\Crm\PhoneNumber;
use Illuminate\Http\Request;

/** Boîte de réception des conversations : liste, transcript, statut, notes, étiquettes, suppression à la demande. */
class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate(['statut' => ['nullable', 'in:ouverte,transferee,resolue,abandonnee'], 'q' => ['nullable', 'string', 'max:100']]);

        $conversations = ChatConversation::with('client:id,nom')
            ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($filtres['q'] ?? null, fn ($q, $t) => $q->whereHas('messages', fn ($m) => $m->where('contenu', 'like', '%' . $t . '%')))
            ->withMax(['messages as derniere_question' => fn ($m) => $m->where('role', 'user')], 'id')
            ->orderByDesc('derniere_activite_at')->paginate(20)->withQueryString();

        $premieres = \App\Models\Chat\ChatMessage::whereIn('id', $conversations->pluck('derniere_question')->filter())->pluck('contenu', 'id');

        return view('admin.pages.chat.conversations', [
            'title' => 'Conversations',
            'conversations' => $conversations,
            'extraits' => $premieres,
            'filtres' => $filtres,
            'compteurs' => ChatConversation::selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut'),
        ]);
    }

    public function show(ChatConversation $conversation)
    {
        $conversation->load('client', 'messages');
        $client = $conversation->client;

        return view('admin.pages.chat.conversation', [
            'title' => 'Conversation',
            'conversation' => $conversation,
            'lienWhatsapp' => $client ? PhoneNumber::whatsappUrl($client->whatsapp ?: $client->telephone) : null,
        ]);
    }

    public function update(ConversationUpdateRequest $request, ChatConversation $conversation)
    {
        $conversation->update($request->validated());

        return back()->with('success', 'Conversation mise à jour.');
    }

    public function destroy(ChatConversation $conversation)
    {
        $conversation->delete();

        return redirect()->route('admin.chat.conversations.index')->with('success', 'Conversation supprimée.');
    }
}
