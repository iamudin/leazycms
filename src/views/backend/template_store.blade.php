@extends('cms::backend.layout.app', ['title' => 'Toko Template'])

@section('content')
    @include('cms::backend.store.catalog', ['kind' => 'template'])
@endsection
