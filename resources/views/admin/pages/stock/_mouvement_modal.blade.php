{{-- Modale XL à deux colonnes : saisie d'un mouvement de stock. Variables : $emplacements, $articleModale (article présélectionné ou redéposé après une erreur, ou null) --}}
@php
    $ouvrir = $errors->any() && old('operation') !== null;
    $operations = \App\Http\Requests\Stock\MouvementRequest::OPERATIONS;
    $types = [
        'entree' => ['entree_achat' => 'Entrée (achat, réception hors bon)', 'retour' => 'Retour'],
        'sortie' => ['sortie_fabrication' => 'Sortie pour fabrication', 'sortie_vente' => 'Sortie pour vente', 'perte_casse' => 'Perte ou casse'],
    ];
@endphp
<div class="modal fade" id="modal-mouvement" tabindex="-1" aria-labelledby="modal-mouvement-titre" aria-hidden="true" @if ($ouvrir) data-ouvrir-erreur @endif>
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="modal-mouvement-titre">Enregistrer un mouvement de stock</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form method="post" action="{{ route('admin.stock.mouvements.store') }}" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="fact-modal-cols">
                        <section aria-labelledby="mv-quoi">
                            <h3 class="h6 mb-3" id="mv-quoi">Quoi et où</h3>
                            <div class="tf-field">
                                <label for="mv-operation">Opération *</label>
                                <select id="mv-operation" name="operation" required>
                                    @foreach ($operations as $cle => $libelle)<option value="{{ $cle }}" @selected(old('operation', 'entree') === $cle)>{{ $libelle }}</option>@endforeach
                                </select>
                                @error('operation')<span class="tf-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field" data-pour="entree sortie">
                                <label for="mv-type">Type *</label>
                                <select id="mv-type" name="type" @error('type') aria-invalid="true" aria-describedby="mv-type-e" @enderror>
                                    <option value="">Choisir</option>
                                    @foreach ($types as $operation => $liste)
                                        @foreach ($liste as $cle => $libelle)<option value="{{ $cle }}" data-op="{{ $operation }}" @selected(old('type') === $cle)>{{ $libelle }}</option>@endforeach
                                    @endforeach
                                </select>
                                @error('type')<span class="tf-error" id="mv-type-e">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field">
                                <label for="mv-article">Article *</label>
                                <select id="mv-article" name="article_id" data-stk-article data-url="{{ route('admin.stock.recherche.articles') }}" required style="width:100%" @error('article_id') aria-invalid="true" aria-describedby="mv-article-e" @enderror>
                                    @if ($articleModale)<option value="{{ $articleModale->id }}" selected>{{ $articleModale->nom }} ({{ $articleModale->reference }})</option>@endif
                                </select>
                                @error('article_id')<span class="tf-error" id="mv-article-e">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field">
                                <label for="mv-emplacement"><span data-libelle-emplacement>Emplacement *</span></label>
                                <select id="mv-emplacement" name="emplacement_id" required @error('emplacement_id') aria-invalid="true" aria-describedby="mv-emplacement-e" @enderror>
                                    @foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('emplacement_id', $emplacements->first()->id) === $e->id)>{{ $e->nom }}</option>@endforeach
                                </select>
                                @error('emplacement_id')<span class="tf-error" id="mv-emplacement-e">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field" data-pour="transfert" hidden>
                                <label for="mv-vers">Emplacement d’arrivée *</label>
                                <select id="mv-vers" name="emplacement_vers_id" @error('emplacement_vers_id') aria-invalid="true" aria-describedby="mv-vers-e" @enderror>
                                    @foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('emplacement_vers_id', $emplacements->skip(1)->first()->id ?? 0) === $e->id)>{{ $e->nom }}</option>@endforeach
                                </select>
                                @error('emplacement_vers_id')<span class="tf-error" id="mv-vers-e">{{ $message }}</span>@enderror
                            </div>
                        </section>
                        <section aria-labelledby="mv-combien">
                            <h3 class="h6 mb-3" id="mv-combien">Combien et pourquoi</h3>
                            <div class="tf-field">
                                <label for="mv-quantite"><span data-libelle-quantite>Quantité *</span></label>
                                <input id="mv-quantite" name="quantite" inputmode="decimal" value="{{ old('quantite') }}" required @error('quantite') aria-invalid="true" aria-describedby="mv-quantite-e" @enderror>
                                @error('quantite')<span class="tf-error" id="mv-quantite-e">{{ $message }}</span>@enderror
                                <span class="tf-hint">Dans l’unité de stock de l’article. Pour un ajustement, saisissez la quantité réellement comptée.</span>
                            </div>
                            <div class="tf-field" data-pour="entree">
                                <label for="mv-cout">Coût d’achat par unité de stock (FCFA)</label>
                                <input id="mv-cout" name="cout" inputmode="numeric" value="{{ old('cout') }}" @error('cout') aria-invalid="true" aria-describedby="mv-cout-e" @enderror>
                                @error('cout')<span class="tf-error" id="mv-cout-e">{{ $message }}</span>@enderror
                                <span class="tf-hint">Laissez vide pour utiliser le coût moyen actuel. Un coût saisi met à jour le coût moyen pondéré.</span>
                            </div>
                            <div class="tf-field">
                                <label for="mv-reference">Référence du document (facultatif)</label>
                                <input id="mv-reference" name="reference" value="{{ old('reference') }}" maxlength="80" placeholder="Bon de livraison, facture…">
                            </div>
                            <div class="tf-field mb-0">
                                <label for="mv-motif">Motif <span data-pour-motif>(obligatoire pour un ajustement ou une perte)</span></label>
                                <input id="mv-motif" name="motif" value="{{ old('motif') }}" maxlength="255" @error('motif') aria-invalid="true" aria-describedby="mv-motif-e" @enderror>
                                @error('motif')<span class="tf-error" id="mv-motif-e">{{ $message }}</span>@enderror
                            </div>
                        </section>
                    </div>
                    <p class="tf-hint mt-3 mb-0">Le journal des mouvements ne se modifie jamais : une erreur se corrige par un mouvement inverse.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="tf-btn btn-primary">Enregistrer le mouvement</button>
                </div>
            </form>
        </div>
    </div>
</div>
