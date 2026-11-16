{{-- En-tête commun de l'assistant de chat. $actif = conversations|base|questions|stats|parametres --}}
<link rel="stylesheet" href="{{ asset('backend/css/chat.css') }}">
<div class="row">
    <div class="col-md-12">
        <div class="breadcrumb__content">
            <div class="breadcrumb__content__left">
                <div class="breadcrumb__title"><h2>{{ $titre }}</h2></div>
            </div>
            <div class="breadcrumb__content__right">
                <nav aria-label="breadcrumb">
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                        <li class="breadcrumb-item">Assistant de chat</li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
<nav class="chat-nav" aria-label="Navigation de l’assistant de chat">
    @can('chat-list')
        <a href="{{ route('admin.chat.conversations.index') }}" @class(['active' => $actif === 'conversations'])>Conversations</a>
        <a href="{{ route('admin.chat.kb.index') }}" @class(['active' => $actif === 'base'])>Base de connaissances</a>
        <a href="{{ route('admin.chat.questions') }}" @class(['active' => $actif === 'questions'])>Questions sans réponse</a>
        <a href="{{ route('admin.chat.stats') }}" @class(['active' => $actif === 'stats'])>Statistiques</a>
    @endcan
    @can('chat-settings')
        <a href="{{ route('admin.chat.settings.edit') }}" @class(['active' => $actif === 'parametres'])>Paramètres</a>
    @endcan
</nav>
