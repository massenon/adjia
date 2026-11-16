@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Questions sans réponse', 'actif' => 'questions'])

    <div class="bg-style p-3 mb-30">
        <p class="text-muted">Questions posées au cours des 90 derniers jours auxquelles l’assistant n’a pas su répondre (score de confiance inférieur au seuil de {{ number_format($seuil, 2, ',', ' ') }}). Les questions voisines sont regroupées. Un clic prépare un article de base de connaissances à partir de la question.</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Question</th>
                        <th scope="col" class="text-end">Fois posée</th>
                        <th scope="col" class="d-none d-md-table-cell">Dernière fois</th>
                        <th scope="col"><span class="visually-hidden">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groupes as $g)
                        <tr>
                            <td>
                                <strong>{{ $g['exemple'] }}</strong>
                                @foreach ($g['variantes'] as $v)<div class="small text-muted">{{ $v }}</div>@endforeach
                            </td>
                            <td class="text-end">{{ $g['nombre'] }}</td>
                            <td class="d-none d-md-table-cell small text-nowrap">{{ $g['derniere']?->format('d/m/Y H:i') }}</td>
                            <td>
                                @can('chat-kb-create')
                                    <a class="btn btn-sm btn-primary" href="{{ route('admin.chat.kb.index', ['nouvelle' => \Illuminate\Support\Str::limit($g['exemple'], 250, '')]) }}">Créer un article<span class="visually-hidden"> pour « {{ $g['exemple'] }} »</span></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Aucune question sans réponse sur la période. Bravo !</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
