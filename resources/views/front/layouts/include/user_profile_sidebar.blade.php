{{-- Menu du compte client. Paramètre : $menu (profile|order|review|edit) --}}
@php
    $accountLinks = [
        ['profile', route('user.profile'), 'icon-HouseLine', __('Tableau de bord')],
        ['order', route('user.profile.myOrder'), 'icon-Package', __('Mes commandes')],
        ['review', route('user.profile.myReview'), 'icon-NotePencil', __('Mes avis')],
        ['edit', route('user.profile.edit'), 'icon-GearSix', __('Paramètres')],
        ['wishlist', route('wishlist'), 'icon-Heart', __('Mes favoris')],
        ['logout', route('user.logout'), 'icon-SignOut', __('Déconnexion')],
    ];
@endphp
<nav class="sidebar-account-wrap sidebar-content-wrap sticky-top d-none d-lg-block" aria-label="{{ __('Menu du compte') }}">
    <div class="my-account-nav">
        @foreach ($accountLinks as $l)
            <a href="{{ $l[1] }}" class="link-account {{ ($menu ?? '') === $l[0] ? 'active' : '' }}" @if (($menu ?? '') === $l[0]) aria-current="page" @endif>
                <i class="icon {{ $l[2] }}" aria-hidden="true"></i>
                <span class="text h6 fw-medium">{{ $l[3] }}</span>
            </a>
        @endforeach
    </div>
</nav>
<nav class="account-nav-mobile d-lg-none" aria-label="{{ __('Menu du compte') }}">
    @foreach ($accountLinks as $l)
        <a href="{{ $l[1] }}" class="tf-btn small {{ ($menu ?? '') === $l[0] ? 'animate-btn' : 'btn-stroke' }}" @if (($menu ?? '') === $l[0]) aria-current="page" @endif>{{ $l[3] }}</a>
    @endforeach
</nav>
