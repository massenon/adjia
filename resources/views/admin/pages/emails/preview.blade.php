@extends('admin.master', ['menu' => 'cms', 'submenu' => 'email_preview'])
@section('title', $title)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Aperçu des e-mails</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Aperçu des e-mails</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <form method="get" class="bg-style p-3 mb-30 d-flex flex-wrap gap-3 align-items-end">
        <div>
            <label for="type" class="form-label">E-mail</label>
            <select id="type" name="type" class="form-select" onchange="this.form.submit()">
                @foreach ($labels as $key => $label)
                    <option value="{{ $key }}" {{ $current === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="format" class="form-label">Version</label>
            <select id="format" name="format" class="form-select" onchange="this.form.submit()">
                <option value="html" {{ $format === 'html' ? 'selected' : '' }}>HTML</option>
                <option value="texte" {{ $format === 'texte' ? 'selected' : '' }}>Texte brut</option>
            </select>
        </div>
        <p class="mb-0 text-muted">Données factices : aucun e-mail n’est envoyé.</p>
    </form>

    <div class="bg-style p-3 mb-30">
        <iframe title="Aperçu : {{ $labels[$current] }}" src="{{ route('admin.emails.preview.show', ['type' => $current, 'format' => $format]) }}"
                style="width:100%;height:820px;border:1px solid #dfe2ee;border-radius:8px;background:#fff"></iframe>
    </div>
@endsection
