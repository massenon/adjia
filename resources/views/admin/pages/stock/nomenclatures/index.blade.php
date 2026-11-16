@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'nomenclatures'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <p class="stk-sous-titre mb-0">Une nomenclature liste les matières nécessaires pour fabriquer une unité d’un produit fini, avec la perte en pourcentage.</p>
            <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.nomenclatures.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouvelle nomenclature</a>
        </div>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Liste des nomenclatures de fabrication</caption>
                <thead><tr><th scope="col">Produit fini</th><th scope="col">Nomenclature</th><th scope="col" class="fact-num">Matières</th><th scope="col" class="fact-num">Coût de revient estimé</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($nomenclatures as $n)
                        <tr>
                            <td><a href="{{ route('admin.stock.articles.show', $n->article_id) }}">{{ $n->article->nom }}</a><div class="small text-muted">{{ $n->article->reference }}</div></td>
                            <td>{{ $n->nom }}</td>
                            <td class="fact-num">{{ $n->lignes->count() }}</td>
                            <td class="fact-num">{{ Money::fcfa($couts[$n->id]) }}</td>
                            <td><span class="adm-badge {{ $n->actif ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $n->actif ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="fact-actions justify-content-end">
                                    <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.nomenclatures.edit', $n) }}">Modifier<span class="adm-sr-only"> {{ $n->nom }}</span></a>
                                    <form method="post" action="{{ route('admin.stock.nomenclatures.destroy', $n) }}" data-confirmer="Supprimer cette nomenclature ? Les ordres de fabrication déjà validés ne sont pas touchés." data-confirmer-titre="Supprimer la nomenclature" data-confirmer-bouton="Supprimer" data-danger>
                                        @csrf @method('DELETE')<button type="submit" class="tf-btn btn-stroke btn-sm">Supprimer<span class="adm-sr-only"> {{ $n->nom }}</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="fact-vide">Aucune nomenclature. Créez d’abord un article de type « Produit fini ».</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $nomenclatures->links('pagination::bootstrap-4') }}
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
