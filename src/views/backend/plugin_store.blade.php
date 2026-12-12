@extends('cms::backend.layout.app', ['title' => 'Toko Plugin'])

@section('content')
    @include('cms::backend.store.catalog', ['kind' => 'plugin'])
@endsection
