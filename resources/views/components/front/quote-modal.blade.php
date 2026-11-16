@php
    $quoteServices = \App\Support\Quote\QuoteServices::options();
    $quoteDefault = trim($__env->yieldContent('quote_service'));
@endphp
{{-- Modale « Demander un devis gratuit » (une seule par page, incluse dans le layout). Ouverte par [data-quote-open] ; voir quote.js et docs/DEVIS.md. --}}
<div class="modal modalCentered fade modal-log modal-quote" id="quoteModal" tabindex="-1" aria-labelledby="quote-title" aria-describedby="quote-desc" aria-hidden="true"
    data-action="{{ route('devis.store') }}" data-default-service="{{ $quoteDefault }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <button type="button" class="icon-close-popup" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"><i class="icon-X2" aria-hidden="true"></i></button>

            <div id="quote-form-view">
                <div class="modal-heading text-center">
                    <h2 class="title-pop h3 mb-8" id="quote-title">{{ __('Demander un devis gratuit') }}</h2>
                    <p class="desc-pop cl-text-2" id="quote-desc">{{ __('Décrivez votre projet : nous vous répondons avec un devis détaillé et gratuit sous 24 h ouvrées.') }}</p>
                </div>
                <div class="modal-main">
                    <form id="quote-form" class="form-log" method="post" action="{{ route('devis.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <p class="field-error quote-summary" id="quote-summary" role="alert" hidden></p>
                        <div class="form-content">
                            <fieldset class="tf-field">
                                <label for="quote-nom" class="tf-lable fw-medium">{{ __('Nom et prénom') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                <input type="text" id="quote-nom" name="nom" autocomplete="name" maxlength="120" required aria-describedby="quote-err-nom">
                                <p class="field-error" id="quote-err-nom" hidden></p>
                            </fieldset>
                            <fieldset class="tf-field">
                                <label for="quote-telephone" class="tf-lable fw-medium">{{ __('Téléphone / WhatsApp') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                <input type="tel" id="quote-telephone" name="telephone" autocomplete="tel" maxlength="40" required aria-describedby="quote-err-telephone">
                                <p class="field-error" id="quote-err-telephone" hidden></p>
                            </fieldset>
                            <fieldset class="tf-field">
                                <label for="quote-email" class="tf-lable fw-medium">{{ __('E-mail (facultatif)') }}</label>
                                <input type="email" id="quote-email" name="email" autocomplete="email" maxlength="190" aria-describedby="quote-err-email">
                                <p class="field-error" id="quote-err-email" hidden></p>
                            </fieldset>
                            <fieldset class="tf-field">
                                <label for="quote-service" class="tf-lable fw-medium">{{ __('Service souhaité') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                <select id="quote-service" name="service" required aria-describedby="quote-err-service">
                                    <option value="">{{ __('Choisir un service') }}</option>
                                    @foreach ($quoteServices as $id => $label)
                                        <option value="{{ $id }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                                <p class="field-error" id="quote-err-service" hidden></p>
                            </fieldset>
                            <p class="quote-product cl-text-2" id="quote-product" hidden>{{ __('Produit demandé :') }} <strong id="quote-product-name"></strong></p>
                            <input type="hidden" name="produit" id="quote-produit" value="">
                            <fieldset class="tf-field">
                                <label for="quote-dimensions" class="tf-lable fw-medium">{{ __('Dimensions ou quantité (facultatif)') }}</label>
                                <input type="text" id="quote-dimensions" name="dimensions" maxlength="190" placeholder="{{ __('Ex. : 2 m x 0,6 m, 10 pièces') }}" aria-describedby="quote-err-dimensions">
                                <p class="field-error" id="quote-err-dimensions" hidden></p>
                            </fieldset>
                            <fieldset class="tf-field">
                                <label for="quote-message" class="tf-lable fw-medium">{{ __('Votre message (facultatif)') }}</label>
                                <textarea id="quote-message" name="message" rows="3" maxlength="2000" aria-describedby="quote-err-message"></textarea>
                                <p class="field-error" id="quote-err-message" hidden></p>
                            </fieldset>
                            <fieldset class="tf-field">
                                <label for="quote-fichier" class="tf-lable fw-medium">{{ __('Logo ou visuel (facultatif)') }}</label>
                                <input type="file" id="quote-fichier" name="fichier" accept=".pdf,.png,.jpg,.jpeg,.svg,application/pdf,image/png,image/jpeg,image/svg+xml" aria-describedby="quote-hint-fichier quote-err-fichier">
                                <p class="text-caption-01 cl-text-2 mb-0" id="quote-hint-fichier">{{ __('PDF, PNG, JPG ou SVG, 5 Mo maximum.') }}</p>
                                <p class="field-error" id="quote-err-fichier" hidden></p>
                            </fieldset>
                            <div class="quote-consent">
                                <input type="checkbox" id="quote-consentement" name="consentement" value="1" required aria-describedby="quote-err-consentement">
                                <label for="quote-consentement">{{ __('J’accepte que mes informations soient utilisées pour répondre à ma demande de devis.') }} <span class="text-primary" aria-hidden="true">*</span></label>
                            </div>
                            <p class="field-error" id="quote-err-consentement" hidden></p>
                            {{-- Piège anti-spam (masqué aux utilisateurs) --}}
                            <div class="hp-field" aria-hidden="true">
                                <label for="quote-website">{{ __('Ne pas remplir ce champ') }}</label>
                                <input type="text" id="quote-website" name="website" tabindex="-1" autocomplete="off">
                            </div>
                        </div>
                        <div class="group-action">
                            <button type="submit" class="tf-btn animate-btn w-100" id="quote-submit">{{ __('Envoyer ma demande') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="quote-success-view" class="text-center" hidden>
                <div class="modal-heading">
                    <h2 class="title-pop h3 mb-8" id="quote-success-title" tabindex="-1">{{ __('Demande envoyée') }}</h2>
                    <p class="desc-pop cl-text-2" id="quote-success-text" role="status"></p>
                </div>
                <div class="group-action quote-success-actions">
                    <a href="#" class="tf-btn btn-whatsapp" id="quote-whatsapp" target="_blank" rel="noopener" hidden><i class="icon-whatsapp-brand" aria-hidden="true"></i> {{ __('Continuer sur WhatsApp') }}<span class="visually-hidden"> {{ __('(s’ouvre dans un nouvel onglet)') }}</span></a>
                    <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
