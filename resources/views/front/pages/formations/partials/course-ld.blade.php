{{-- JSON-LD Course pour une formation publiée. Var : $formation (sessions chargées). --}}
@php
    $instances = $formation->sessionsOuvertes()->map(fn ($s) => [
        '@type' => 'CourseInstance',
        'courseMode' => 'onsite',
        'startDate' => $s->date_debut->toDateString(),
        'location' => ['@type' => 'Place', 'name' => $formation->lieu ?: 'Atelier ADJIA', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Abomey-Calavi', 'addressCountry' => 'BJ']],
    ])->values()->all();
    $course = [
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $formation->titre,
        'description' => $formation->resume ?: $formation->titre,
        'url' => route('formations.show', $formation->slug),
        'inLanguage' => 'fr',
        'provider' => ['@id' => url('/') . '#organization'],
    ];
    if ($formation->prix) {
        $course['offers'] = ['@type' => 'Offer', 'price' => $formation->prix, 'priceCurrency' => 'XOF', 'availability' => 'https://schema.org/InStock', 'url' => route('formations.show', $formation->slug)];
    }
    if ($instances) {
        $course['hasCourseInstance'] = $instances;
    }
@endphp
<script type="application/ld+json">
{!! json_encode($course, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
