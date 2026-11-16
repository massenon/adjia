<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatConversation;
use Illuminate\Support\Str;

/**
 * Identifiant de conversation non devinable : UUID aléatoire + signature HMAC (clé de l'application). Le navigateur ne
 * peut ni fabriquer ni modifier un identifiant : une conversation d'un autre visiteur reste inaccessible.
 */
class ConversationToken
{
    public function creer(string $ipHash): ChatConversation
    {
        return ChatConversation::create(['uuid' => (string) Str::uuid(), 'ip_hash' => $ipHash, 'derniere_activite_at' => now()]);
    }

    public function jeton(ChatConversation $conversation): string
    {
        return $conversation->uuid . '.' . $this->signature($conversation->uuid);
    }

    public function retrouver(?string $jeton): ?ChatConversation
    {
        if (! is_string($jeton) || ! preg_match('/^([0-9a-f-]{36})\.([0-9a-f]{40})$/', $jeton, $m)) {
            return null;
        }
        if (! hash_equals($this->signature($m[1]), $m[2])) {
            return null;
        }

        return ChatConversation::where('uuid', $m[1])->first();
    }

    private function signature(string $uuid): string
    {
        return substr(hash_hmac('sha256', 'chat|' . $uuid, (string) config('app.key')), 0, 40);
    }
}
