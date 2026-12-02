@extends('front.layouts.master')
@php
    $bTitle = langConverter($blog->en_Title, $blog->fr_Title) ?: $blog->en_Title;
    $bIntro = trim(preg_replace('/\s+/', ' ', strip_tags(langConverter($blog->en_Description_One, $blog->fr_Description_One) ?: $blog->en_Description_One)));
    $bBodyHtml = langConverter($blog->en_Description_Two, $blog->fr_Description_Two) ?: $blog->en_Description_Two;
    $bPlain = trim(preg_replace('/\s+/', ' ', strip_tags($bBodyHtml)));
    $bDesc = \Illuminate\Support\Str::limit($bIntro ?: $bPlain, 160, '');
    $bImage = asset(BlogImage() . $blog->Big_Image);
    $bAuthor = optional($blog->author)->name ?: ($allsettings['app_title'] ?? config('app.name'));
    $bWords = str_word_count($bPlain);
    $bRead = max(1, (int) ceil($bWords / 200));
    $bDate = $blog->created_at->locale(app()->getLocale())->translatedFormat('j F Y');
    $bTags = $blog->tags->pluck('Tag')->flatten()->filter()->unique()->values();
    $crumbs = [[__('Accueil'), route('front')], [__('Blog'), route('blog')], [\Illuminate\Support\Str::limit($bTitle, 60), null]];
    $shareUrl = urlencode(route('blog.details', $blog->slug));
@endphp
@section('title', $bTitle)
@section('description', $bDesc)
@section('keywords', $keywords ?? '')
@section('og_type', 'article')
@section('og_image', $bImage)
@section('canonical', route('blog.details', $blog->slug))

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'Article',
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => route('blog.details', $blog->slug)],
        'headline' => \Illuminate\Support\Str::limit($bTitle, 110, ''),
        'description' => $bDesc,
        'image' => [$bImage],
        'datePublished' => $blog->created_at->toIso8601String(),
        'dateModified' => ($blog->updated_at ?? $blog->created_at)->toIso8601String(),
        'inLanguage' => app()->getLocale() == 'en' ? 'en' : 'fr-FR',
        'author' => ['@type' => 'Person', 'name' => $bAuthor],
        'publisher' => ['@id' => url('/') . '#organization'],
        'wordCount' => $bWords,
        'commentCount' => $comment,
        'keywords' => $bTags->implode(', ') ?: null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    <div class="section-page-title-single flat-spacing-3">
        <div class="container">
            <div class="main-page-title">
                <nav class="breadcrumbs" aria-label="{{ __('Fil d’Ariane') }}">
                    <a href="{{ route('front') }}" class="text-caption-01 cl-text-3 link">{{ __('Accueil') }}</a>
                    <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                    <a href="{{ route('blog') }}" class="text-caption-01 cl-text-3 link">{{ __('Blog') }}</a>
                    <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                    <p class="text-caption-01" aria-current="page">{{ \Illuminate\Support\Str::limit($bTitle, 60) }}</p>
                </nav>
                <div class="nav-post-list">
                    @if ($previous_blog)
                        <a href="{{ route('blog.details', $previous_blog->slug) }}" class="link nav-post-item nav-post-prev" title="{{ __('Article précédent') }}" aria-label="{{ __('Article précédent') }}">
                            <i class="icon icon-CaretLeft" aria-hidden="true"></i>
                        </a>
                    @endif
                    <a href="{{ route('blog') }}" class="link nav-all-post nav-post-link" title="{{ __('Tous les articles') }}" aria-label="{{ __('Tous les articles') }}">
                        <i class="icon icon-SquaresFour" aria-hidden="true"></i>
                    </a>
                    @if ($next_blog)
                        <a href="{{ route('blog.details', $next_blog->slug) }}" class="link nav-post-item nav-post-next" title="{{ __('Article suivant') }}" aria-label="{{ __('Article suivant') }}">
                            <i class="icon icon-CaretRightThin" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <article class="section-blog-single">
        <div class="main-blog-single">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="blog-image">
                            <x-front.img :path="BlogImage() . $blog->Big_Image" :alt="$bTitle" width="1410" height="600" sizes="(min-width: 1440px) 1410px, 100vw" :widths="[640, 960, 1280]" :priority="true" />
                        </div>
                    </div>
                    <div class="col-lg-8 mx-auto">
                        <div class="blog-content">
                            <header class="blog-heading">
                                @if ($bTags->count())
                                    <div class="entry-tag fw-medium">{{ $bTags->first() }}</div>
                                @endif
                                <h1 class="entry-title h3">{{ $bTitle }}</h1>
                                <div class="entry-meta">
                                    <div class="meta-item meta-date">
                                        <i class="icon icon-CalendarBlank" aria-hidden="true"></i>
                                        <time class="text-body-1" datetime="{{ $blog->created_at->toDateString() }}">{{ $bDate }}</time>
                                    </div>
                                    <div class="br-line type-vertical"></div>
                                    <div class="meta-item meta-author">
                                        <i class="icon icon-User" aria-hidden="true"></i>
                                        <span class="text-body-1">{{ __('par') }} {{ $bAuthor }}</span>
                                    </div>
                                    <div class="br-line type-vertical"></div>
                                    <div class="meta-item meta-read">
                                        <i class="icon icon-HourglassMedium" aria-hidden="true"></i>
                                        <span class="text-body-1">{{ $bRead }} {{ __('min de lecture') }}</span>
                                    </div>
                                </div>
                            </header>

                            @if ($bIntro)
                                <p class="text-body-1 fw-medium blog-lead">{{ $bIntro }}</p>
                            @endif
                            <div class="blog-body">@include('front.pages.partials.heading_shift'){!! adjia_shift_headings(clean($bBodyHtml)) !!}</div>

                            <div class="blog-cta cs-cta">
                                <h2 class="h5 mb-8">{{ __('Un projet similaire ?') }}</h2>
                                <p class="cl-text-2 mb-16">{{ __('Découvrez nos services d’impression, de découpe laser et de gravure, ou demandez directement un devis.') }}</p>
                                <a href="{{ route('contact.us') }}" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis') }}</a>
                                <a href="{{ route('services') }}" class="tf-btn btn-stroke">{{ __('Nos services') }}</a>
                                <a href="{{ route('all.product') }}" class="tf-btn btn-stroke">{{ __('Nos produits') }}</a>
                            </div>

                            <div class="blog-tags-share">
                                @if ($bTags->count())
                                    <div class="tags-right d-flex align-items-center flex-wrap gap-8">
                                        <p>{{ __('Mots-clés :') }}</p>
                                        @foreach ($bTags as $tag)
                                            <span class="tag-item text-caption-01">{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="social-left">
                                    <p>{{ __('Partager cet article :') }}</p>
                                    <ul class="tf-social-icon-2">
                                        <li><a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" title="{{ __('Partager sur Facebook') }}" aria-label="{{ __('Partager sur Facebook') }}"><i class="icon icon-FacebookLogo" aria-hidden="true"></i></a></li>
                                        <li><a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ urlencode($bTitle) }}" target="_blank" rel="noopener" title="{{ __('Partager sur X') }}" aria-label="{{ __('Partager sur X') }}"><i class="icon icon-XLogo" aria-hidden="true"></i></a></li>
                                        <li><a href="https://wa.me/?text={{ urlencode($bTitle . ' ' . route('blog.details', $blog->slug)) }}" target="_blank" rel="noopener" title="{{ __('Partager sur WhatsApp') }}" aria-label="{{ __('Partager sur WhatsApp') }}"><i class="icon icon-ShareNetwork" aria-hidden="true"></i></a></li>
                                    </ul>
                                </div>
                            </div>

                            @if ($previous_blog || $next_blog)
                                <nav class="group-direc" aria-label="{{ __('Articles voisins') }}">
                                    @if ($previous_blog)
                                        <a href="{{ route('blog.details', $previous_blog->slug) }}" class="btn-direc prev link">
                                            <p class="fw-semibold text-decoration-underline">{{ __('Précédent') }}</p>
                                            <p class="name-post h6 fw-medium">{{ langConverter($previous_blog->en_Title, $previous_blog->fr_Title) ?: $previous_blog->en_Title }}</p>
                                        </a>
                                    @endif
                                    @if ($previous_blog && $next_blog)<span class="br-line type-vertical"></span>@endif
                                    @if ($next_blog)
                                        <a href="{{ route('blog.details', $next_blog->slug) }}" class="btn-direc next link">
                                            <p class="fw-semibold text-decoration-underline">{{ __('Suivant') }}</p>
                                            <p class="name-post h6 fw-medium">{{ langConverter($next_blog->en_Title, $next_blog->fr_Title) ?: $next_blog->en_Title }}</p>
                                        </a>
                                    @endif
                                </nav>
                            @endif
                        </div>

                        <section class="wg-comment" id="comments" aria-labelledby="comments-title">
                            <h2 class="h4 title" id="comments-title">{{ $comment }} {{ $comment > 1 ? __('commentaires') : __('commentaire') }}</h2>
                            <div class="comment-list">
                                @forelse ($blog->comments as $c)
                                    <div class="box-comment" id="comment-{{ $c->id }}">
                                        <div class="comment_info">
                                            <div class="info_image"><span class="avatar-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->Name ?: '?', 0, 1)) }}</span></div>
                                            <div class="info_author">
                                                <h3 class="author__name h6">{{ $c->Name }}</h3>
                                                <p class="author_date text-caption-01 cl-text-3"><time datetime="{{ $c->created_at->toDateString() }}">{{ $c->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time></p>
                                            </div>
                                        </div>
                                        <p class="comment_text text-body-1">{{ $c->Comment }}</p>
                                        <button type="button" class="reply-btn link-underline link fw-medium ReplyComment" data-comment="{{ $c->id }}" data-author="{{ $c->Name }}">{{ __('Répondre') }}</button>
                                        @foreach ($c->replies as $reply)
                                            <div class="comment_reply">
                                                <div class="comment_info">
                                                    <div class="info_image"><span class="avatar-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($reply->Name ?: '?', 0, 1)) }}</span></div>
                                                    <div class="info_author">
                                                        <h3 class="author__name h6">{{ $reply->Name }}</h3>
                                                        <p class="author_date text-caption-01 cl-text-3"><time datetime="{{ $reply->created_at->toDateString() }}">{{ $reply->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time></p>
                                                    </div>
                                                </div>
                                                <p class="comment_text text-body-1">{{ $reply->Comment }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @empty
                                    <p class="cl-text-2">{{ __('Soyez le premier à commenter cet article.') }}</p>
                                @endforelse
                            </div>
                        </section>

                        <section class="wg-leave-comment" id="write_reply" aria-labelledby="leave-title">
                            <h2 class="h4 title" id="leave-title">{{ __('Laisser un commentaire') }}</h2>
                            <p class="reply-to cl-text-2" id="reply-to" hidden>
                                <span id="reply-to-text"></span>
                                <button type="button" class="link-underline link" id="reply-cancel">{{ __('Annuler') }}</button>
                            </p>
                            <form class="form-leave-comment" action="{{ route('user.blog.comment') }}" method="post" novalidate>
                                @csrf
                                <div class="form-content">
                                    @if (Auth::check())
                                        <input type="hidden" name="user_id" value="{{ Auth::id() }}">
                                    @else
                                        <div class="tf-grid-layout sm-col-2">
                                            <fieldset class="tf-field">
                                                <label for="cm-name" class="tf-lable fw-medium">{{ __('Nom') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                                <input type="text" id="cm-name" name="name" value="{{ old('name') }}" autocomplete="name" required
                                                    @error('name') aria-invalid="true" aria-describedby="err-cm-name" @enderror>
                                                @error('name')<p class="field-error" id="err-cm-name" role="alert">{{ $message }}</p>@enderror
                                            </fieldset>
                                            <fieldset class="tf-field">
                                                <label for="cm-email" class="tf-lable fw-medium">{{ __('E-mail (non publié)') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                                <input type="email" id="cm-email" name="email" value="{{ old('email') }}" autocomplete="email" required
                                                    @error('email') aria-invalid="true" aria-describedby="err-cm-email" @enderror>
                                                @error('email')<p class="field-error" id="err-cm-email" role="alert">{{ $message }}</p>@enderror
                                            </fieldset>
                                        </div>
                                    @endif
                                    <fieldset class="tf-field">
                                        <label for="comment" class="tf-lable fw-medium">{{ __('Votre commentaire') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                        <textarea id="comment" name="comment" rows="4" required
                                            @error('comment') aria-invalid="true" aria-describedby="err-cm-comment" @enderror>{{ old('comment') }}</textarea>
                                        @error('comment')<p class="field-error" id="err-cm-comment" role="alert">{{ $message }}</p>@enderror
                                    </fieldset>
                                    <input type="hidden" name="blog_id" value="{{ $blog->id }}">
                                    <input type="hidden" name="comment_id" id="comment_id" value="">
                                </div>
                                <button type="submit" class="tf-btn animate-btn"><span class="btn-text">{{ __('Publier le commentaire') }}</span></button>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </article>

    @if ($related_blogs->count())
        <section class="section-related flat-spacing" aria-labelledby="related-title">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="related-title">{{ __('À lire aussi') }}</h2>
                </div>
                <div class="tf-grid-layout sm-col-2 lg-col-3 md-col-3">
                    @foreach ($related_blogs as $rb)
                        @php $rbTitle = langConverter($rb->en_Title, $rb->fr_Title) ?: $rb->en_Title; @endphp
                        <article class="article-blog hover-img">
                            <a href="{{ route('blog.details', $rb->slug) }}" class="blog-image img-style" title="{{ $rbTitle }}">
                                <x-front.img :path="BlogImage() . $rb->Small_Image" :alt="$rbTitle" width="450" height="307" sizes="(min-width: 992px) 30vw, 100vw" :widths="[320, 480, 640]" />
                            </a>
                            <div class="blog-content">
                                <p class="entry-date text-caption-01 fw-semibold cl-text-3">{{ $rb->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p>
                                <h3 class="entry-title h5"><a href="{{ route('blog.details', $rb->slug) }}" class="link-underline link">{{ $rbTitle }}</a></h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    <section class="flat-spacing pt-0" aria-labelledby="blog-cats">
        <div class="container">
            <h2 class="h4 mb-16" id="blog-cats">{{ __('Découvrez nos créations') }}</h2>
            <x-front.popular-categories :limit="6" variant="tags" />
        </div>
    </section>
@endsection

@push('post_script')
    <script>
        (function () {
            var field = document.getElementById('comment_id');
            var box = document.getElementById('reply-to');
            var txt = document.getElementById('reply-to-text');
            var area = document.getElementById('comment');
            function reset() { field.value = ''; box.hidden = true; }
            document.querySelectorAll('.ReplyComment').forEach(function (b) {
                b.addEventListener('click', function () {
                    field.value = b.getAttribute('data-comment');
                    txt.textContent = @json(__('Réponse à')) + ' ' + b.getAttribute('data-author') + ' · ';
                    box.hidden = false;
                    document.getElementById('write_reply').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    setTimeout(function () { area.focus({ preventScroll: true }); }, 400);
                });
            });
            document.getElementById('reply-cancel').addEventListener('click', reset);
            @if ($errors->any())
                var f = document.getElementById('write_reply'); if (f) { f.scrollIntoView(); }
            @endif
        })();
    </script>
@endpush
