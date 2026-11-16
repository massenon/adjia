<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatMessageRequest;
use App\Http\Requests\Chat\ChatRappelRequest;
use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatMessage;
use App\Services\Chat\ChatEngine;
use App\Services\Chat\ChatSettings;
use App\Services\Chat\ConversationToken;
use App\Services\Chat\HandoffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** API JSON de l'assistant : aucune réponse ne contient de HTML, seulement du texte et des données de boutons/cartes. */
class ChatController extends Controller
{
    public function __construct(private ConversationToken $jetons, private ChatSettings $reglages)
    {
        $this->middleware(function (Request $request, $next) {
            return $this->reglages->actif() ? $next($request) : response()->json(['message' => 'L’assistant est momentanément indisponible.'], 503);
        });
    }

    /** Conversation vide, utilisée avant un formulaire (suivi, rappel) lorsque le visiteur n'a encore rien écrit. */
    public function ouvrir(Request $request): JsonResponse
    {
        $conversation = $this->jetons->retrouver($request->input('cid')) ?? $this->jetons->creer($this->empreinte($request));

        return response()->json(['cid' => $this->jetons->jeton($conversation)]);
    }

    public function message(ChatMessageRequest $request, ChatEngine $moteur): JsonResponse
    {
        $conversation = $this->jetons->retrouver($request->input('cid')) ?? $this->jetons->creer($this->empreinte($request));
        if (RateLimiter::tooManyAttempts('chat-message:' . $conversation->id, 12)) {
            return response()->json(['message' => 'Vous écrivez très vite. Patientez quelques secondes puis réessayez.'], 429);
        }
        RateLimiter::hit('chat-message:' . $conversation->id, 60);

        $reponse = $moteur->repondre($conversation, (string) $request->input('message'));
        Log::info('chat.message', ['conversation' => $conversation->uuid, 'mode' => $reponse->mode, 'sans_reponse' => $reponse->sans_reponse]);

        return response()->json(['cid' => $this->jetons->jeton($conversation), 'message' => $this->vue($reponse)]);
    }

    public function historique(Request $request): JsonResponse
    {
        $conversation = $this->conversation($request);

        return response()->json(['messages' => $conversation->messages()->get()->map(fn ($m) => $this->vue($m))->values()]);
    }

    public function vote(Request $request): JsonResponse
    {
        $conversation = $this->conversation($request);
        $donnees = $request->validate(['message' => ['required', 'integer'], 'vote' => ['required', 'in:1,-1']]);
        $message = ChatMessage::where('conversation_id', $conversation->id)->where('role', 'assistant')->findOrFail($donnees['message']);

        DB::transaction(function () use ($message, $donnees) {
            $ancien = (int) $message->vote;
            $nouveau = (int) $donnees['vote'];
            if ($message->article_id && $ancien !== $nouveau) {
                $colonne = fn (int $v) => $v === 1 ? 'votes_utiles' : 'votes_inutiles';
                if ($ancien !== 0) {
                    ChatKbArticle::whereKey($message->article_id)->where($colonne($ancien), '>', 0)->decrement($colonne($ancien));
                }
                ChatKbArticle::whereKey($message->article_id)->increment($colonne($nouveau));
            }
            $message->update(['vote' => $nouveau]);
        });

        return response()->json(['ok' => true]);
    }

    /** Réponse identique (et limitation stricte) que le numéro existe ou non : aucune énumération possible. */
    public function suivi(Request $request, ChatEngine $moteur): JsonResponse
    {
        $conversation = $this->conversation($request);
        $donnees = $request->validate(['numero' => ['required', 'string', 'max:40'], 'contact' => ['required', 'string', 'max:120']]);
        $cles = ['chat-suivi-ip:' . $request->ip(), 'chat-suivi-conv:' . $conversation->id];
        foreach ($cles as $cle) {
            if (RateLimiter::tooManyAttempts($cle, 5)) {
                return response()->json(['message' => 'Trop de tentatives. Réessayez dans quelques minutes ou contactez-nous.'], 429);
            }
        }
        foreach ($cles as $cle) {
            RateLimiter::hit($cle, 600);
        }

        return response()->json(['message' => $this->vue($moteur->suivreCommande($conversation, $donnees['numero'], $donnees['contact']))]);
    }

    public function rappel(ChatRappelRequest $request, HandoffService $transfert): JsonResponse
    {
        $ok = ['message' => 'Merci ! Votre demande est enregistrée : l’équipe vous recontacte dès que possible.'];
        if ($request->filled('website')) {
            return response()->json($ok);
        }
        $conversation = $this->conversation($request);
        $transfert->rappel($conversation, $request->safe()->only(['nom', 'telephone', 'email']));
        Log::info('chat.rappel', ['conversation' => $conversation->uuid]);

        return response()->json($ok);
    }

    public function whatsapp(Request $request, HandoffService $transfert): JsonResponse
    {
        $lien = $transfert->lienWhatsapp($this->conversation($request));

        return $lien ? response()->json(['url' => $lien]) : response()->json(['message' => 'Le contact WhatsApp n’est pas disponible pour le moment.'], 422);
    }

    public function effacer(Request $request): JsonResponse
    {
        $this->conversation($request)->delete();

        return response()->json(['ok' => true]);
    }

    private function conversation(Request $request): ChatConversation
    {
        return $this->jetons->retrouver($request->input('cid')) ?? abort(404);
    }

    private function empreinte(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }

    /** @return array<string, mixed> */
    private function vue(ChatMessage $m): array
    {
        return [
            'id' => $m->id,
            'role' => $m->role,
            'texte' => $m->contenu,
            'boutons' => $m->meta['boutons'] ?? [],
            'cartes' => $m->meta['cartes'] ?? [],
            'vote' => $m->vote,
        ];
    }
}
