{{-- Onglets de la fiche client (interactions, opportunités, relances). Rendu côté serveur : tout est échappé par Blade. --}}
@php
    use App\Models\Crm\Interaction;
    use App\Models\Crm\Opportunite;
    use App\Models\Crm\Relance;
    use App\Support\Crm\Format;
@endphp
<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#h-interactions" type="button" role="tab">Interactions <span class="badge bg-secondary">{{ $client->interactions->count() }}</span></button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#h-opportunites" type="button" role="tab">Opportunités <span class="badge bg-secondary">{{ $client->opportunites->count() }}</span></button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#h-relances" type="button" role="tab">Relances <span class="badge bg-secondary">{{ $client->relances->count() }}</span></button></li>
</ul>
<div class="tab-content pt-3">
    <div class="tab-pane fade show active" id="h-interactions" role="tabpanel">
        @can('crm-client-edit')
            <form id="form-interaction" class="row g-2 mb-3" method="post" action="{{ route('admin.crm.clients.interactions.store', $client) }}" data-crm-form novalidate>
                @csrf
                <div class="col-sm-4">
                    <select class="form-select" name="type" aria-label="Type d’interaction">
                        @foreach (Interaction::TYPES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-8"><input class="form-control" type="datetime-local" name="date_interaction" aria-label="Date de l’interaction"></div>
                <div class="col-12"><textarea class="form-control" name="resume" rows="2" maxlength="2000" placeholder="Résumé de l’échange" aria-label="Résumé"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Ajouter l’interaction</button></div>
            </form>
        @endcan
        @forelse ($client->interactions as $i)
            <div class="crm-historique-item">
                <div class="small text-muted">{{ $i->date_interaction->format('d/m/Y H:i') }} · {{ Interaction::TYPES[$i->type] ?? $i->type }}@if ($i->auteur) · {{ $i->auteur->name }}@endif</div>
                <div>{{ $i->resume }}</div>
            </div>
        @empty
            <p class="text-muted small">Aucune interaction enregistrée.</p>
        @endforelse
    </div>

    <div class="tab-pane fade" id="h-opportunites" role="tabpanel">
        @can('crm-opportunite-create')
            <form id="form-opportunite" class="row g-2 mb-3" method="post" action="{{ route('admin.crm.opportunites.store') }}" data-crm-form novalidate>
                @csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <div class="col-12"><input class="form-control" name="titre" maxlength="190" placeholder="Titre (ex. Devis climatisation)" aria-label="Titre"></div>
                <div class="col-sm-6"><input class="form-control" type="number" name="montant" min="0" step="1" placeholder="Montant (FCFA)" aria-label="Montant en FCFA"></div>
                <div class="col-sm-6">
                    <select class="form-select" name="etape" aria-label="Étape">
                        @foreach (Opportunite::ETAPES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Ajouter l’opportunité</button></div>
            </form>
        @endcan
        @forelse ($client->opportunites as $o)
            <div class="crm-historique-item">
                <div><strong>{{ $o->titre }}</strong> <span class="crm-badge {{ $o->etape }}">{{ Opportunite::ETAPES[$o->etape] ?? $o->etape }}</span></div>
                <div class="small text-muted">{{ Format::fcfa($o->montant) }} · {{ $o->probabilite }} %@if ($o->date_cloture_prevue) · clôture prévue le {{ $o->date_cloture_prevue->format('d/m/Y') }}@endif</div>
            </div>
        @empty
            <p class="text-muted small">Aucune opportunité.</p>
        @endforelse
    </div>

    <div class="tab-pane fade" id="h-relances" role="tabpanel">
        @can('crm-relance-create')
            <form id="form-relance" class="row g-2 mb-3" method="post" action="{{ route('admin.crm.relances.store') }}" data-crm-form novalidate>
                @csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <div class="col-sm-5">
                    <select class="form-select" name="canal" aria-label="Canal">
                        @foreach (Relance::CANAUX as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-7"><input class="form-control" type="datetime-local" name="echeance" aria-label="Échéance"></div>
                <div class="col-12"><textarea class="form-control" name="message" rows="2" maxlength="1000" placeholder="Message (vide = message modèle)" aria-label="Message"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Planifier la relance</button></div>
            </form>
        @endcan
        @forelse ($client->relances as $r)
            <div class="crm-historique-item">
                <div><span class="crm-badge {{ $r->statut }}">{{ Relance::STATUTS[$r->statut] ?? $r->statut }}</span> {{ Relance::CANAUX[$r->canal] ?? $r->canal }} · {{ $r->echeance->format('d/m/Y H:i') }}</div>
                @if ($r->message)<div class="small text-muted">{{ $r->message }}</div>@endif
            </div>
        @empty
            <p class="text-muted small">Aucune relance.</p>
        @endforelse
    </div>
</div>
