@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-rapports'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $f = $filtres;
    $export = fn (string $format) => route('admin.compta.rapports.export', ['type' => $type, 'format' => $format] + array_filter($f));
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'rapports'])

    <p class="cpt-mention" role="note">{{ $t['mention'] }}</p>

    <div class="bg-style p-3 mb-30">
        <form method="get" class="cpt-filtres" role="search" aria-label="Paramètres de l’état">
            <div class="tf-field"><label for="r-ex">Exercice</label>
                <select id="r-ex" name="exercice_id" data-auto-submit>@foreach ($exercices as $x)<option value="{{ $x->id }}" {{ (string) ($f['exercice_id'] ?? '') === (string) $x->id ? 'selected' : '' }}>{{ $x->libelle }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="r-du">Du</label><input id="r-du" type="date" name="du" value="{{ $f['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="r-au">Au</label><input id="r-au" type="date" name="au" value="{{ $f['au'] ?? '' }}"></div>
            @if ($type === 'journal')
                <div class="tf-field"><label for="r-j">Journal</label><select id="r-j" name="journal_id"><option value="">Tous</option>@foreach ($journaux as $j)<option value="{{ $j->id }}" {{ (string) ($f['journal_id'] ?? '') === (string) $j->id ? 'selected' : '' }}>{{ $j->code }} - {{ $j->libelle }}</option>@endforeach</select></div>
                <div class="tf-field"><label for="r-s">Écritures</label><select id="r-s" name="statut"><option value="validee" {{ ($f['statut'] ?? 'validee') === 'validee' ? 'selected' : '' }}>Validées</option><option value="tous" {{ ($f['statut'] ?? '') === 'tous' ? 'selected' : '' }}>Validées et brouillons</option></select></div>
            @endif
            @if ($type === 'grand-livre')
                <div class="tf-field grow"><label for="r-c">Compte (code)</label><input id="r-c" name="compte" value="{{ $compte?->code ?? request('compte') }}" list="r-liste" autocomplete="off" inputmode="numeric" placeholder="Ex. 4111" data-recherche="{{ route('admin.compta.recherche.comptes') }}"><datalist id="r-liste"></datalist></div>
            @endif
            @if ($type === 'tresorerie')
                <div class="tf-field grow"><label for="r-t">Compte de trésorerie</label><select id="r-t" name="compte_id" data-auto-submit><option value="">Choisir</option>@foreach ($comptesTresorerie as $c)<option value="{{ $c->id }}" {{ (string) ($f['compte_id'] ?? '') === (string) $c->id ? 'selected' : '' }}>{{ $c->code }} - {{ $c->libelle }}</option>@endforeach</select></div>
            @endif
            @if ($type === 'balance')
                <div class="tf-field"><label for="r-cl">Classe</label><select id="r-cl" name="classe"><option value="">Toutes</option>@foreach (range(1, 9) as $n)<option value="{{ $n }}" {{ (string) ($f['classe'] ?? '') === (string) $n ? 'selected' : '' }}>Classe {{ $n }}</option>@endforeach</select></div>
            @endif
            <button class="tf-btn btn-primary">Afficher</button>
            <a class="tf-btn btn-stroke" href="{{ route('admin.compta.rapports.index') }}">Tous les états</a>
        </form>

        @can('compta-exporter')
            <div class="cpt-actions mb-3">
                <a class="tf-btn btn-stroke btn-sm" href="{{ $export('csv') }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter en CSV</a>
                <a class="tf-btn btn-stroke btn-sm" href="{{ $export('pdf') }}"><i class="fas fa-file-pdf" aria-hidden="true"></i> Exporter en PDF</a>
            </div>
        @endcan

        <h2 class="h5">{{ $t['titre'] }}</h2>
        <p class="text-muted">{{ $t['sous_titre'] }}</p>

        @if ($t['resume'])
            <dl class="cpt-kv mb-3">
                @foreach ($t['resume'] as [$libelle, $montant])
                    <dt>{{ $libelle }}</dt><dd>{!! $montant === null ? '' : '<strong>' . e(Money::fcfa($montant)) . '</strong>' !!}</dd>
                @endforeach
            </dl>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle cpt-table">
                <caption class="adm-sr-only">{{ $t['titre'] }}</caption>
                <thead><tr>@foreach ($t['colonnes'] as $c)<th scope="col" class="{{ $c['type'] === 'montant' ? 'cpt-num' : '' }}">{{ $c['libelle'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($t['lignes'] as $l)
                        <tr class="{{ ['titre' => 'cpt-titre', 'total' => 'cpt-total'][$l['_style'] ?? ''] ?? '' }}">
                            @foreach ($t['colonnes'] as $c)
                                @php $v = $l[$c['cle']] ?? null; @endphp
                                <td class="{{ $c['type'] === 'montant' ? 'cpt-num' : '' }} {{ $c['type'] === 'montant' && $v < 0 ? 'cpt-negatif' : '' }}">
                                    @if ($c['type'] === 'montant'){{ $v === null ? '' : Money::nombre($v) }}@elseif ($c['type'] === 'date' && $v){{ \Carbon\Carbon::parse($v)->format('d/m/Y') }}@else{{ $v }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($t['colonnes']) }}" class="cpt-vide">{{ $t['vide'] ?? 'Aucune donnée sur la période : rien n’est comptabilisé pour le moment.' }}</td></tr>
                    @endforelse
                </tbody>
                @if ($t['totaux'] !== null && $t['lignes'])
                    <tfoot><tr>@foreach ($t['colonnes'] as $i => $c)<td class="{{ $c['type'] === 'montant' ? 'cpt-num' : '' }}">@if ($i === 0) Total @elseif (isset($t['totaux'][$c['cle']])) {{ Money::nombre($t['totaux'][$c['cle']]) }} @endif</td>@endforeach</tr></tfoot>
                @endif
            </table>
        </div>
        @if ($t['pagination']){{ $t['pagination']->links('pagination::bootstrap-4') }}@endif
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
@endpush
