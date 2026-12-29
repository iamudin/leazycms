@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@include('cms::backend.posts.form-gaya')
@section('content')
    <form class="editorForm tnt pos frm" action="{{ URL::full() }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('cms::backend.posts.form-kepala')
        @include('cms::backend.layout.error')
        <div class="frm-badan">
            <div class="frm-utama">
                <div class="title-box-container" id="title-box-container">
                    @if($looping_data && $post->title)
                        <input type="hidden" name="title" value="{{ $post->title }}">
                        <span class="tnt-redup">{{ $module->datatable->data_title }}</span>
                        <h3 class="font-weight-bold mb-0" id="post-title-heading" data-segar>{{ $post->title }}</h3>
                        <p class="tnt-redup mt-2 mb-0" id="nama-terkunci"><i class="fa fa-lock" aria-hidden="true"></i> Nama tidak bisa diubah karena menu ini sudah berisi tautan dan template bisa mengenalinya dari nama itu. Untuk memindahkan letaknya, pakai <b>Posisi menu</b>.</p>
                    @else
                        <label class="soft-label" for="judul-menu">{{ $module->datatable->data_title }}</label>
                        <input id="judul-menu" name="title" type="text" value="{{ $post->title ?? '' }}" placeholder="Contoh: Header" class="form-control" aria-describedby="nama-petunjuk">
                        <p class="tnt-redup mt-2 mb-0" id="nama-petunjuk">Minimal 5 huruf. Periksa dulu namanya, karena langsung terkunci begitu tautan pertama ditambahkan.</p>
                    @endif
                </div>
                <div class="editor-card">
                @include('cms::backend.posts.list-menu')
                </div>

            </div>
            <div class="frm-samping">
                @include('cms::backend.posts.menu-posisi')
            </div>
        </div>
    </form>
    @push('scripts')
        <script src="{{asset('backend/js/jquery.nestable.js')}}"></script>
        @include('cms::backend.layout.js')
        @include('cms::backend.posts.form-simpan')
        @include('cms::backend.posts.posisi-nama-skrip')
        @include('cms::backend.posts.menu-posisi-skrip')
    @endpush
    @include('cms::backend.posts.menu-isian')
@endsection
