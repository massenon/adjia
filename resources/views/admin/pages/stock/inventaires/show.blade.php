@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Inventaire;
    use App\Support\Stock\Qty;
    $modifiable = $inventaire->estEnCours();
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'inventaires'])

    <div class="fact-actions mb-3">
        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.inventaires.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour aux inventaires</a>
        @can('update', $inventaire)
            <form method="post" action="{{ route('admin.stock.inventaires.valider', $inventaire) }}" data-confirmer="Valider l’inventaire ? Un mouvement d’ajustement sera enregistré pour chaque écart constaté. Enregistrez d’abord vos comptages." data-confirmer-titre="Valider l’inventaire" data-confirmer-bouton="Valider">
                @csrf<button type="submit" class="tf-btn btn-primary btn-sm"><i class="fas fa-check" aria-hidden="true"></i> Valider l’inventaire</button>
            </form>
            <form method="post" action="{{ route('admin.stock.inventaires.annuler', $inventaire) }}" data-confirmer="Annuler cet inventaire ? Aucun mouvement ne sera créé." data-confirmer-titre="Annuler l’inventaire" data-confirmer-bouton="Annuler l’inventaire" data-danger>
                @csrf<button type="submit" class="tf-btn btn-stroke btn-sm">Annuler l’inventaire</button>
            </form>
        @endcan
    </div>

    <section class="adm-card mb-30" aria-labelledby="res-titre">
        <h2 class="adm-card__title" id="res-titre">{{ $inventaire->emplacement->nom }} · {{ $inventaire->date_inventaire->format('d/m/Y') }}</h2>
        <p class="mb-0"><span class="adm-badge {{ ['en_cours' => 'adm-badge--info', 'valide' => 'adm-badge--success', 'annule' => 'adm-badge--muted'][$inventaire->statut] }}">{{ Inventaire::STATUTS[$inventaire->statut] }}</span>
            @if ($inventaire->valide_le) Validé le {{ $inventaire->valide_le->format('d/m/Y H:i') }}. @endif
            @if ($inventaire->notes) {{ $inventaire->notes }} @endif</p>
    </section>

    @error('statut')<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>{{ $message }}</span></div>@enderror

    <form method="post" action="{{ route('admin.stock.inventaires.saisir', $inventaire) }}" novalidate>
        @csrf @method('PUT')
        <section class="adm-card mb-30" aria-labelledby="lignes-titre">
            <h2 class="adm-card__title" id="lignes-titre">Comptage</h2>
            <p class="stk-sous-titre">Laissez vide un article non compté : il est ignoré à la validation.</p>
            <div class="table-responsive">
                <table class="table fact-table align-middle">
                    <caption class="adm-sr-only">Quantités théoriques et comptées</caption>
                    <thead><tr><th scope="col">Article</th><th scope="col" class="fact-num">Théorique</th><th scope="col">Compté</th><th scope="col" class="fact-num">Écart</th><th scope="col">Motif de l’écart</th></tr></thead>
                    <tbody>
                        @foreach ($inventaire->lignes as $l)
                            @php
                                $comptee = old('lignes.' . $l->id . '.comptee', $l->quantite_comptee !== null ? Qty::format($l->quantite_comptee) : '');
                                $ecart = $l->ecart ?? ($l->quantite_comptee !== null ? Qty::sub((string) $l->quantite_comptee, (string) $l->quantite_theorique) : null);
                                $u = $l->article->uniteStock->symbole;
                            @endphp
                            <tr>
                                <th scope="row"><a href="{{ route('admin.stock.articles.show', $l->article_id) }}">{{ $l->article->nom }}</a><div class="small text-muted fw-normal">{{ $l->article->reference }}</div></th>
                                <td class="fact-num">{{ Qty::format($l->quantite_theorique) }} {{ $u }}</td>
                                <td>
                                    <label class="adm-sr-only" for="c-{{ $l->id }}">Quantité comptée de {{ $l->article->nom }}</label>
                                    <input id="c-{{ $l->id }}" class="stk-compte" name="lignes[{{ $l->id }}][comptee]" inputmode="decimal" value="{{ $comptee }}" @disabled(! $modifiable) @error('lignes.' . $l->id . '.comptee') aria-invalid="true" aria-describedby="c-{{ $l->id }}-e" @enderror>
                                    @error('lignes.' . $l->id . '.comptee')<span class="tf-error" id="c-{{ $l->id }}-e">{{ $message }}</span>@enderror
                                </td>
                                <td class="fact-num stk-ecart {{ $ecart !== null && Qty::estNegatif((string) $ecart) ? 'stk-neg' : (($ecart !== null && Qty::estPositif((string) $ecart)) ? 'stk-pos' : '') }}">{{ $ecart === null ? '—' : ((Qty::estPositif((string) $ecart) ? '+' : '') . Qty::format($ecart)) }}</td>
                                <td><label class="adm-sr-only" for="m-{{ $l->id }}">Motif de l’écart pour {{ $l->article->nom }}</label><input id="m-{{ $l->id }}" name="lignes[{{ $l->id }}][motif]" value="{{ old('lignes.' . $l->id . '.motif', $l->motif) }}" maxlength="255" @disabled(! $modifiable)></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @can('update', $inventaire)<div class="fact-bar"><span class="text-muted">Enregistrez vos comptages avant de valider.</span><button type="submit" class="tf-btn btn-primary">Enregistrer les comptages</button></div>@endcan
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
