<?php

namespace App\Http\Requests\Chat;

use App\Models\Chat\ChatKbArticle;
use App\Support\Quote\QuoteServices;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création / modification d'un article : les listes saisies une par ligne ou séparées par des virgules sont normalisées. */
class KbArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->route('article') ? 'chat-kb-edit' : 'chat-kb-create');
    }

    protected function prepareForValidation(): void
    {
        $actions = collect((array) $this->input('actions'))
            ->filter(fn ($a) => is_array($a) && ! empty($a['type']))
            ->map(fn ($a) => array_filter(
                ['type' => $a['type'], 'label' => trim((string) ($a['label'] ?? '')), 'url' => trim((string) ($a['url'] ?? '')), 'service' => $a['service'] ?? null],
                fn ($v) => $v !== '' && $v !== null
            ))
            ->values()->all();

        $this->merge([
            'variantes' => $this->liste((string) $this->input('variantes'), "/\r\n|\n/"),
            'mots_cles' => $this->liste((string) $this->input('mots_cles'), '/[,\n]+/'),
            'actions' => $actions,
            'a_valider' => $this->boolean('a_valider'),
        ]);
    }

    public function rules(): array
    {
        return [
            'categorie_id' => ['nullable', 'integer', 'exists:chat_kb_categories,id'],
            'titre' => ['required', 'string', 'max:190'],
            'question' => ['required', 'string', 'max:255'],
            'variantes' => ['array', 'max:20'],
            'variantes.*' => ['string', 'max:160'],
            'reponse' => ['required', 'string', 'max:2000'],
            'details' => ['nullable', 'string', 'max:5000'],
            'mots_cles' => ['array', 'max:30'],
            'mots_cles.*' => ['string', 'max:60'],
            'actions' => ['array', 'max:4'],
            'actions.*.type' => ['required', Rule::in(array_keys(ChatKbArticle::ACTIONS))],
            'actions.*.label' => ['nullable', 'string', 'max:40'],
            'actions.*.url' => ['nullable', 'required_if:actions.*.type,lien', 'string', 'max:190', 'regex:~^/(?!/)[^\s<>"\']*$~'],
            'actions.*.service' => ['nullable', Rule::in(array_keys(QuoteServices::options()))],
            'statut' => ['required', Rule::in(array_keys(ChatKbArticle::STATUTS))],
            'priorite' => ['required', 'integer', 'between:1,10'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'a_valider' => ['boolean'],
            'relu_le' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'actions.*.url.regex' => 'Le lien doit être un chemin du site, par exemple /boutique.',
            'actions.*.url.required_if' => 'Indiquez le chemin du lien (par exemple /boutique).',
        ];
    }

    /** @return list<string> */
    private function liste(string $texte, string $separateur): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split($separateur, $texte) ?: []), fn ($v) => $v !== '')));
    }
}
