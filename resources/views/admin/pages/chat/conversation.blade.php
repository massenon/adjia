@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@php use App\Models\Chat\ChatConversation; @endphp
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Conversation', 'actif' => 'conversations'])

    <div class="row">
        <div class="col-lg-8 mb-30">
            <div class="bg-style p-3">
                <h2 class="h5 mb-3">Transcript <small class="text-muted">· {{ $conversation->created_at->format('d/m/Y H:i') }}, {{ $conversation->nb_messages }} message(s)</small></h2>
                <div class="chat-transcript" tabindex="0" aria-label="Transcript de la conversation">
                    @forelse ($conversation->messages as $m)
                        <div class="chat-bulle {{ $m->role }}">
                            {{ $m->contenu }}
                            <small>{{ $m->role === 'user' ? 'Visiteur' : 'Assistant' }} · {{ $m->created_at?->format('H:i') }}
                                @if ($m->role === 'assistant' && $m->mode) · {{ ['retrieval' => 'base de connaissances', 'ia' => 'IA', 'outil' => 'outil'][$m->mode] ?? $m->mode }}@endif
                                @if ($m->sans_reponse) · sans réponse @endif
                                @if ($m->vote === 1) · jugée utile @elseif ($m->vote === -1) · jugée pas utile @endif
                            </small>
                        </div>
                    @empty
                        <p class="text-muted">Aucun message.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-30">
            <div class="bg-style p-3 mb-3">
                <h2 class="h5 mb-3">Suivi</h2>
                @can('chat-conversation-edit')
                    <form method="post" action="{{ route('admin.chat.conversations.update', $conversation) }}" novalidate>
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label" for="statut">Statut</label>
                            <select class="form-select @error('statut') is-invalid @enderror" id="statut" name="statut">
                                @foreach (ChatConversation::STATUTS as $cle => $libelle)<option value="{{ $cle }}" {{ (old('statut', $conversation->statut) === $cle) ? 'selected' : '' }}>{{ $libelle }}</option>@endforeach
                            </select>
                            @error('statut')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="etiquettes">Étiquettes <small class="text-muted">(séparées par des virgules)</small></label>
                            <input class="form-control" id="etiquettes" name="etiquettes" value="{{ old('etiquettes', implode(', ', (array) $conversation->etiquettes)) }}" maxlength="200">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="notes">Notes internes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4" maxlength="3000">{{ old('notes', $conversation->notes) }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" type="submit">Enregistrer</button>
                    </form>
                @else
                    <p>Statut : {{ ChatConversation::STATUTS[$conversation->statut] ?? $conversation->statut }}</p>
                @endcan
            </div>

            <div class="bg-style p-3 mb-3">
                <h2 class="h5 mb-3">Contact</h2>
                @if ($conversation->client)
                    <p class="mb-2"><strong>{{ $conversation->client->nom }}</strong></p>
                    <div class="chat-actions">
                        @can('crm-client-list')
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.crm.clients.index', ['q' => $conversation->client->nom]) }}">Ouvrir le client CRM</a>
                        @endcan
                        @if ($lienWhatsapp)
                            <a class="btn btn-sm btn-outline-success" href="{{ $lienWhatsapp }}" target="_blank" rel="noopener noreferrer">Répondre sur WhatsApp</a>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-0">Le visiteur n’a laissé aucun contact. Un client CRM est créé automatiquement s’il demande à être rappelé.</p>
                @endif
            </div>

            @can('chat-conversation-delete')
                <form method="post" action="{{ route('admin.chat.conversations.destroy', $conversation) }}" onsubmit="return confirm('Supprimer définitivement cette conversation et ses messages ?');">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Supprimer cette conversation</button>
                </form>
            @endcan
        </div>
    </div>
@endsection
