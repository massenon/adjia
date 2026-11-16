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
                        <li class="breadcrumb-item"><a href="{{ route('admin.realisations.index') }}">Réalisations</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">Le formulaire contient des erreurs : corrigez les champs signalés.</div>
@endif
