@extends('front.layouts.master')
@php
    $pTitle = langConverter($page->en_title, $page->fr_title) ?: $page->en_title;
    $pBody = langConverter($page->en_description, $page->fr_description) ?: $page->en_description;
    $crumbs = [[__('Accueil'), route('front')], [$pTitle, null]];
    $pDesc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($pBody))), 160, '');
@endphp
@section('title', $pTitle)
@section('description', $pDesc ?: $pTitle)
@section('keywords', $keywords ?? '')
@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush
@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => $pTitle])
    <section class="flat-spacing">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="legal-content">
                        @include('front.pages.partials.heading_shift')
                        {!! adjia_shift_headings($pBody) !!}
                        <p class="mt-4"><a href="{{ route('contact.us') }}" class="link-underline link">{{ __('Une question ? Contactez-nous') }}</a>
                            · <a href="{{ route('services') }}" class="link-underline link">{{ __('Nos services') }}</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
