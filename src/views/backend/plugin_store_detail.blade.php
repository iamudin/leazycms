@extends('cms::backend.layout.app', ['title' => 'Detail Plugin: ' . $template['name']])

@section('content')
    @include('cms::backend.store.detail', ['kind' => 'plugin'])
@endsection
