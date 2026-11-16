<header class="adm-topbar">
    <button type="button" class="adm-iconbtn adm-toggle" data-adm-open aria-controls="adm-sidebar" aria-expanded="false" aria-label="Ouvrir le menu">
        <i class="fas fa-bars" aria-hidden="true"></i>
    </button>
    <a href="{{ route('front') }}" target="_blank" rel="noopener" class="tf-btn btn-stroke">
        <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Voir le site
        <span class="adm-sr-only">(s’ouvre dans un nouvel onglet)</span>
    </a>
    <div class="adm-topbar__spacer"></div>
    <div class="dropdown">
        <button type="button" class="adm-user" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte">
            <img class="adm-avatar" src="{{ !is_null(Auth::user()->image) ? asset(AdminProfilePicture() . Auth::user()->image) : Avatar::create(Auth::user()->name)->toBase64() }}" alt="">
            <span>{{ Auth::user()->name }}</span>
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('admin.profile') }}"><i class="fas fa-user" aria-hidden="true"></i> {{ __('Profile') }}</a></li>
            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> {{ __('Logout') }}</button></li>
        </ul>
    </div>
</header>
