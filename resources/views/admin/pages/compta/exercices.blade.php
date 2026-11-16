@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-exercices'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $ouvrir = $errors->hasAny(['date_debut', 'date_fin', 'libelle']);
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'exercices'])

    <div class="adm-grid">
        <section class="adm-card adm-col-6" aria-labelledby="ex-titre">
            <h2 class="adm-card__title" id="ex-titre">Exercices</h2>
            @if ($exercices->isNotEmpty())
                <div class="table-responsive">
                    <table class="table align-middle cpt-table"><caption class="adm-sr-only">Exercices comptables</caption>
                        <thead><tr><th scope="col">Exercice</th><th scope="col">Du</th><th scope="col">Au</th><th scope="col">Statut</th><th scope="col" class="cpt-num">Résultat</th></tr></thead>
                        <tbody>@foreach ($exercices as $x)<tr>
                            <td><a href="{{ route('admin.compta.exercices.index', ['exercice' => $x->id]) }}" @if ($courant && $courant->id === $x->id) aria-current="true" @endif><strong>{{ $x->libelle }}</strong></a></td>
                            <td>{{ $x->date_debut->format('d/m/Y') }}</td><td>{{ $x->date_fin->format('d/m/Y') }}</td>
                            <td><span class="adm-badge {{ $x->estOuvert() ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $x->estOuvert() ? 'Ouvert' : 'Clôturé' }}</span></td>
                            <td class="cpt-num">{{ $x->resultat !== null ? Money::fcfa($x->resultat) : '—' }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            @else
                <p class="cpt-vide">Aucun exercice. Il se crée automatiquement à la première écriture, ou ouvrez-le ici.</p>
            @endif
            @can('compta-cloturer')
                @if ($ouvert === null)
                    <button type="button" class="tf-btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-exercice">Ouvrir un exercice</button>
                @else
                    <p class="tf-hint mb-0">Un seul exercice peut être ouvert à la fois. Pour ouvrir le suivant, clôturez d’abord « {{ $ouvert->libelle }} ».</p>
                @endif
            @endcan
        </section>

        <section class="adm-card adm-col-6" aria-labelledby="per-titre">
            <h2 class="adm-card__title" id="per-titre">Périodes @if ($courant)de {{ $courant->libelle }}@endif</h2>
            @if ($periodes->isNotEmpty())
                <div class="table-responsive">
                    <table class="table align-middle cpt-table"><caption class="adm-sr-only">Périodes mensuelles</caption>
                        <thead><tr><th scope="col">Période</th><th scope="col" class="cpt-num">Écritures</th><th scope="col">État</th>@can('compta-cloturer')<th scope="col"><span class="adm-sr-only">Action</span></th>@endcan</tr></thead>
                        <tbody>@foreach ($periodes as $p)<tr>
                            <td>{{ $p->libelle }}</td><td class="cpt-num">{{ $ecrituresParPeriode[$p->id] ?? 0 }}</td>
                            <td><span class="adm-badge {{ $p->verrouillee ? 'adm-badge--danger' : 'adm-badge--success' }}">{{ $p->verrouillee ? 'Verrouillée' : 'Ouverte' }}</span></td>
                            @can('compta-cloturer')
                                <td class="text-end">
                                    @if ($courant->estOuvert() || ! $p->verrouillee)
                                        <form method="post" action="{{ route('admin.compta.periodes.verrou', $p) }}" @unless ($p->verrouillee) data-confirmer="Plus aucune écriture ne sera acceptée dans {{ $p->libelle }} tant que la période est verrouillée (vous pourrez la déverrouiller)." data-confirmer-titre="Verrouiller {{ $p->libelle }} ?" data-confirmer-bouton="Verrouiller" @endunless>@csrf
                                            <button class="tf-btn btn-stroke btn-sm">{{ $p->verrouillee ? 'Déverrouiller' : 'Verrouiller' }}<span class="adm-sr-only"> {{ $p->libelle }}</span></button></form>
                                    @endif
                                </td>
                            @endcan
                        </tr>@endforeach</tbody>
                    </table>
                </div>
            @else
                <p class="cpt-vide">Aucune période.</p>
            @endif
        </section>

        @if ($courant && $courant->estOuvert())
            <section class="adm-card adm-col-12" aria-labelledby="clo-titre">
                <h2 class="adm-card__title" id="clo-titre">Clôture de {{ $courant->libelle }}</h2>
                <ul class="cpt-controles">
                    @foreach ($controles as $c)
                        <li><span class="cpt-pastille cpt-pastille--{{ $c['niveau'] }}" aria-hidden="true">{{ ['ok' => '✓', 'erreur' => '!', 'avertissement' => '!', 'info' => 'i'][$c['niveau']] }}</span><span><span class="adm-sr-only">{{ ['ok' => 'Contrôle réussi : ', 'erreur' => 'Bloquant : ', 'avertissement' => 'Avertissement : ', 'info' => 'Information : '][$c['niveau']] }}</span>{{ $c['message'] }}</span></li>
                    @endforeach
                </ul>
                <p class="tf-hint">La clôture génère l’écriture de détermination du résultat (comptes 131 ou 139), verrouille toutes les périodes et ferme l’exercice. L’exercice suivant s’ouvre ensuite avec les à-nouveaux des comptes de bilan. Aucun retour en arrière : la correction passe par des écritures dans l’exercice suivant.</p>
                @can('compta-cloturer')
                    <form method="post" action="{{ route('admin.compta.exercices.cloturer', $courant) }}" data-confirmer="L’exercice {{ $courant->libelle }} sera clôturé définitivement." data-confirmer-titre="Clôturer l’exercice ?" data-confirmer-bouton="Clôturer" data-danger>@csrf
                        <button class="tf-btn btn-danger" @disabled(! $peutCloturer)>Clôturer l’exercice</button>
                    </form>
                    @unless ($peutCloturer)<p class="tf-hint mt-2">La clôture est possible quand tous les contrôles bloquants sont réglés.</p>@endunless
                @endcan
            </section>
        @endif
    </div>

    @can('compta-cloturer')
        <div class="modal fade" id="modal-exercice" tabindex="-1" aria-labelledby="modal-exercice-titre" aria-hidden="true" @if ($ouvrir) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="modal-exercice-titre">Ouvrir un exercice</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <form method="post" action="{{ route('admin.compta.exercices.store') }}" novalidate>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="ox-aide">
                                    <h3 class="h6 mb-3" id="ox-aide">À savoir</h3>
                                    <div class="cpt-modal-resume"><ul class="mb-0"><li>Un exercice dure en principe 12 mois (24 mois au plus).</li><li>Douze périodes mensuelles sont créées ; vous pourrez les verrouiller une à une.</li><li>Si l’exercice précédent est clôturé et le précède directement, ses soldes de bilan sont reportés automatiquement (journal AN).</li></ul></div>
                                </section>
                                <section aria-labelledby="ox-form">
                                    <h3 class="h6 mb-3" id="ox-form">Dates</h3>
                                    <div class="tf-field"><label for="ox-debut">Premier jour *</label><input id="ox-debut" type="date" name="date_debut" value="{{ old('date_debut', $proposition['debut']->format('Y-m-d')) }}" required @error('date_debut') aria-invalid="true" aria-describedby="ox-debut-e" @enderror>@error('date_debut')<span class="tf-error" id="ox-debut-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="ox-fin">Dernier jour *</label><input id="ox-fin" type="date" name="date_fin" value="{{ old('date_fin', $proposition['fin']->format('Y-m-d')) }}" required @error('date_fin') aria-invalid="true" aria-describedby="ox-fin-e" @enderror>@error('date_fin')<span class="tf-error" id="ox-fin-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field mb-0"><label for="ox-libelle">Nom (facultatif)</label><input id="ox-libelle" name="libelle" value="{{ old('libelle') }}" maxlength="60" placeholder="Ex. Exercice 2027"></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button><button type="submit" class="tf-btn btn-primary">Ouvrir l’exercice</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
