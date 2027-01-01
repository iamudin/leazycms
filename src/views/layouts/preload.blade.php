@php $pl = \Leazycms\Web\Support\Preloader::halaman(request()); @endphp
@if($pl->efek !== '')
@include('cms::layouts.preload.gaya', ['pakai' => [$pl->efek]])
<noscript><style>#page-preloader { display: none; }</style></noscript>
<div id="page-preloader" class="pl-layar {{ $pl->efek === 'top_bar' ? 'pl-atas' : '' }}" style="{{ $pl->gaya() }}">
@include('cms::layouts.preload.isi', ['efek' => $pl->efek, 'ikon' => $pl::ikon(), 'logo' => in_array($pl->efek, ['logo_isi', 'tirai'], true) ? $pl->logo() : '', 'nama' => $pl::nama()])
</div>
@include('cms::layouts.preload.skrip')
<script>
(function () {
    var el = document.getElementById('page-preloader');
    if (!el) return;
    var selesai = LzMuat(el);
    if (document.readyState === 'complete') selesai(); else window.addEventListener('load', selesai);
    /* Berkas yang macet tidak boleh menahan halaman */
    setTimeout(selesai, 3500);
})();
</script>
@endif
