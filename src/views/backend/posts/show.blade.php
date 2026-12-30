@extends('cms::backend.layout.app', ['title' => ($pratinjau ? 'Pratinjau ' : 'Lihat ') . $module->title])

@include('cms::backend.posts.form-gaya')
@push('styles')
<style>
    .lht .frm-samping .tnt-kotak, .lht-isi { padding: 18px; margin-bottom: 14px; }
    .lht h2 { margin: 0 0 14px; font-size: 16px; font-weight: 700; } .lht-isi h2:not(:first-child) { margin-top: 26px; padding-top: 20px; border-top: 1px solid #eef2f6; }
    .lht-judul { margin: 0; font-size: 21px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; }
    .lht dl { display: grid; gap: 14px; margin: 0; } .lht dt { color: var(--tnt-redup); font-size: 13px; font-weight: 400; } .lht dd { margin: 2px 0 0; font-size: 14px; overflow-wrap: anywhere; white-space: pre-line; }
    .lht-isi dl { grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 18px 24px; } .lht-isi dl > .panjang { grid-column: 1 / -1; }
    .lht dd img { display: block; max-width: 220px; max-height: 160px; margin-top: 4px; border: 1px solid var(--tnt-garis); border-radius: 8px; object-fit: contain; }
    .lht-gambar { display: block; width: 100%; border: 1px solid var(--tnt-garis); border-radius: 10px; }
    .lht-kosong { color: #64748b; }
    .lht-naskah { display: block; width: 100%; min-height: 60px; border: 0; }
    .lht-tabel { overflow-x: auto; } .lht-tabel table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .lht-tabel th { padding: 10px 12px; background: #f8fafc; color: var(--tnt-redup); font-size: 13px; font-weight: 600; text-align: left; white-space: nowrap; } .lht-tabel td { padding: 10px 12px; border-top: 1px solid #eef2f6; vertical-align: top; overflow-wrap: anywhere; min-width: 110px; } .lht-tabel td img { max-width: 90px; max-height: 60px; border-radius: 6px; }
    .lht .prv + .lht-isi { margin-top: 14px; }
    .lht [hidden] { display: none !important; }
</style>
@endpush
@section('content')
@php
    // Modul yang tampil di website: tab isian hanya bila ada yang terisi
    $adaIsian = $berulang['baris'] || ($pratinjau ? collect($isian)->pluck('isi')->flatten(1)->contains(fn ($i) => $i['jenis'] !== 'kosong') : $isian);
    $waktu = fn ($t) => $t?->locale('id')->translatedFormat('j F Y, H:i');
    // [judul, isi, tautan]
    $keterangan = array_filter([
        [$pratinjau ? 'Ditulis oleh' : 'Dibuat oleh', $post->user?->name],
        ['Tanggal', $waktu($post->created_at)],
        [is_string($module->form->post_parent[0] ?? null) ? $module->form->post_parent[0] : 'Induk', $post->parent?->title],
        ['Kategori', $module->form->category ? ($post->category?->name ?? 'Belum dipilih') : null],
        ['Tag', $post->tags->pluck('name')->implode(', ')],
        ['Website', config('modules.multisite_enabled') && is_main_domain() ? $post->tenant_domain : null],
        ['Dibaca', $pratinjau && $post->status === 'publish' ? number_format((int) $post->visited, 0, ',', '.') . ' kali' : null],
        ['Deskripsi di mesin pencari', $pratinjau ? $post->description : null],
        ['Kata kunci', $pratinjau ? $post->keyword : null],
        ['Keterangan gambar', $module->form->thumbnail ? $post->media_description : null],
    ], fn ($k) => filled($k[1]));
@endphp
<div class="tnt pos frm lht">
    @include('cms::backend.posts.form-kepala', ['lihat' => true, 'adaPratinjau' => (bool) $pratinjau])
    @include('cms::backend.layout.error')
    <div class="frm-badan">
        <div class="frm-utama">
            @if($pratinjau) @include('cms::backend.posts.pratinjau', ['penuh' => false, 'tab' => (bool) $adaIsian]) @endif
            @if(!$pratinjau || $adaIsian)
            <div class="tnt-kotak lht-isi" data-isi="data" @if($pratinjau) hidden @endif>
                @unless($pratinjau)
                    <p class="lht-judul">{{ $post->title ?: 'Tanpa judul' }}</p>
                    @if($module->form->editor && filled($post->content))
                        @php $naskah = config('modules.multisite_enabled') && is_main_domain() && $post->tenant_domain ? preg_replace('/src="\/media\//i', 'src="https://' . $post->tenant_domain . '/media/', $post->content) : $post->content; @endphp
                        <h2>Isi</h2>
                        {{-- Naskah bisa berasal dari formulir publik, jadi ditampilkan tanpa boleh menjalankan skrip --}}
                        <iframe class="lht-naskah" sandbox="allow-same-origin allow-popups" title="Isi {{ $module->title }}" srcdoc="{{ '<base target="_blank"><style>body{margin:0;font:15px/1.7 system-ui,sans-serif;color:#0f172a;overflow-wrap:anywhere}img,iframe,table{max-width:100%}img{height:auto}</style>' . $naskah }}"></iframe>
                    @endif
                @endunless
                @foreach($isian as $b)
                    <h2>{{ $b['judul'] ?: 'Isian' }}</h2>
                    <dl>@foreach($b['isi'] as $i)<div class="{{ mb_strlen($i['nilai']) > 90 ? 'panjang' : '' }}"><dt>{{ $i['label'] }}</dt><dd>@include('cms::backend.posts.lihat-nilai', ['n' => $i])</dd></div>@endforeach</dl>
                @endforeach
                @if($berulang['baris'])
                    <h2>Data</h2>
                    <div class="lht-tabel" tabindex="0"><table><thead><tr>@foreach($berulang['kolom'] as $k)<th scope="col">{{ $k }}</th>@endforeach</tr></thead>
                        <tbody>@foreach($berulang['baris'] as $r)<tr>@foreach($r as $n)<td>@include('cms::backend.posts.lihat-nilai', ['n' => $n])</td>@endforeach</tr>@endforeach</tbody></table></div>
                @endif
                @if(!$adaIsian && blank($post->content))<p class="lht-kosong mt-3 mb-0">Belum ada isian lain.</p>@endif
            </div>
            @endif
        </div>
        <aside class="frm-samping">
            <div class="tnt-kotak"><h2>Keterangan</h2><dl>@foreach($keterangan as [$n, $v])<div><dt>{{ $n }}</dt><dd>{{ $v }}</dd></div>@endforeach</dl></div>
            @if($module->form->thumbnail && $post->media)<div class="tnt-kotak"><h2>Gambar</h2><img src="{{ $post->thumbnail }}" alt="Gambar {{ $module->title }}" class="lht-gambar" loading="lazy"></div>@endif
        </aside>
    </div>
</div>
@include('cms::backend.posts.cetak-skrip')
@include('cms::backend.posts.cetak-satu')
@push('scripts')
<script>
    $(function () {
        var akar = document.querySelector('.lht');
        if (!akar || akar.dataset.siap) return;
        akar.dataset.siap = '1';
        // Kembali ke daftar dengan saringan terakhir
        try {
            var asal = sessionStorage.getItem('daftar:{{ $module->name }}'), kembali = document.getElementById('frm-kembali');
            if (asal && new URL(asal, location.origin).pathname === new URL(kembali.href).pathname) kembali.href = asal;
        } catch (e) { }
        @if($pratinjau)LzPratinjau(document.getElementById('prv-halaman')).buka(@json($pratinjau), @json($catatan));@endif

        akar.querySelectorAll('[data-bagian]').forEach(function (b) {
            b.addEventListener('click', function () {
                akar.querySelectorAll('[data-bagian]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
                akar.querySelectorAll('[data-isi]').forEach(function (x) { x.hidden = x.dataset.isi !== b.dataset.bagian; });
            });
        });
        akar.querySelectorAll('.lht-naskah').forEach(function (n) {
            var ukur = function () { if (n.contentDocument && n.contentDocument.body) n.style.height = n.contentDocument.documentElement.scrollHeight + 'px'; };
            n.addEventListener('load', function () { ukur(); new ResizeObserver(ukur).observe(n.contentDocument.body); });
            ukur();
        });
        var terbit = document.getElementById('lht-terbit');
        if (terbit) terbit.addEventListener('click', function () {
            konfirmasi({ title: 'Terbitkan sekarang?', text: 'Langsung tampil di website dan bisa dibuka siapa saja.', type: 'info', showCancelButton: true, confirmButtonText: 'Ya, terbitkan', cancelButtonText: 'Batal' }, function (ya) {
                if (!ya) return;
                terbit.disabled = true;
                $.ajax({ url: terbit.dataset.url, method: 'POST', data: { id: terbit.dataset.id, status: 'publish', _token: '{{ csrf_token() }}' }, headers: { Accept: 'application/json' } })
                    .done(function () { location.reload(); })
                    .fail(function (x) { terbit.disabled = false; var p = x.status === 422 && x.responseJSON && x.responseJSON.message; notif(p ? $('<i>').text(p).html() : 'Belum berhasil diterbitkan. Coba lagi.', p ? 'warning' : 'danger'); });
            });
        });
    });
</script>
@endpush
@endsection
