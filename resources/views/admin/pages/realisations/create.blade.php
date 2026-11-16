@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'realisations'])
@section('title', $title)
@section('content')
    @include('admin.pages.realisations._entete', ['titre' => 'Nouvelle réalisation'])
    <form method="post" action="{{ route('admin.realisations.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.pages.realisations._form')
    </form>
@endsection
