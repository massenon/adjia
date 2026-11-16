{{-- Formulaire d'inscription à une formation. Var : $formation (avec sessions chargées). --}}
@php $sessionsOuvertes = $formation->sessionsOuvertes(); @endphp
<section class="formation-inscription" id="inscription" aria-labelledby="inscription-title">
    <h2 class="h4 mb-8" id="inscription-title">{{ __('Je m’inscris à cette formation') }}</h2>
    <p class="mb-24 cl-text-2">{{ __('Remplissez ce formulaire : nous vous contactons pour confirmer la date et les modalités. Aucun paiement n’est demandé à cette étape.') }}</p>

    @if (session('formation_inscription'))
        <p class="form-success" role="status">{{ session('formation_inscription') }}</p>
    @endif

    <form class="form-get" method="post" action="{{ route('formations.inscription', $formation->slug) }}" novalidate>
        @csrf
        <div class="form-content">
            <div class="tf-grid-layout sm-col-2">
                <fieldset class="tf-field">
                    <label for="insc-nom" class="tf-lable fw-medium">{{ __('Nom et prénom') }} <span class="text-primary" aria-hidden="true">*</span></label>
                    <input type="text" id="insc-nom" name="nom" value="{{ old('nom') }}" autocomplete="name" required
                        @error('nom') aria-invalid="true" aria-describedby="err-insc-nom" @enderror>
                    @error('nom')<p class="field-error" id="err-insc-nom" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <fieldset class="tf-field">
                    <label for="insc-tel" class="tf-lable fw-medium">{{ __('Téléphone / WhatsApp') }} <span class="text-primary" aria-hidden="true">*</span></label>
                    <input type="tel" id="insc-tel" name="telephone" value="{{ old('telephone') }}" autocomplete="tel" required
                        @error('telephone') aria-invalid="true" aria-describedby="err-insc-tel" @enderror>
                    @error('telephone')<p class="field-error" id="err-insc-tel" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <fieldset class="tf-field">
                    <label for="insc-email" class="tf-lable fw-medium">{{ __('E-mail') }} <span class="text-primary" aria-hidden="true">*</span></label>
                    <input type="email" id="insc-email" name="email" value="{{ old('email') }}" autocomplete="email" required
                        @error('email') aria-invalid="true" aria-describedby="err-insc-email" @enderror>
                    @error('email')<p class="field-error" id="err-insc-email" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <fieldset class="tf-field">
                    <label for="insc-session" class="tf-lable fw-medium">{{ __('Session souhaitée') }}</label>
                    <select id="insc-session" name="session_id" @error('session_id') aria-invalid="true" aria-describedby="err-insc-session" @enderror>
                        <option value="">{{ $sessionsOuvertes->count() ? __('Première session disponible') : __('Aucune date programmée : nous vous proposons une date') }}</option>
                        @foreach ($sessionsOuvertes as $s)
                            <option value="{{ $s->id }}" @selected((string) old('session_id') === (string) $s->id)>{{ $s->date_debut->locale(app()->getLocale())->translatedFormat('j F Y') }}@if ($s->places) ({{ $s->places }} {{ __('places') }})@endif</option>
                        @endforeach
                    </select>
                    @error('session_id')<p class="field-error" id="err-insc-session" role="alert">{{ $message }}</p>@enderror
                </fieldset>
            </div>
            <fieldset class="tf-field">
                <label for="insc-message" class="tf-lable fw-medium">{{ __('Message (facultatif)') }}</label>
                <textarea id="insc-message" name="message" rows="4" @error('message') aria-invalid="true" aria-describedby="err-insc-message" @enderror>{{ old('message') }}</textarea>
                @error('message')<p class="field-error" id="err-insc-message" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            {{-- Piège anti-spam (masqué aux utilisateurs) --}}
            <div class="hp-field" aria-hidden="true">
                <label for="insc-website">{{ __('Ne pas remplir ce champ') }}</label>
                <input type="text" id="insc-website" name="website" tabindex="-1" autocomplete="off">
            </div>
        </div>
        <button type="submit" class="tf-btn animate-btn">{{ __('Envoyer ma demande d’inscription') }}</button>
    </form>
</section>
