<?php

namespace App\Services\Chat;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Paramètres de l'assistant (table chat_parametres) avec défauts dans config/chat.php. */
class ChatSettings
{
    public const CLES = ['actif', 'mode', 'modele', 'quota_ia_quotidien', 'seuil_confiance', 'accueil', 'retention_jours'];

    /** @return array<string, string> */
    public function all(): array
    {
        $stockes = Cache::remember('chat.parametres', 300, fn () => DB::table('chat_parametres')->pluck('valeur', 'cle')->all());

        return array_merge(config('chat.defaults'), array_intersect_key($stockes, array_flip(self::CLES)));
    }

    public function get(string $cle): string
    {
        return (string) ($this->all()[$cle] ?? '');
    }

    public function actif(): bool
    {
        return $this->get('actif') === '1';
    }

    public function seuil(): float
    {
        return min(1.0, max(0.1, (float) $this->get('seuil_confiance')));
    }

    public function save(array $valeurs): void
    {
        foreach (array_intersect_key($valeurs, array_flip(self::CLES)) as $cle => $valeur) {
            DB::table('chat_parametres')->updateOrInsert(['cle' => $cle], ['valeur' => (string) $valeur, 'updated_at' => now(), 'created_at' => now()]);
        }
        Cache::forget('chat.parametres');
    }

    /** Clé présente dans l'environnement ? (jamais affichée) */
    public function cleIaConfiguree(): bool
    {
        return trim((string) config('chat.anthropic.key')) !== '';
    }

    /** Mode IA réellement actif : demandé dans les paramètres ET clé configurée. */
    public function iaActive(): bool
    {
        return $this->get('mode') === 'ia' && $this->cleIaConfiguree();
    }
}
