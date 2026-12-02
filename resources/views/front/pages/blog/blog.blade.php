@extends('front.layouts.master')
@section('title', seo_field('blog', 'title', __('Blog : conseils impression, découpe laser et gravure')))
@section('description', seo_field('blog', 'description', __('Conseils, tendances et inspirations autour de l’impression grand format, de la découpe laser CO2, de la CNC, de la gravure et de la décoration 3D personnalisée.')))
@section('keywords', $keywords ?? '')

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Blog'), null]];
    $readTime = fn ($html) => max(1, (int) ceil(str_word_count(strip_tags((string) $html)) / 200));
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'Blog',
        'name' => __('Blog Adjia Company'),
        'url' => route('blog'),
        'blogPost' => $blogs->getCollection()->map(fn ($b) => [
            '@type' => 'BlogPosting',
            'headline' => langConverter($b->en_Title, $b->fr_Title) ?: $b->en_Title,
            'url' => route('blog.details', $b->slug),
            'datePublished' => optional($b->created_at)->toIso8601String(),
            'image' => asset(BlogImage() . $b->Small_Image),
        ])->values(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('Le blog Adjia Company'), 'lead' => __('Conseils pratiques, inspirations et actualités autour de l’impression, de la découpe laser et de la personnalisation.')])

    <section class="section-blog flat-spacing">
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-8">
                    @if ($search !== '' || $active_tag !== '')
                        <p class="cl-text-2 mb-16" role="status">
                            {{ trans_choice('{0} Aucun article trouvé|{1} :count article trouvé|[2,*] :count articles trouvés', $blogs->total()) }}
                            @if ($search !== '') {{ __('pour « :q »', ['q' => $search]) }} @endif
                            @if ($active_tag !== '') {{ __('avec le mot-clé « :t »', ['t' => $active_tag]) }} @endif
                            · <a href="{{ route('blog') }}" class="link-underline link fw-medium">{{ __('Tout afficher') }}</a>
                        </p>
                    @endif
                    @if ($blogs->count())
                        <h2 class="visually-hidden">{{ __('Derniers articles') }}</h2>
                        <div class="tf-grid-layout sm-col-2">
                            @foreach ($blogs as $blog)
                                @php
                                    $bTitle = langConverter($blog->en_Title, $blog->fr_Title) ?: $blog->en_Title;
                                    $bExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(langConverter($blog->en_Description_Two, $blog->fr_Description_Two) ?: $blog->en_Description_Two))), 140);
                                @endphp
                                <article class="article-blog hover-img">
                                    <a href="{{ route('blog.details', $blog->slug) }}" class="blog-image img-style" title="{{ $bTitle }}">
                                        <x-front.img :path="BlogImage() . $blog->Small_Image" :alt="$bTitle" width="450" height="307" sizes="(min-width: 992px) 30vw, (min-width: 576px) 45vw, 100vw" :widths="[320, 480, 640]" />
                                    </a>
                                    <div class="blog-content">
                                        <p class="entry-date text-caption-01 fw-semibold cl-text-3">
                                            <time datetime="{{ $blog->created_at->toDateString() }}">{{ $blog->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
                                            · {{ $readTime(langConverter($blog->en_Description_Two, $blog->fr_Description_Two) ?: $blog->en_Description_Two) }} {{ __('min de lecture') }}
                                        </p>
                                        <h3 class="entry-title h5">
                                            <a href="{{ route('blog.details', $blog->slug) }}" class="link-underline link">{{ $bTitle }}</a>
                                        </h3>
                                        <p class="entry-desc cl-text-2">{{ $bExcerpt }}</p>
                                        <a href="{{ route('blog.details', $blog->slug) }}" class="link-underline link fw-medium" title="{{ $bTitle }}">{{ __('Lire l’article') }}</a>
                                    </div>
                                </article>
                            @endforeach
                            @if ($blogs->hasPages())
                                <div class="wd-full">{{ $blogs->links('vendor.pagination.amerce') }}</div>
                            @endif
                        </div>
                    @else
                        <p class="cl-text-2">{{ ($search !== '' || $active_tag !== '') ? __('Aucun article ne correspond à votre recherche.') : __('Aucun article pour le moment. Revenez bientôt !') }}</p>
                    @endif
                </div>

                <aside class="col-lg-4" aria-label="{{ __('Barre latérale du blog') }}">
                    <div class="blog-sidebar sidebar-content-wrap sticky-top">
                        <div class="sidebar-item">
                            <h2 class="sb-title h5" id="blog-search-title">{{ __('Rechercher') }}</h2>
                            <form action="{{ route('blog') }}" method="get" role="search" aria-labelledby="blog-search-title" class="blog-search">
                                <label for="blog-q" class="visually-hidden">{{ __('Rechercher un article') }}</label>
                                <input type="search" id="blog-q" name="q" value="{{ $search }}" maxlength="80" placeholder="{{ __('Rechercher un article') }}" autocomplete="off">
                                @if ($active_tag !== '')<input type="hidden" name="tag" value="{{ $active_tag }}">@endif
                                <button type="submit" aria-label="{{ __('Lancer la recherche') }}" title="{{ __('Lancer la recherche') }}"><i class="icon-MagnifyingGlass" aria-hidden="true"></i></button>
                            </form>
                        </div>
                        <div class="sidebar-item">
                            <h2 class="sb-title h5">{{ __('Nos services') }}</h2>
                            <ul class="sb-category">
                                <li><a href="{{ route('services') }}#impression">{{ __('Impression grand format, 3D et UV') }}</a></li>
                                <li><a href="{{ route('services') }}#impression-a-la-demande">{{ __('Impression à la demande') }}</a></li>
                                <li><a href="{{ route('services') }}#decoupe-laser-co2">{{ __('Découpe laser CO2') }}</a></li>
                                <li><a href="{{ route('services') }}#decoupe-cnc">{{ __('Découpe CNC') }}</a></li>
                                <li><a href="{{ route('services') }}#gravure-marquage">{{ __('Gravure et marquage') }}</a></li>
                            </ul>
                        </div>
                        @if ($recent_blogs->count())
                            <div class="sidebar-item">
                                <h2 class="sb-title h5">{{ __('Articles récents') }}</h2>
                                <ul class="sb-recent">
                                    @foreach ($recent_blogs as $rb)
                                        @php $rbTitle = langConverter($rb->en_Title, $rb->fr_Title) ?: $rb->en_Title; @endphp
                                        <li class="recent-item">
                                            <a href="{{ route('blog.details', $rb->slug) }}" class="image" title="{{ $rbTitle }}">
                                                <x-front.img :path="BlogImage() . $rb->Small_Image" :alt="$rbTitle" width="90" height="90" sizes="90px" :widths="[160]" />
                                            </a>
                                            <div class="meta">
                                                <p class="meta-date text-caption-01 cl-text-2">{{ $rb->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p>
                                                <a href="{{ route('blog.details', $rb->slug) }}" class="meta-name link-underline link fw-medium">{{ $rbTitle }}</a>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($all_tags->count())
                            <div class="sidebar-item">
                                <h2 class="sb-title h5">{{ __('Mots-clés') }}</h2>
                                <ul class="sb-tag">
                                    @foreach ($all_tags as $tag)
                                        <li><a href="{{ route('blog', ['tag' => $tag]) }}" class="text-caption-01" @if ($tag === $active_tag) aria-current="true" @endif title="{{ __('Articles avec le mot-clé :t', ['t' => $tag]) }}">{{ $tag }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="sidebar-item cs-cta">
                            <h2 class="sb-title h5">{{ __('Un projet en tête ?') }}</h2>
                            <p class="cl-text-2 mb-16">{{ __('Décrivez-nous votre besoin et recevez un devis personnalisé.') }}</p>
                            <a href="{{ route('contact.us') }}" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis') }}</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
