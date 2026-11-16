@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Paramètres', 'actif' => 'parametres'])

    <form method="post" action="{{ route('admin.chat.settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row">
            <div class="col-lg-6 mb-30">
                <div class="bg-style p-3 h-100">
                    <h2 class="h5 mb-3">Fonctionnement</h2>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" {{ (old('actif', $valeurs['actif']) == '1') ? 'checked' : '' }}>
                        <label class="form-check-label" for="actif">Assistant activé sur le site</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="mode">Mode de réponse</label>
                        <select class="form-select @error('mode') is-invalid @enderror" id="mode" name="mode" aria-describedby="mode-aide">
                            <option value="retrieval" {{ (old('mode', $valeurs['mode']) === 'retrieval') ? 'selected' : '' }}>Base de connaissances (sans IA)</option>
                            <option value="ia" {{ (old('mode', $valeurs['mode']) === 'ia') ? 'selected' : '' }}>IA Claude, à partir de la base de connaissances</option>
                        </select>
                        @error('mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" id="mode-aide">Le mode IA ne fonctionne que si la clé est configurée sur le serveur. Sinon, l’assistant répond avec la base de connaissances.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="seuil_confiance">Seuil de confiance (0,1 à 1)</label>
                        <input class="form-control @error('seuil_confiance') is-invalid @enderror" id="seuil_confiance" name="seuil_confiance" type="number" step="0.05" min="0.1" max="1" value="{{ old('seuil_confiance', $valeurs['seuil_confiance']) }}" aria-describedby="seuil-aide">
                        @error('seuil_confiance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" id="seuil-aide">En dessous de ce score, l’assistant n’invente rien : il propose un devis, WhatsApp ou un rappel.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="accueil">Message d’accueil</label>
                        <textarea class="form-control @error('accueil') is-invalid @enderror" id="accueil" name="accueil" rows="3" maxlength="400">{{ old('accueil', $valeurs['accueil']) }}</textarea>
                        @error('accueil')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-30">
                <div class="bg-style p-3 mb-3">
                    <h2 class="h5 mb-3">Mode IA (facultatif)</h2>
                    <p class="mb-3">Clé d’API Anthropic :
                        @if ($cleConfiguree)
                            <span class="adm-badge adm-badge--success">Configurée</span>
                        @else
                            <span class="adm-badge adm-badge--muted">Non configurée</span>
                        @endif
                        <br><small class="text-muted">La clé se règle uniquement dans le fichier d’environnement du serveur (ANTHROPIC_API_KEY). Elle n’est jamais enregistrée ni affichée ici.</small>
                    </p>
                    <div class="mb-3">
                        <label class="form-label" for="modele">Modèle</label>
                        <select class="form-select @error('modele') is-invalid @enderror" id="modele" name="modele">
                            @foreach ($modeles as $id => $libelle)<option value="{{ $id }}" {{ (old('modele', $valeurs['modele']) === $id) ? 'selected' : '' }}>{{ $libelle }}</option>@endforeach
                        </select>
                        @error('modele')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="quota_ia_quotidien">Réponses IA maximum par jour</label>
                        <input class="form-control @error('quota_ia_quotidien') is-invalid @enderror" id="quota_ia_quotidien" name="quota_ia_quotidien" type="number" min="0" max="100000" value="{{ old('quota_ia_quotidien', $valeurs['quota_ia_quotidien']) }}" aria-describedby="quota-aide">
                        @error('quota_ia_quotidien')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" id="quota-aide">Aujourd’hui : {{ $utilisesAujourdhui }} réponse(s) IA. Le quota atteint, l’assistant répond avec la base de connaissances.</div>
                    </div>
                </div>

                <div class="bg-style p-3">
                    <h2 class="h5 mb-3">Confidentialité</h2>
                    <div class="mb-0">
                        <label class="form-label" for="retention_jours">Conservation des conversations (jours)</label>
                        <input class="form-control @error('retention_jours') is-invalid @enderror" id="retention_jours" name="retention_jours" type="number" min="1" max="3650" value="{{ old('retention_jours', $valeurs['retention_jours']) }}" aria-describedby="retention-aide">
                        @error('retention_jours')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" id="retention-aide">Les conversations inactives plus longtemps sont supprimées chaque nuit (commande planifiée « chat:purger »).</div>
                    </div>
                </div>
            </div>
        </div>
        <button class="btn btn-primary mb-30" type="submit">Enregistrer les paramètres</button>
    </form>

    <form method="post" action="{{ route('admin.chat.settings.purge') }}" class="mb-30" onsubmit="return confirm('Supprimer maintenant les conversations plus anciennes que la durée de conservation ?');">
        @csrf
        <button class="btn btn-outline-danger" type="submit">Purger maintenant les anciennes conversations</button>
    </form>
@endsection
