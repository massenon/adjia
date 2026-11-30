@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-lettrage'])
@section('title', $title)
@php use App\Support\Facturation\Money; @endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'lettrage'])

    <div class="bg-style p-3 mb-30">
        <form method="get" class="cpt-filtres" aria-label="Choisir le compte à lettrer">
            <div class="tf-field"><label for="l-compte">Compte de tiers</label>
                <select id="l-compte" name="compte_id" data-auto-submit>@foreach ($comptes as $c)<option value="{{ $c->id }}" @selected($compte && $compte->id === $c->id)>{{ $c->code }} - {{ $c->libelle }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="l-tiers">Tiers (clé)</label><input id="l-tiers" name="tiers" value="{{ $tiers }}" placeholder="Tous (ex. client:12)"></div>
            <button type="submit" class="tf-btn btn-primary">Afficher</button>
            <button type="submit" name="proposer" value="1" class="tf-btn btn-stroke">Proposer des lettrages</button>
        </form>
        <p class="tf-hint">Lettrer, c’est rapprocher une facture pro forma et ses règlements dont les montants s’annulent. Seules les lignes d’écritures validées sont proposées.</p>

        @if ($propositions !== null)
            <section class="adm-card mb-3" aria-labelledby="prop-titre">
                <h2 class="adm-card__title" id="prop-titre">Propositions automatiques ({{ count($propositions) }})</h2>
                @forelse ($propositions as $p)
                    <form method="post" action="{{ route('admin.compta.lettrage.store') }}" class="d-flex flex-wrap gap-2 align-items-center py-2 border-bottom">
                        @csrf
                        @foreach ($p['lignes'] as $id)<input type="hidden" name="lignes[]" value="{{ $id }}">@endforeach
                        <span class="flex-grow-1"><strong>{{ $p['tiers_nom'] ?? $p['tiers_cle'] }}</strong> · {{ Money::fcfa($p['montant']) }} · {{ count($p['lignes']) }} lignes · {{ $p['raison'] }}</span>
                        @can('compta-saisir')<button class="tf-btn btn-primary btn-sm">Lettrer</button>@endcan
                    </form>
                @empty
                    <p class="cpt-vide">Aucune combinaison évidente à proposer.</p>
                @endforelse
            </section>
        @endif

        @can('compta-saisir')
            <form method="post" action="{{ route('admin.compta.lettrage.store') }}" id="form-lettrage">@csrf</form>
        @endcan

        @forelse ($groupes as $cle => $lignes)
            <div class="table-responsive mb-3">
                <table class="table align-middle cpt-table">
                    <caption><strong>{{ $lignes->first()->tiers_nom ?? $cle }}</strong> <span class="text-muted">({{ $cle }}) · solde non lettré : {{ Money::fcfa($lignes->sum('debit') - $lignes->sum('credit')) }}</span></caption>
                    <thead><tr><th scope="col"><span class="adm-sr-only">Sélection</span></th><th scope="col">Date</th><th scope="col">N°</th><th scope="col">Pièce / libellé</th><th scope="col" class="cpt-num">Débit</th><th scope="col" class="cpt-num">Crédit</th></tr></thead>
                    <tbody>
                        @foreach ($lignes as $l)
                            <tr>
                                <td><input type="checkbox" class="case-lettrage" name="lignes[]" value="{{ $l->id }}" form="form-lettrage" data-debit="{{ $l->debit }}" data-credit="{{ $l->credit }}" aria-label="Sélectionner {{ $l->ecriture_libelle }}"></td>
                                <td>{{ \Carbon\Carbon::parse($l->date_ecriture)->format('d/m/Y') }}</td><td>{{ $l->numero }}</td><td>{{ $l->piece }} {{ $l->ecriture_libelle }}</td>
                                <td class="cpt-num">{{ $l->debit ? Money::nombre($l->debit) : '' }}</td><td class="cpt-num">{{ $l->credit ? Money::nombre($l->credit) : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p class="cpt-vide">Aucune ligne à lettrer sur ce compte : tout est lettré ou rien n’est encore comptabilisé.</p>
        @endforelse

        @can('compta-saisir')
            @if ($groupes->isNotEmpty())
                <div class="cpt-selection" data-selection=".case-lettrage" data-mode="equilibre" data-etat="ko" role="status" aria-live="polite">
                    <span>Sélection : <strong data-somme-nombre>0</strong> ligne(s)</span>
                    <span>Débit : <strong data-somme-debit>0</strong> FCFA</span>
                    <span>Crédit : <strong data-somme-credit>0</strong> FCFA</span>
                    <span>Écart : <strong data-somme-ecart>0</strong> FCFA</span>
                    <button type="submit" form="form-lettrage" class="tf-btn btn-primary btn-sm" data-bouton-equilibre disabled>Lettrer la sélection</button>
                </div>
            @endif
        @endcan
    </div>

    <section class="adm-card" aria-labelledby="rec-titre">
        <h2 class="adm-card__title" id="rec-titre">Derniers lettrages</h2>
        @if ($recents->isNotEmpty())
            <ul class="adm-list">
                @foreach ($recents as $r)
                    <li>
                        <span><strong>{{ $r->lettre }}</strong> · {{ $r->tiers_cle }} · {{ $r->lignes_count }} lignes</span>
                        @can('compta-saisir')
                            <form method="post" action="{{ route('admin.compta.lettrage.destroy', $r) }}" data-confirmer="Les lignes redeviendront non lettrées." data-confirmer-titre="Annuler ce lettrage ?" data-confirmer-bouton="Délettrer" data-danger>@csrf @method('DELETE')<button class="tf-btn btn-stroke btn-sm">Délettrer<span class="adm-sr-only"> {{ $r->lettre }}</span></button></form>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @else
            <p class="cpt-vide">Aucun lettrage sur ce compte.</p>
        @endif
    </section>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
@endpush
