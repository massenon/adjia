@extends('front.layouts.master')
@section('title', $title ?? __('Paramètres du compte'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Paramètres du compte'),
        'crumbs' => [[__('Mon compte'), route('user.profile')], [__('Paramètres'), null]],
        'lead' => __('Mettez à jour vos informations personnelles et votre mot de passe.'),
    ])
    @php
        $img = $user->image;
        if ($img && filter_var($img, FILTER_VALIDATE_URL)) {
            $avatar = $img;
        } elseif ($img && file_exists(AdminProfilePicture() . $img)) {
            $avatar = asset(AdminProfilePicture() . $img);
        } else {
            $avatar = Avatar::create($user->name)->toBase64();
        }
    @endphp
    <section class="flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-xl-3">
                    @include('front.layouts.include.user_profile_sidebar', ['menu' => 'edit'])
                </div>
                <div class="col-lg-8 ms-auto">
                    <div class="my-account-content">
                        <div class="account-my_address setting">
                            <h2 class="h5 fw-medium mb-12">{{ __('Informations personnelles') }}</h2>
                            <form class="form-setting" method="post" enctype="multipart/form-data" action="{{ route('user.profile.update') }}" novalidate>
                                @csrf
                                <div class="account-avatar mb-20">
                                    <div class="avatar-image">
                                        <img class="avatarPreview" id="avatarPreview" loading="lazy" width="120" height="120" src="{{ $avatar }}" alt="{{ __('Photo de profil de') }} {{ $user->name }}" title="{{ $user->name }}">
                                    </div>
                                    <div class="avatar-upload">
                                        <label for="fileuplode" class="fw-semibold mb-4 d-block">{{ __('Photo de profil') }}</label>
                                        <p class="text-caption-01 cl-text-2 mb-12">{{ __('JPG ou PNG') }}</p>
                                        <input type="file" id="fileuplode" name="image" accept="image/*" aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}">
                                        @include('front.partials.field_error', ['name' => 'image'])
                                    </div>
                                </div>
                                <div class="form-content">
                                    <div class="tf-grid-layout sm-col-2">
                                        <fieldset class="tf-field">
                                            <label for="name" class="tf-lable fw-medium">{{ __('Nom complet') }} <span class="text-primary">*</span></label>
                                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'name'])
                                        </fieldset>
                                        <fieldset class="tf-field">
                                            <label for="email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'email'])
                                        </fieldset>
                                    </div>
                                    <div class="tf-grid-layout sm-col-2">
                                        <fieldset class="tf-field">
                                            <label for="phone" class="tf-lable fw-medium">{{ __('Téléphone') }} <span class="text-primary">*</span></label>
                                            <input type="tel" id="phone" name="number" value="{{ old('number', $user->Number) }}" autocomplete="tel" required aria-invalid="{{ $errors->has('number') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'number'])
                                        </fieldset>
                                        <fieldset class="tf-field">
                                            <label for="street_address" class="tf-lable fw-medium">{{ __('Adresse') }}</label>
                                            <input type="text" id="street_address" name="street_address" value="{{ old('street_address', $user->street_address) }}" autocomplete="street-address">
                                            @include('front.partials.field_error', ['name' => 'street_address'])
                                        </fieldset>
                                    </div>
                                    <div class="tf-grid-layout sm-col-2">
                                        <fieldset class="tf-field">
                                            <label for="gender" class="tf-lable fw-medium">{{ __('Genre') }} <span class="text-primary">*</span></label>
                                            @php $g = old('gender', $user->Gender); @endphp
                                            <select id="gender" name="gender" required aria-invalid="{{ $errors->has('gender') ? 'true' : 'false' }}">
                                                <option value="Male" {{ $g === 'Male' ? 'selected' : '' }}>{{ __('Homme') }}</option>
                                                <option value="Female" {{ $g === 'Female' ? 'selected' : '' }}>{{ __('Femme') }}</option>
                                            </select>
                                            @include('front.partials.field_error', ['name' => 'gender'])
                                        </fieldset>
                                        <fieldset class="tf-field">
                                            <label for="dob" class="tf-lable fw-medium">{{ __('Date de naissance') }} <span class="text-primary">*</span></label>
                                            <input type="date" id="dob" name="dob" value="{{ old('dob', $user->DOB) }}" autocomplete="bday" required aria-invalid="{{ $errors->has('dob') ? 'true' : 'false' }}">
                                            @include('front.partials.field_error', ['name' => 'dob'])
                                        </fieldset>
                                    </div>
                                    <fieldset class="tf-field">
                                        <label for="about-info" class="tf-lable fw-medium">{{ __('À propos de vous') }}</label>
                                        <textarea id="about-info" name="about" rows="3">{{ old('about', $user->About) }}</textarea>
                                        @include('front.partials.field_error', ['name' => 'about'])
                                    </fieldset>
                                </div>
                                <div class="btn-submit mt-20">
                                    <button type="submit" class="tf-btn animate-btn">{{ __('Enregistrer les modifications') }}</button>
                                </div>
                            </form>

                            <h2 class="h5 fw-medium mt-40 mb-12">{{ __('Changer le mot de passe') }}</h2>
                            <form class="form-setting" method="post" action="{{ route('user.profile.change.password') }}" novalidate>
                                @csrf
                                <div class="form-content">
                                    <fieldset class="tf-field password-wrapper">
                                        <label for="current-password" class="tf-lable fw-medium">{{ __('Mot de passe actuel') }} <span class="text-primary">*</span></label>
                                        <div class="password-wrapper w-100">
                                            <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                            <input class="password-field" type="password" id="current-password" name="current_password" autocomplete="current-password" required aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}">
                                        </div>
                                        @include('front.partials.field_error', ['name' => 'current_password'])
                                    </fieldset>
                                    <fieldset class="tf-field password-wrapper">
                                        <label for="new-password" class="tf-lable fw-medium">{{ __('Nouveau mot de passe') }} <span class="text-primary">*</span></label>
                                        <div class="password-wrapper w-100">
                                            <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                            <input class="password-field" type="password" id="new-password" name="new_password" autocomplete="new-password" required aria-invalid="{{ $errors->has('new_password') ? 'true' : 'false' }}">
                                        </div>
                                        @include('front.partials.field_error', ['name' => 'new_password'])
                                    </fieldset>
                                    <fieldset class="tf-field password-wrapper">
                                        <label for="confirm-password" class="tf-lable fw-medium">{{ __('Confirmer le nouveau mot de passe') }} <span class="text-primary">*</span></label>
                                        <div class="password-wrapper w-100">
                                            <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                            <input class="password-field" type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" required aria-invalid="{{ $errors->has('confirm_password') ? 'true' : 'false' }}">
                                        </div>
                                        @include('front.partials.field_error', ['name' => 'confirm_password'])
                                    </fieldset>
                                </div>
                                <div class="btn-submit mt-20">
                                    <button type="submit" class="tf-btn animate-btn">{{ __('Changer le mot de passe') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/auth.js') }}"></script>
    <script>
        document.getElementById('fileuplode').addEventListener('change', function () {
            var f = this.files && this.files[0];
            if (f) { document.getElementById('avatarPreview').src = URL.createObjectURL(f); }
        });
    </script>
@endpush
