<!DOCTYPE html>
<html lang="fr">
@include('admin.includes.head')

<body class="adm">
    <a class="adm-skip" href="#contenu">Aller au contenu</a>
    <div class="adm-shell">
        @include('admin.includes.leftsidebar')
        <div class="adm-main">
            @include('admin.includes.header')
            <main id="contenu" class="adm-content" tabindex="-1">
                <div class="container-fluid">
                    @yield('content')
                </div>
            </main>
            @include('admin.includes.footer')
        </div>
    </div>
    @include('admin.includes.logout_modal')
    @include('admin.includes.script')
</body>

</html>
