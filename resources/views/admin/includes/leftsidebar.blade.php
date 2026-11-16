@php
    $adminMenu = app(\App\Support\Admin\Menu::class)->build(auth()->user(), request());
@endphp
<div class="adm-sidebar-backdrop" data-adm-close></div>
<aside id="adm-sidebar" class="adm-sidebar" aria-label="Navigation de l’administration">
    <div class="adm-sidebar__brand">
        <a href="{{ route('admin.dashboard') }}" aria-label="ADJIA Company, tableau de bord">
            <img src="{{ asset(IMG_LOGO_PATH . $allsettings['footer_logo']) }}" alt="">
        </a>
        <button type="button" class="adm-sidebar__close" data-adm-close aria-label="Fermer le menu"><i class="fas fa-xmark" aria-hidden="true"></i></button>
    </div>
    <div class="adm-sidebar__search" role="search">
        <label class="adm-sr-only" for="adm-menu-search">Rechercher dans le menu</label>
        <input type="search" id="adm-menu-search" placeholder="Rechercher dans le menu" autocomplete="off" aria-controls="adm-menu">
    </div>
    <nav class="adm-sidebar__nav">
        <ul id="adm-menu" class="adm-menu">
            @foreach ($adminMenu as $group)
                @if (isset($group['items']))
                    @php $gid = 'adm-group-' . $group['id']; @endphp
                    <li data-adm-group>
                        <button type="button" class="adm-menu__toggle {{ $group['active'] ? 'is-active' : '' }}" aria-expanded="{{ $group['active'] ? 'true' : 'false' }}" aria-controls="{{ $gid }}">
                            <i class="fas {{ $group['icon'] }} adm-menu__icon" aria-hidden="true"></i>
                            <span class="adm-menu__label">{{ $group['label'] }}</span>
                            @if (! empty($group['badge_count']))<span class="adm-menu__badge">{{ $group['badge_count'] }}<span class="adm-sr-only"> alerte(s)</span></span>@endif
                            <i class="fas fa-chevron-down adm-menu__caret" aria-hidden="true"></i>
                        </button>
                        <ul id="{{ $gid }}" class="adm-menu__sub" @unless ($group['active']) hidden @endunless>
                            @foreach ($group['items'] as $item)
                                <li>
                                    <a class="adm-menu__link" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}@if (! empty($item['badge_count']))<span class="adm-menu__badge">{{ $item['badge_count'] }}<span class="adm-sr-only"> alerte(s)</span></span>@endif</a>
                                    @if (! empty($item['children']) && $item['active'])
                                        <ul class="adm-menu__sub">
                                            @foreach ($item['children'] as $child)
                                                <li><a class="adm-menu__link" href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li>
                        <a class="adm-menu__link" href="{{ $group['url'] }}" @if ($group['active']) aria-current="page" @endif>
                            <i class="fas {{ $group['icon'] }} adm-menu__icon" aria-hidden="true"></i>
                            <span class="adm-menu__label">{{ $group['label'] }}</span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
        <p class="adm-menu__empty" id="adm-menu-empty" hidden>Aucune entrée ne correspond à votre recherche.</p>
    </nav>
</aside>
