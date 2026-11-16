{{-- Accordéon FAQ accessible. Vars : $faqItems [[question, réponse]...], $faqId (préfixe d'identifiants uniques) --}}
<div class="faq-accessible" id="{{ $faqId }}">
    @foreach ($faqItems as $i => $f)
        <div class="accordion-faq">
            <h3 class="faq-q h6 mb-0">
                <button type="button" class="accordion-title {{ $i ? 'collapsed' : '' }}" data-bs-toggle="collapse"
                    data-bs-target="#{{ $faqId }}-a-{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}"
                    aria-controls="{{ $faqId }}-a-{{ $i }}" id="{{ $faqId }}-q-{{ $i }}">
                    <span class="text">{{ $f[0] }}</span>
                    <span class="icon" aria-hidden="true"><span class="ic-accordion-custom"></span></span>
                </button>
            </h3>
            <div id="{{ $faqId }}-a-{{ $i }}" class="collapse {{ $i ? '' : 'show' }}" role="region"
                aria-labelledby="{{ $faqId }}-q-{{ $i }}" data-bs-parent="#{{ $faqId }}">
                <div class="accordion-body"><p class="cl-text-2">{{ $f[1] }}</p></div>
            </div>
        </div>
    @endforeach
</div>
