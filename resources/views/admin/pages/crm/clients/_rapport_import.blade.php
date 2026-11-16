{{-- Rapport d'import CSV : créés / ignorés / erreurs avec numéros de ligne. --}}
<div class="alert {{ $rapport['annule'] ? 'alert-warning' : 'alert-success' }} mb-3">
    @if ($rapport['annule'])
        Import annulé : aucune ligne n’a été enregistrée car des erreurs ont été détectées.
    @else
        Import terminé.
    @endif
    <ul class="mb-0 mt-2">
        <li>Lignes lues : <strong>{{ $rapport['total'] }}</strong></li>
        <li>Clients créés : <strong>{{ $rapport['crees'] }}</strong></li>
        <li>Lignes ignorées (doublons) : <strong>{{ count($rapport['ignores']) }}</strong></li>
        <li>Lignes en erreur : <strong>{{ count($rapport['erreurs']) }}</strong></li>
    </ul>
</div>
@if ($rapport['ignores'])
    <h6>Lignes ignorées</h6>
    <ul class="small">
        @foreach ($rapport['ignores'] as $ligne)<li>Ligne {{ $ligne['ligne'] }} : {{ $ligne['raison'] }}</li>@endforeach
    </ul>
@endif
@if ($rapport['erreurs'])
    <h6>Lignes en erreur</h6>
    <ul class="small text-danger">
        @foreach ($rapport['erreurs'] as $ligne)<li>Ligne {{ $ligne['ligne'] }} : {{ implode(' ', $ligne['messages']) }}</li>@endforeach
    </ul>
@endif
