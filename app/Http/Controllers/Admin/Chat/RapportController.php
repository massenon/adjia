<?php

namespace App\Http\Controllers\Admin\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Services\Chat\ChatSettings;
use App\Services\Chat\FrenchTextNormalizer;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

/** Questions sans réponse (regroupées par similarité) et statistiques de l'assistant. Rien n'est estimé sans donnée. */
class RapportController extends Controller
{
    public function questions(FrenchTextNormalizer $normalisateur, ChatSettings $reglages)
    {
        $questions = ChatMessage::where('role', 'user')->where('sans_reponse', true)->where('created_at', '>=', now()->subDays(90))
            ->orderByDesc('id')->limit(1000)->get(['contenu', 'score', 'created_at']);

        $groupes = [];
        foreach ($questions as $q) {
            $jetons = array_values(array_unique($normalisateur->tokens($q->contenu)));
            $retenu = null;
            foreach ($groupes as $i => $g) {
                $commun = count(array_intersect($jetons, $g['jetons']));
                $union = count(array_unique(array_merge($jetons, $g['jetons'])));
                if ($union > 0 && ($commun / $union >= 0.5 || ($jetons !== [] && $jetons === $g['jetons']))) {
                    $retenu = $i;
                    break;
                }
            }
            if ($retenu === null) {
                $groupes[] = ['jetons' => $jetons, 'exemple' => $q->contenu, 'nombre' => 0, 'variantes' => [], 'derniere' => $q->created_at, 'scores' => []];
                $retenu = array_key_last($groupes);
            }
            $groupes[$retenu]['nombre']++;
            $groupes[$retenu]['scores'][] = (float) $q->score;
            if (count($groupes[$retenu]['variantes']) < 4 && ! in_array($q->contenu, $groupes[$retenu]['variantes'], true) && $q->contenu !== $groupes[$retenu]['exemple']) {
                $groupes[$retenu]['variantes'][] = $q->contenu;
            }
        }
        usort($groupes, fn ($a, $b) => $b['nombre'] <=> $a['nombre'] ?: $b['derniere'] <=> $a['derniere']);

        return view('admin.pages.chat.questions', ['title' => 'Questions sans réponse', 'groupes' => array_slice($groupes, 0, 50), 'seuil' => $reglages->seuil()]);
    }

    public function statistiques(Request $request, FrenchTextNormalizer $normalisateur, ChatSettings $reglages)
    {
        $jours = in_array((int) $request->query('jours'), [7, 30, 90], true) ? (int) $request->query('jours') : 30;
        $debut = today()->subDays($jours - 1);

        $conversations = ChatConversation::where('created_at', '>=', $debut);
        $total = (clone $conversations)->count();
        $parStatut = (clone $conversations)->selectRaw('statut, count(*) n')->groupBy('statut')->pluck('n', 'statut');

        $messages = ChatMessage::where('created_at', '>=', $debut);
        $questions = (clone $messages)->where('role', 'user')->count();
        $reponses = (clone $messages)->where('role', 'assistant');
        $repondues = (clone $reponses)->whereIn('mode', ['retrieval', 'ia'])->count();
        $sansReponse = (clone $reponses)->whereIn('mode', ['retrieval', 'ia'])->where('sans_reponse', true)->count();

        $parJour = (clone $messages)->where('role', 'user')->selectRaw('date(created_at) j, count(*) n')->groupBy('j')->pluck('n', 'j');
        $serie = collect(CarbonPeriod::create($debut, today()))->map(fn ($d) => ['jour' => $d->format('d/m'), 'n' => (int) ($parJour[$d->toDateString()] ?? 0)]);

        $frequentes = [];
        foreach ((clone $messages)->where('role', 'user')->limit(2000)->pluck('contenu') as $texte) {
            $cle = implode(' ', array_unique($normalisateur->tokens($texte)));
            if ($cle !== '') {
                $frequentes[$cle]['n'] = ($frequentes[$cle]['n'] ?? 0) + 1;
                $frequentes[$cle]['exemple'] ??= $texte;
            }
        }
        uasort($frequentes, fn ($a, $b) => $b['n'] <=> $a['n']);

        $ia = (clone $messages)->where('mode', 'ia');
        $entree = (int) (clone $ia)->sum('tokens_entree');
        $sortie = (int) (clone $ia)->sum('tokens_sortie');

        return view('admin.pages.chat.stats', [
            'title' => 'Statistiques',
            'jours' => $jours,
            'total' => $total,
            'parStatut' => $parStatut,
            'tauxResolution' => $total ? round(($parStatut['resolue'] ?? 0) / $total * 100) : null,
            'tauxTransfert' => $total ? round(($parStatut['transferee'] ?? 0) / $total * 100) : null,
            'questions' => $questions,
            'tauxReponse' => $repondues ? round(($repondues - $sansReponse) / $repondues * 100) : null,
            'serie' => $serie,
            'frequentes' => array_slice($frequentes, 0, 10),
            'votesUtiles' => (clone $messages)->where('vote', 1)->count(),
            'votesInutiles' => (clone $messages)->where('vote', -1)->count(),
            'ia' => ['appels' => (clone $ia)->count(), 'entree' => $entree, 'sortie' => $sortie,
                'cout' => ($entree * config('chat.anthropic.prix_entree') + $sortie * config('chat.anthropic.prix_sortie')) / 1_000_000],
            'iaActive' => $reglages->iaActive(),
        ]);
    }
}
