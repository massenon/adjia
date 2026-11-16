@extends('admin.master', ['menu' => 'contenu', 'submenu' => 'formations'])
@section('title', $title)
@section('content')
    @include('admin.pages.formations._entete', ['titre' => 'Nouvelle formation'])
    <form method="post" action="{{ route('admin.formations.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.pages.formations._form')
    </form>
@endsection
