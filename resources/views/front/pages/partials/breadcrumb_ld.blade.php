@php
    $ldItems = [];
    foreach ($crumbs as $i => $crumb) {
        $ldItems[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $crumb[0],
            'item' => $crumb[1] ?? url()->current(),
        ];
    }
@endphp
<script type="application/ld+json">
{!! json_encode(['@' . 'context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ldItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
