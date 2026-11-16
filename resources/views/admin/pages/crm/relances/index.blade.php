@extends('admin.master', ['menu' => 'crm', 'submenu' => 'crm_relances'])
@section('title', $title)
@php
    use App\Models\Crm\Relance;
@endphp
@section('content')
    @include('admin.pages.crm._nav', ['titre' => 'Relances', 'actif' => 'relances'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="nav nav-pills gap-1" aria-label="Filtrer les relances">
                @foreach ($filtres as $cle => $libelle)
                    <li class="nav-item">
                        <a class="nav-link {{ $filtre === $cle ? 'active' : '' }}" href="{{ route('admin.crm.relances.index', ['filtre' => $cle]) }}">{{ $libelle }}@if ($cle === 'retard' && $enRetard) <span class="badge bg-danger">{{ $enRetard }}</span>@endif</a>
                    </li>
                @endforeach
            </ul>
            @can('crm-relance-create')
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#relanceModal"><i class="fas fa-plus"></i> Planifier une relance</button>
            @endcan
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Échéance</th><th>Client</th><th class="d-none d-md-table-cell">Canal</th><th class="d-none d-lg-table-cell">Message</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($relances as $r)
                        @php($enRetardLigne = $r->estEnRetard())
                        <tr>
                            <td class="{{ $enRetardLigne ? 'text-danger fw-semibold' : '' }}">{{ $r->echeance->format('d/m/Y H:i') }}@if ($enRetardLigne)<div class="small">En retard</div>@endif</td>
                            <td>
                                <div class="fw-semibold">{{ $r->client->nom }}</div>
                                @if ($r->opportunite)<div class="small text-muted">{{ $r->opportunite->titre }}</div>@endif
                            </td>
                            <td class="d-none d-md-table-cell">{{ Relance::CANAUX[$r->canal] ?? $r->canal }}</td>
                            <td class="d-none d-lg-table-cell small">{{ \Illuminate\Support\Str::limit($r->messageEffectif(), 90) }}</td>
                            <td><span class="crm-badge {{ $r->statut }}">{{ Relance::STATUTS[$r->statut] ?? $r->statut }}</span></td>
                            <td>
                                <div class="crm-actions">
                                    @if ($r->statut === 'a_faire')
                                        @if ($r->client->lienWhatsapp())
                                            <a class="btn btn-sm btn-success" title="Relancer sur WhatsApp" href="{{ $r->client->lienWhatsapp($r->messageEffectif()) }}" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp"></i> Relancer</a>
                                        @endif
                                        @if ($r->client->lienTelephone())
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ $r->client->lienTelephone() }}"><i class="fas fa-phone"></i> Appeler</a>
                                        @endif
                                        @can('crm-relance-edit')
                                            <button type="button" class="btn btn-sm btn-primary" data-crm-url="{{ route('admin.crm.relances.fait', $r) }}">Marquer fait</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-crm-url="{{ route('admin.crm.relances.annuler', $r) }}" data-confirmation="Annuler cette relance ?">Annuler</button>
                                        @endcan
                                    @endif
                                    @can('crm-relance-delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" aria-label="Supprimer la relance" data-crm-url="{{ route('admin.crm.relances.destroy', $r) }}" data-methode="DELETE" data-confirmation="Supprimer cette relance ?"><i class="fas fa-trash-alt"></i></button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucune relance dans cette vue.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $relances->links('pagination::bootstrap-4') }}
    </div>

    @can('crm-relance-create')
        <div class="modal fade" id="relanceModal" tabindex="-1" aria-labelledby="relanceModalTitre" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="relanceModalTitre">Planifier une relance</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <form id="relance-form" method="post" action="{{ route('admin.crm.relances.store') }}" data-crm-form data-apres="recharger" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="r-client">Client *</label>
                                <select class="form-select" id="r-client" name="client_id" data-url="{{ route('admin.crm.clients.recherche') }}"></select>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label" for="r-canal">Canal *</label>
                                    <select class="form-select" id="r-canal" name="canal">
                                        @foreach (Relance::CANAUX as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-7"><label class="form-label" for="r-echeance">Échéance *</label><input class="form-control" id="r-echeance" type="datetime-local" name="echeance"></div>
                                <div class="col-12"><label class="form-label" for="r-message">Message</label><textarea class="form-control" id="r-message" name="message" rows="3" maxlength="1000" placeholder="Laissez vide pour utiliser le message modèle"></textarea></div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" form="relance-form">Planifier</button>
                    </div>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/crm/crm.js') }}"></script>
    <script>
        (function () {
            var select = document.getElementById('r-client');
            if (select) { CRM.initSelectClient(select, document.getElementById('relanceModal')); }
        }());
    </script>
@endpush
