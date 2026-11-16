@extends('admin.master', ['menu' => 'cms', 'submenu' => 'reviews'])
@section('title', $title)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Avis clients</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Avis clients</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-style p-3 mb-30">
        <ul class="nav nav-pills mb-3" aria-label="Filtrer par statut">
            @foreach (\App\Models\ProductReview::STATUSES as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.reviews.index', ['statut' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
                        {{ $label }} <span class="badge bg-secondary">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="text-muted">Seuls les avis publiés sont affichés sur le site et comptés dans les notes. Le badge « Achat vérifié » indique que l’auteur a une commande payée ou livrée contenant ce produit.</p>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Produit</th>
                        <th scope="col">Auteur</th>
                        <th scope="col">Note</th>
                        <th scope="col">Avis</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="text-nowrap">{{ optional($review->created_at)->format('d/m/Y') }}</td>
                            <td>{{ optional($review->product)->en_Product_Name ?? 'Produit supprimé' }}</td>
                            <td>
                                {{ optional($review->user)->name ?? 'Client' }}
                                @if ($review->verified_purchase)<br><span class="badge bg-success">Achat vérifié</span>@endif
                            </td>
                            <td class="text-nowrap"><span aria-label="{{ $review->rating }} sur 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></td>
                            <td style="min-width:260px">{{ $review->feedback }}</td>
                            <td class="text-end text-nowrap">
                                @if ($review->status !== 'approved')
                                    <form method="post" action="{{ route('admin.reviews.approve', $review) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Valider</button>
                                    </form>
                                @endif
                                @if ($review->status !== 'rejected')
                                    <form method="post" action="{{ route('admin.reviews.reject', $review) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Rejeter</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Aucun avis dans cette catégorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $reviews->links() }}</div>
    </div>
@endsection
