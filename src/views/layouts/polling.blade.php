{{-- Halaman satu polling, supaya bisa dipasang di menu atau dibagikan lewat WhatsApp --}}
@extends('cms::layouts.layout')
@section('content')
@include('cms::layouts.interaksi.gaya')
<main style="display:block;min-height:60vh;padding:clamp(110px,18vh,170px) 0 60px">
    @include('cms::layouts.interaksi.polling', ['polling' => [['kunci' => $polling->keyword, 'isi' => $isi]]])
</main>
@endsection
