@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'realisations'])
@section('title', $title)
@section('content')
    @include('admin.pages.realisations._entete', ['titre' => 'Modifier : ' . $realisation->titre])
    <form method="post" action="{{ route('admin.realisations.update', $realisation) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.pages.realisations._form')
    </form>
@endsection
