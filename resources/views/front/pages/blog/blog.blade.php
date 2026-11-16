@extends('front.layouts.master')
@section('title', seo_field('blog', 'title', __('Blog : conseils impression, découpe laser et gravure')))
@section('description', seo_field('blog', 'description', __('Conseils, tendances et inspirations autour de l’impression grand format, de la découpe laser CO2, de la CNC, de la gravure et de la décoration 3D personnalisée.')))
@section('keywords', $keywords ?? '')

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Blog'), null]];
    $allTags = $blogs->getCollection()->pluck('tags')->flatten()->pluck('Tag')->flatten()->filter()->unique()->take(12);
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Blog',
        'name' => __('Blog Adjia Company'),
        'url' => route('blog'),
        'blogPost' => $blogs->getCollection()->map(fn ($b) => [
            '@type' => 'BlogPosting',
            'headline' => langConverter($b->en_Title, $b->fr_Title) ?: $b->en_Title,
            'url' => route('blog.details', $b->id),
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
                    @if ($blogs->count())
                        <h2 class="visually-hidden">{{ __('Derniers articles') }}</h2>
                        <div class="tf-grid-layout sm-col-2">
                            @foreach ($blogs as $blog)
                                @php
                                    $bTitle = langConverter($blog->en_Title, $blog->fr_Title) ?: $blog->en_Title;
                                    $bExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(langConverter($blog->en_Description_Two, $blog->fr_Description_Two) ?: $blog->en_Description_Two))), 140);
                                @endphp
                                <article class="article-blog hover-img">
                                    <a href="{{ route('blog.details', $blog->id) }}" class="blog-image img-style" title="{{ $bTitle }}">
                                        <img loading="lazy" width="450" height="307" src="{{ asset(BlogImage() . $blog->Small_Image) }}"
                                            alt="{{ $bTitle }}" title="{{ $bTitle }}">
                                    </a>
                                    <div class="blog-content">
                                        <p class="entry-date text-caption-01 fw-semibold cl-text-3">
                                            <time datetime="{{ $blog->created_at->toDateString() }}">{{ $blog->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
                                        </p>
                                        <h3 class="entry-title h5">
                                            <a href="{{ route('blog.details', $blog->id) }}" class="link-underline link">{{ $bTitle }}</a>
                                        </h3>
                                        <p class="entry-desc cl-text-2">{{ $bExcerpt }}</p>
                                        <a href="{{ route('blog.details', $blog->id) }}" class="link-underline link fw-medium" title="{{ $bTitle }}">{{ __('Lire l’article') }}</a>
                                    </div>
                                </article>
                            @endforeach
                            @if ($blogs->hasPages())
                                <div class="wd-full">{{ $blogs->links('vendor.pagination.amerce') }}</div>
                            @endif
                        </div>
                    @else
                        <p class="cl-text-2">{{ __('Aucun article pour le moment. Revenez bientôt !') }}</p>
                    @endif
                </div>

                <aside class="col-lg-4" aria-label="{{ __('Barre latérale du blog') }}">
                    <div class="blog-sidebar sidebar-content-wrap sticky-top">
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
                                            <a href="{{ route('blog.details', $rb->id) }}" class="image" title="{{ $rbTitle }}">
                                                <img loading="lazy" width="90" height="90" src="{{ asset(BlogImage() . $rb->Small_Image) }}" alt="{{ $rbTitle }}" title="{{ $rbTitle }}">
                                            </a>
                                            <div class="meta">
                                                <p class="meta-date text-caption-01 cl-text-2">{{ $rb->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p>
                                                <a href="{{ route('blog.details', $rb->id) }}" class="meta-name link-underline link fw-medium">{{ $rbTitle }}</a>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($allTags->count())
                            <div class="sidebar-item">
                                <h2 class="sb-title h5">{{ __('Mots-clés') }}</h2>
                                <ul class="sb-tag">
                                    @foreach ($allTags as $tag)
                                        <li><span class="text-caption-01">{{ $tag }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="sidebar-item cs-cta">
                            <h2 class="sb-title h5">{{ __('Un projet en tête ?') }}</h2>
                            <p class="cl-text-2 mb-16">{{ __('Décrivez-nous votre besoin et recevez un devis personnalisé.') }}</p>
                            <a href="{{ route('contact.us') }}" class="tf-btn animate-btn">{{ __('Demander un devis') }}</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
