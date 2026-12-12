@extends('cms::backend.layout.app', ['title' => 'Detail Template: ' . $template['name']])

@section('content')
    @include('cms::backend.store.detail', ['kind' => 'template'])
@endsection
