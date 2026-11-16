@php $js = asset('frontend/amerce/js'); @endphp
{{-- Bundle unique (Bootstrap, jQuery, Swiper, wow, main, adjia, a11y) : voir `npm run build:front`. --}}
<script src="{{ $js }}/front.min.js?v={{ filemtime(public_path('frontend/amerce/js/front.min.js')) }}"></script>
<script src="{{ $js }}/plugin/sweetalert2.all.min.js" defer></script>

<script>
    // Messages flash Laravel -> toasts SweetAlert2 (chargé en defer : exécution après son initialisation)
    document.addEventListener('DOMContentLoaded', function () {
        var flash = [];
        @foreach (['success', 'error', 'info', 'warning'] as $type)
            @if (Session::has($type))
                flash.push([@json($type), @json(session($type))]);
            @endif
        @endforeach
        @if (isset($errors) && $errors->any())
            @foreach ($errors->all() as $error)
                flash.push(['error', @json($error)]);
            @endforeach
        @endif
        flash.forEach(function (f) { window.AdjiaToast && window.AdjiaToast(f[0], f[1]); });
    });
</script>
