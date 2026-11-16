@php $amerceJs = asset('frontend/amerce/js'); @endphp
<script src="{{ $amerceJs }}/plugin/bootstrap.min.js"></script>
<script src="{{ $amerceJs }}/plugin/jquery.min.js"></script>
<script src="{{ $amerceJs }}/plugin/swiper-bundle.min.js"></script>
<script src="{{ $amerceJs }}/plugin/bootstrap-select.min.js"></script>
<script src="{{ $amerceJs }}/plugin/infinityslide.js"></script>
<script src="{{ $amerceJs }}/plugin/count-down.js"></script>
<script src="{{ $amerceJs }}/plugin/wow.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="{{ $amerceJs }}/carousel.js"></script>
<script src="{{ $amerceJs }}/main.js"></script>
<script src="{{ $amerceJs }}/adjia.js"></script>

<script>
    // Messages flash Laravel -> toasts SweetAlert2
    (function () {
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
    })();
</script>
