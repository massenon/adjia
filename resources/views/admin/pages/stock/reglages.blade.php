@extends('admin.master')
@section('title', $title)
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'reglages'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ route('admin.stock.reglages.update') }}" novalidate class="mb-30">
        @csrf @method('PUT')
        <div class="stk-grille-2 mb-30">
            <section class="adm-card" aria-labelledby="alertes-titre">
                <h2 class="adm-card__title" id="alertes-titre">Alertes</h2>
                <div class="tf-field">
                    <label for="alerte_destinataire">Adresse e-mail qui reçoit les alertes</label>
                    <input id="alerte_destinataire" type="email" name="alerte_destinataire" value="{{ old('alerte_destinataire', $valeurs['alerte_destinataire']) }}" maxlength="191" @error('alerte_destinataire') aria-invalid="true" aria-describedby="alerte-e" @enderror>
                    @error('alerte_destinataire')<span class="tf-error" id="alerte-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Un récapitulatif part chaque matin (stock bas, prix à renégocier, bons de commande en retard), une fois par jour et par alerte. Sans adresse, aucun e-mail n’est envoyé.</span>
                </div>
                <div class="stk-cases"><label><input type="checkbox" name="autoriser_negatif" value="1" @checked(old('autoriser_negatif', $valeurs['autoriser_negatif']) == '1')> Autoriser un stock négatif</label></div>
                <p class="tf-hint mb-0">Déconseillé : par défaut, une sortie supérieure au stock disponible est refusée.</p>
            </section>
            <section class="adm-card" aria-labelledby="num-titre">
                <h2 class="adm-card__title" id="num-titre">Numérotation et bons de commande</h2>
                <div class="tf-field"><label for="prefixe_bc">Préfixe des bons de commande *</label><input id="prefixe_bc" name="prefixe_bc" value="{{ old('prefixe_bc', $valeurs['prefixe_bc']) }}" maxlength="8" required @error('prefixe_bc') aria-invalid="true" aria-describedby="pbc-e" @enderror>@error('prefixe_bc')<span class="tf-error" id="pbc-e">{{ $message }}</span>@enderror<span class="tf-hint">Exemple : BC donne BC-2026-0001. Ne s’applique qu’aux prochains bons.</span></div>
                <div class="tf-field"><label for="prefixe_of">Préfixe des ordres de fabrication *</label><input id="prefixe_of" name="prefixe_of" value="{{ old('prefixe_of', $valeurs['prefixe_of']) }}" maxlength="8" required @error('prefixe_of') aria-invalid="true" aria-describedby="pof-e" @enderror>@error('prefixe_of')<span class="tf-error" id="pof-e">{{ $message }}</span>@enderror</div>
                <div class="tf-field mb-0"><label for="conditions_bc">Conditions par défaut des bons de commande</label><textarea id="conditions_bc" name="conditions_bc" rows="3" maxlength="3000">{{ old('conditions_bc', $valeurs['conditions_bc']) }}</textarea></div>
            </section>
        </div>
        <div class="fact-bar"><span class="text-muted">La raison sociale, l’adresse et le logo imprimés sur les bons viennent des paramètres de Facturation.</span><button type="submit" class="tf-btn btn-primary">Enregistrer les réglages</button></div>
    </form>

    <div class="stk-grille-2 mb-30">
        <section class="adm-card" aria-labelledby="cat-titre">
            <h2 class="adm-card__title" id="cat-titre">Catégories d’articles</h2>
            <ul class="adm-list mb-3">
                @forelse ($categories as $c)
                    <li><span>{{ $c->nom }} <span class="text-muted">({{ $c->articles_count }})</span></span>
                        <form method="post" action="{{ route('admin.stock.reglages.categories.destroy', $c) }}" data-confirmer="Supprimer la catégorie « {{ $c->nom }} » ? Ses articles restent, sans catégorie." data-confirmer-titre="Supprimer la catégorie" data-confirmer-bouton="Supprimer" data-danger>@csrf @method('DELETE')<button type="submit" class="adm-iconbtn" aria-label="Supprimer la catégorie {{ $c->nom }}"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></form></li>
                @empty
                    <li><span>Aucune catégorie.</span></li>
                @endforelse
            </ul>
            <form method="post" action="{{ route('admin.stock.reglages.categories.store') }}" class="stk-inline-form" novalidate>
                @csrf
                <div class="tf-field"><label for="cat-nom">Nouvelle catégorie</label><input id="cat-nom" name="nom" maxlength="120" required></div>
                <button type="submit" class="tf-btn btn-stroke btn-sm">Ajouter</button>
            </form>
            @error('nom')<span class="tf-error d-block mt-2">{{ $message }}</span>@enderror
        </section>

        <section class="adm-card" aria-labelledby="emp-titre">
            <h2 class="adm-card__title" id="emp-titre">Emplacements</h2>
            <ul class="adm-list mb-3">
                @foreach ($emplacements as $e)
                    <li><span>{{ $e->nom }} @if ($e->par_defaut)<span class="adm-badge adm-badge--primary">Par défaut</span>@endif @unless ($e->actif)<span class="adm-badge adm-badge--muted">Inactif</span>@endunless</span>
                        <span class="fact-actions">
                            @unless ($e->par_defaut)
                                <form method="post" action="{{ route('admin.stock.reglages.emplacements.update', $e) }}">@csrf @method('PUT')<input type="hidden" name="action" value="defaut"><button type="submit" class="tf-btn btn-stroke btn-sm">Par défaut<span class="adm-sr-only"> : {{ $e->nom }}</span></button></form>
                            @endunless
                            <form method="post" action="{{ route('admin.stock.reglages.emplacements.update', $e) }}">@csrf @method('PUT')<input type="hidden" name="action" value="{{ $e->actif ? 'desactiver' : 'activer' }}"><button type="submit" class="tf-btn btn-stroke btn-sm">{{ $e->actif ? 'Désactiver' : 'Activer' }}<span class="adm-sr-only"> {{ $e->nom }}</span></button></form>
                        </span></li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('admin.stock.reglages.emplacements.store') }}" class="stk-inline-form" novalidate>
                @csrf
                <div class="tf-field"><label for="emp-code">Code</label><input id="emp-code" name="code" maxlength="30" required placeholder="ex. entrepot"></div>
                <div class="tf-field"><label for="emp-nom">Nom</label><input id="emp-nom" name="nom" maxlength="120" required></div>
                <button type="submit" class="tf-btn btn-stroke btn-sm">Ajouter</button>
            </form>
            @if ($errors->has('code'))<span class="tf-error d-block mt-2">{{ $errors->first('code') }}</span>@endif
        </section>

        <section class="adm-card" aria-labelledby="uni-titre">
            <h2 class="adm-card__title" id="uni-titre">Unités</h2>
            <ul class="adm-list mb-3">@foreach ($unites as $u)<li><span>{{ $u->libelle }}</span><span class="text-muted">{{ $u->symbole }}</span></li>@endforeach</ul>
            <form method="post" action="{{ route('admin.stock.reglages.unites.store') }}" class="stk-inline-form" novalidate>
                @csrf
                <div class="tf-field"><label for="uni-code">Code</label><input id="uni-code" name="code" maxlength="30" required placeholder="ex. plaque"></div>
                <div class="tf-field"><label for="uni-libelle">Libellé</label><input id="uni-libelle" name="libelle" maxlength="60" required></div>
                <div class="tf-field"><label for="uni-symbole">Symbole</label><input id="uni-symbole" name="symbole" maxlength="15" required></div>
                <button type="submit" class="tf-btn btn-stroke btn-sm">Ajouter</button>
            </form>
        </section>
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
