@extends('admin.master')
@section('title', $title)
@php use App\Models\Stock\Inventaire; @endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'inventaires'])

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="nouveau-titre">
            <h2 class="adm-card__title" id="nouveau-titre">Ouvrir un inventaire</h2>
            <p class="stk-sous-titre">Une session fige les quantités théoriques d’un emplacement. Après comptage, la validation génère un mouvement d’ajustement par écart, avec son motif.</p>
            <form method="post" action="{{ route('admin.stock.inventaires.store') }}" novalidate>
                @csrf
                <div class="tf-field">
                    <label for="inv-emplacement">Emplacement à compter *</label>
                    <select id="inv-emplacement" name="emplacement_id" required @error('emplacement_id') aria-invalid="true" aria-describedby="inv-emplacement-e" @enderror>
                        @foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('emplacement_id') === $e->id)>{{ $e->nom }}</option>@endforeach
                    </select>
                    @error('emplacement_id')<span class="tf-error" id="inv-emplacement-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="inv-date">Date du comptage *</label>
                    <input id="inv-date" type="date" name="date_inventaire" value="{{ old('date_inventaire', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required @error('date_inventaire') aria-invalid="true" aria-describedby="inv-date-e" @enderror>
                    @error('date_inventaire')<span class="tf-error" id="inv-date-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field"><label for="inv-notes">Notes</label><input id="inv-notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
                <button type="submit" class="tf-btn btn-primary">Ouvrir l’inventaire</button>
            </form>
        </section>

        <section class="adm-card" aria-labelledby="liste-titre">
            <h2 class="adm-card__title" id="liste-titre">Sessions</h2>
            <div class="table-responsive">
                <table class="table fact-table align-middle">
                    <caption class="adm-sr-only">Liste des inventaires</caption>
                    <thead><tr><th scope="col">Inventaire</th><th scope="col">Emplacement</th><th scope="col" class="fact-num">Comptés</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @forelse ($inventaires as $i)
                            <tr>
                                <td><a href="{{ route('admin.stock.inventaires.show', $i) }}"><strong>{{ $i->reference() }}</strong></a><div class="small text-muted">{{ $i->date_inventaire->format('d/m/Y') }}</div></td>
                                <td>{{ $i->emplacement->nom }}</td>
                                <td class="fact-num">{{ $i->comptees_count }} / {{ $i->lignes_count }}</td>
                                <td><span class="adm-badge {{ ['en_cours' => 'adm-badge--info', 'valide' => 'adm-badge--success', 'annule' => 'adm-badge--muted'][$i->statut] }}">{{ Inventaire::STATUTS[$i->statut] }}</span></td>
                                <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.inventaires.show', $i) }}">Ouvrir<span class="adm-sr-only"> {{ $i->reference() }}</span></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="fact-vide">Aucun inventaire pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $inventaires->links('pagination::bootstrap-4') }}
        </section>
    </div>
@endsection
