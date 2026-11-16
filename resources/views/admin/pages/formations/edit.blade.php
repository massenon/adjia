@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'formations'])
@section('title', $title)
@section('content')
    @include('admin.pages.formations._entete', ['titre' => 'Modifier : ' . $formation->titre])
    <form method="post" action="{{ route('admin.formations.update', $formation) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.pages.formations._form')
    </form>
@endsection
