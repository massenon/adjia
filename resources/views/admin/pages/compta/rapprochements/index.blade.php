@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-rapprochement'])
@section('title', $title)
@php use App\Support\Facturation\Money; @endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'rapprochements'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <p class="mb-0 text-muted">Comparez un relevé de banque ou de Mobile Money à votre comptabilité : pointez chaque ligne jusqu’à obtenir un écart nul.</p>
            <div class="cpt-actions">
                <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.compta.rapprochements.modele') }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Modèle de relevé (CSV)</a>
                @can('compta-saisir')<button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-rapprochement">Nouveau rapprochement</button>@endcan
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle cpt-table">
                <caption class="adm-sr-only">Rapprochements bancaires</caption>
                <thead><tr><th scope="col">Compte</th><th scope="col">Date du relevé</th><th scope="col" class="cpt-num">Solde du relevé</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($rapprochements as $r)
                        <tr>
                            <td><span class="cpt-code">{{ $r->compte->code }}</span> {{ $r->compte->libelle }}</td>
                            <td>{{ $r->date_releve->format('d/m/Y') }}</td>
                            <td class="cpt-num">{{ Money::fcfa($r->solde_releve) }}</td>
                            <td><span class="adm-badge {{ $r->estValide() ? 'adm-badge--success' : 'adm-badge--warning' }}">{{ $r->estValide() ? 'Validé' : 'En cours' }}</span></td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.compta.rapprochements.show', $r) }}">Ouvrir<span class="adm-sr-only"> le rapprochement du {{ $r->date_releve->format('d/m/Y') }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="cpt-vide">Aucun rapprochement pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rapprochements->links('pagination::bootstrap-4') }}
    </div>

    @can('compta-saisir')
        <div class="modal fade" id="modal-rapprochement" tabindex="-1" aria-labelledby="modal-rapprochement-titre" aria-hidden="true" @if ($errors->any()) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="modal-rapprochement-titre">Nouveau rapprochement bancaire</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                    <form method="post" action="{{ route('admin.compta.rapprochements.store') }}" novalidate>
                        @csrf
                        <div class="modal-body">
                            <div class="cpt-modal-cols">
                                <section aria-labelledby="rp-aide">
                                    <h3 class="h6 mb-3" id="rp-aide">Comment faire</h3>
                                    <div class="cpt-modal-resume"><ol class="mb-0"><li>Choisissez le compte et la date de votre relevé, avec son solde final.</li><li>Importez le relevé au format CSV (modèle téléchargeable), ou pointez directement les écritures.</li><li>Quand l’écart est nul, validez le rapprochement.</li></ol></div>
                                </section>
                                <section aria-labelledby="rp-form">
                                    <h3 class="h6 mb-3" id="rp-form">Relevé à rapprocher</h3>
                                    <div class="tf-field"><label for="rp-compte">Compte *</label>
                                        <select id="rp-compte" name="compte_id" required @error('compte_id') aria-invalid="true" aria-describedby="rp-compte-e" @enderror><option value="">Choisir</option>@foreach ($comptes as $c)<option value="{{ $c->id }}" {{ (string) old('compte_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->code }} - {{ $c->libelle }}</option>@endforeach</select>
                                        @error('compte_id')<span class="tf-error" id="rp-compte-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="rp-date">Date du relevé *</label>
                                        <input id="rp-date" type="date" name="date_releve" value="{{ old('date_releve', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required @error('date_releve') aria-invalid="true" aria-describedby="rp-date-e" @enderror>
                                        @error('date_releve')<span class="tf-error" id="rp-date-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field"><label for="rp-solde">Solde final du relevé (FCFA) *</label>
                                        <input id="rp-solde" name="solde_releve" inputmode="numeric" value="{{ old('solde_releve') }}" required @error('solde_releve') aria-invalid="true" aria-describedby="rp-solde-e" @enderror>
                                        @error('solde_releve')<span class="tf-error" id="rp-solde-e">{{ $message }}</span>@enderror</div>
                                    <div class="tf-field mb-0"><label for="rp-notes">Note</label><input id="rp-notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
                                </section>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button><button type="submit" class="tf-btn btn-primary">Créer</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
