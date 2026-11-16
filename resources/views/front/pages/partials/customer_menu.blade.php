{{-- Navigation des pages de service client --}}
@php
    $csLinks = [
        ['faq', __('Aide & FAQ'), 'icon-Question'],
        ['shipping.return', __('Livraison & retours'), 'icon-Truck'],
        ['refund.policy', __('Politique de remboursement'), 'icon-ReceiptX'],
        ['terms.conditions', __('Conditions générales'), 'icon-Files'],
        ['privacy.policy', __('Politique de confidentialité'), 'icon-ShieldCheck'],
    ];
@endphp
<nav class="cs-menu" aria-label="{{ __('Service client') }}">
    <p class="cs-menu-title h5 fw-medium">{{ __('Service client') }}</p>
    <ul>
        @foreach ($csLinks as $l)
            <li>
                <a href="{{ route($l[0]) }}" class="link {{ Route::is($l[0]) ? 'active' : '' }}" @if (Route::is($l[0])) aria-current="page" @endif>
                    <i class="icon {{ $l[2] }}" aria-hidden="true"></i>{{ $l[1] }}
                </a>
            </li>
        @endforeach
    </ul>
    <div class="cs-menu-help">
        <p class="fw-medium mb-8">{{ __('Une question ? Parlons-en.') }}</p>
        <a href="{{ route('contact.us') }}" class="tf-btn btn-stroke">{{ __('Nous contacter') }}</a>
    </div>
</nav>
