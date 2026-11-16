@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@php
    use App\Models\Chat\ChatConversation;
    $actif = $filtres['statut'] ?? '';
@endphp
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Conversations', 'actif' => 'conversations'])

    <div class="bg-style p-3 mb-30">
        <ul class="nav nav-pills gap-1 mb-3" aria-label="Filtrer par statut">
            <li class="nav-item"><a class="nav-link {{ $actif === '' ? 'active' : '' }}" href="{{ route('admin.chat.conversations.index') }}">Toutes <span class="badge bg-secondary">{{ $compteurs->sum() }}</span></a></li>
            @foreach (ChatConversation::STATUTS as $cle => $libelle)
                <li class="nav-item"><a class="nav-link {{ $actif === $cle ? 'active' : '' }}" href="{{ route('admin.chat.conversations.index', ['statut' => $cle]) }}">{{ $libelle }} <span class="badge bg-secondary">{{ $compteurs[$cle] ?? 0 }}</span></a></li>
            @endforeach
        </ul>

        <form method="get" action="{{ route('admin.chat.conversations.index') }}" class="row g-2 mb-3">
            @if ($actif !== '')<input type="hidden" name="statut" value="{{ $actif }}">@endif
            <div class="col-12 col-md-6 col-lg-5"><input type="search" class="form-control" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Rechercher dans les messages" aria-label="Recherche dans les messages"></div>
            <div class="col-6 col-md-3 col-lg-2"><button class="btn btn-secondary w-100" type="submit">Rechercher</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Dernière activité</th>
                        <th scope="col">Dernière question</th>
                        <th scope="col" class="d-none d-md-table-cell">Messages</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="d-none d-lg-table-cell">Client</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($conversations as $c)
                        <tr>
                            <td class="text-nowrap small">{{ $c->derniere_activite_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($extraits[$c->derniere_question] ?? '—', 90) }}</td>
                            <td class="d-none d-md-table-cell">{{ $c->nb_messages }}</td>
                            <td><span class="adm-badge {{ ['ouverte' => 'adm-badge--info', 'transferee' => 'adm-badge--warning', 'resolue' => 'adm-badge--success', 'abandonnee' => 'adm-badge--muted'][$c->statut] ?? 'adm-badge--muted' }}">{{ ChatConversation::STATUTS[$c->statut] ?? $c->statut }}</span></td>
                            <td class="d-none d-lg-table-cell">{{ $c->client?->nom ?? '—' }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.chat.conversations.show', $c) }}">Ouvrir<span class="visually-hidden"> la conversation du {{ $c->derniere_activite_at?->format('d/m/Y H:i') }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucune conversation pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $conversations->links('pagination::bootstrap-4') }}
    </div>
@endsection
