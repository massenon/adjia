{{-- Carte Kanban d'une opportunité. $o = Opportunite (client chargé), $donnees = données du formulaire d'édition. --}}
<article class="crm-carte" data-id="{{ $o->id }}" @can('crm-opportunite-edit') draggable="true" @endcan>
    <div class="titre">{{ $o->titre }}</div>
    <div class="small text-muted">{{ $o->client->nom }}@if ($o->client->entreprise) · {{ $o->client->entreprise }}@endif</div>
    <div class="d-flex justify-content-between align-items-center mt-1">
        <strong>{{ \App\Support\Crm\Format::fcfa($o->montant) }}</strong>
        <span class="small"><span data-proba>{{ $o->probabilite }}</span> %</span>
    </div>
    @if ($o->date_cloture_prevue)<div class="small text-muted">Clôture : {{ $o->date_cloture_prevue->format('d/m/Y') }}</div>@endif
    <div class="d-flex gap-1 mt-2">
        @can('crm-opportunite-edit')
            <select class="form-select form-select-sm" aria-label="Changer l’étape de {{ $o->titre }}">
                @foreach (\App\Models\Crm\Opportunite::ETAPES as $cle => $libelle)<option value="{{ $cle }}" {{ $o->etape === $cle ? 'selected' : '' }}>{{ $libelle }}</option>@endforeach
            </select>
            <button type="button" class="btn btn-sm btn-outline-primary" data-opp-ouvrir="{{ json_encode($donnees) }}" aria-label="Modifier {{ $o->titre }}"><i class="fas fa-pen"></i></button>
        @endcan
        @can('crm-opportunite-delete')
            <button type="button" class="btn btn-sm btn-outline-danger" aria-label="Supprimer {{ $o->titre }}" data-crm-url="{{ route('admin.crm.opportunites.destroy', $o) }}" data-methode="DELETE" data-confirmation="Supprimer l’opportunité « {{ $o->titre }} » ?"><i class="fas fa-trash-alt"></i></button>
        @endcan
    </div>
</article>
