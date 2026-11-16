<script src="{{ asset('admin/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('admin/js/popper.min.js') }}"></script>
<script src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('backend/vendor/summernote/summernote-bs4.min.js') }}"></script>
<script src="{{ asset('backend/js/admin/summernote-init.js') }}"></script>
<script src="{{ asset('admin/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('backend/js/admin/datatables-fr.js') }}"></script>
<script src="{{ asset('admin/js/custom/data-table-page.js') }}"></script>
<script src="{{ asset('backend/vendor/select2/js/select2.min.js') }}"></script>
<script src="{{ asset('admin/js/metisMenu.min.js') }}"></script>
<script src="{{ asset('admin/js/image-preview.js') }}"></script>
<script src="{{ asset('admin/js/main.js') }}"></script>
<script src="{{ asset('admin/js/custom.js') }}"></script>
<script src="{{ asset('admin/js/summernote-lite.min.js') }}"></script>
<script src="{{ asset('backend/vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

{{-- Messages flash (succès, erreur, information, avertissement, erreurs de validation) lus par adjia-admin.js --}}
@php
    $admFlash = [
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('info'),
        'warning' => session('warning'),
        'errors' => $errors->all(),
    ];
@endphp
<script type="application/json" id="adm-flash">@json($admFlash)</script>
<script src="{{ asset('backend/js/admin/adjia-admin.js') }}"></script>

@stack('post_scripts')
