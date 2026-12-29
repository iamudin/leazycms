{{-- Formulir banner: gambar, tujuan saat diklik, dan tempat tampilnya. --}}
@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@include('cms::backend.posts.form-gaya')
@section('content')
@php
    use Leazycms\Web\Support\BannerPosition;
    $tenantBanner = $post->tenant_id ? (int) $post->tenant_id : null;
    $diTemplate = BannerPosition::template($tenantBanner);
    $terisi = BannerPosition::terisi($post);
    $kini = BannerPosition::milik($post);
    $dipilih = $kini ?: BannerPosition::kunci((string) request()->string('posisi'));
    $posisi = $dipilih !== '' && !isset($diTemplate[$dipilih]) ? $diTemplate + [$dipilih => null] : $diTemplate;

    $tautan = (string) BannerPosition::tautan($post->redirect_to);
    $tujuan = $tautan === '' ? 'kosong' : (str_starts_with($tautan, '/') ? 'halaman' : 'lain');
    $situs = config('modules.multisite_enabled') ? ($post->tenant_id ?: tenant()->id) : null;
    $modulAktif = collect(get_module())->whereNotIn('name', (array) disallow_modules());
    $halaman = collect([['n' => 'Beranda', 'u' => '/', 'j' => 'Halaman depan']])
        ->concat($modulAktif->filter(fn($m) => !empty($m->web->index))->map(fn($m) => ['n' => (string) str($m->title)->title(), 'u' => '/' . $m->name, 'j' => 'Daftar lengkap']))
        ->concat(query()->published()->when($situs, fn($q) => $q->where('tenant_id', $situs))->where('type', 'page')->orderBy('title')->limit(100)->get(['title', 'url'])
            ->map(fn($p) => ['n' => $p->title ?: 'Tanpa judul', 'u' => '/' . ltrim((string) $p->url, '/'), 'j' => 'Halaman']))->values();
    if ($tujuan === 'halaman' && !$halaman->contains('u', $tautan) && $tulisan = query()->published()->when($situs, fn($q) => $q->where('tenant_id', $situs))->where('url', ltrim($tautan, '/'))->first(['title', 'url'])) {
        $halaman->push(['n' => $tulisan->title, 'u' => $tautan, 'j' => 'Tulisan']);
    }
@endphp
<form class="editorForm tnt pos frm" action="{{ route('banner.update', $post->id) }}" method="POST" enctype="multipart/form-data">
    @include('cms::backend.posts.form-kepala')
    @include('cms::backend.layout.error')
<div class="frm-badan">
    <div class="frm-utama">
        <div class="editor-card">
            <div class="form-group mb-0" id="bnr-gambar">
                <span class="soft-label">Gambar banner</span>
                @include('cms::backend.posts.gambar-utama')
                <button type="button" class="bnr-pilih" id="bnr-pilih" hidden><i class="fa fa-picture-o" aria-hidden="true"></i><b>Belum ada gambar</b><span>Klik untuk memilih atau mengunggah</span></button>
                <p class="tnt-redup mt-2 mb-0" id="bnr-saran">Pilih posisinya dulu untuk melihat ukuran yang cocok.</p>
                <p class="tnt-redup mb-0" id="bnr-ukuran" aria-live="polite"></p>
                <p class="tnt-redup mb-0">Format JPG, PNG, WebP, atau GIF. Bagian pinggir bisa terpotong di layar HP, jadi letakkan tulisan penting di tengah gambar.</p>
            </div>
        </div>

        <div class="editor-card">
            <div class="form-group">
                <label class="soft-label" for="bnr-nama">{{ $module->datatable->data_title }}</label>
                <input type="text" class="form-control" id="bnr-nama" name="title" maxlength="200" value="{{ $post->title }}" placeholder="Contoh: Promo Akhir Tahun" aria-describedby="bnr-nama-bantu">
                <p class="tnt-redup mt-2 mb-0" id="bnr-nama-bantu">Minimal 5 huruf. Di popup dan sebagian template, nama ini ikut terlihat pengunjung.</p>
            </div>
            <div class="form-group mb-0">
                <label class="soft-label" for="bnr-ket">Keterangan <span class="tnt-redup font-weight-normal">(boleh dikosongkan)</span></label>
                <textarea class="form-control" id="bnr-ket" name="media_description" maxlength="200" rows="2" placeholder="Contoh: Diskon 20% sampai 31 Desember" aria-describedby="bnr-ket-bantu">{{ $post->media_description }}</textarea>
                <p class="tnt-redup mt-2 mb-0" id="bnr-ket-bantu">Kalimat pendek yang menemani gambar. Hanya terlihat bila template mendukungnya.</p>
            </div>
        </div>

        <fieldset class="editor-card bnr-tujuan">
            <legend class="soft-label">Saat banner diklik</legend>
            <div class="bnr-jenis">
                @foreach (['kosong' => ['fa-ban', 'Tidak membuka apa-apa', 'Gambar saja'], 'halaman' => ['fa-file-text-o', 'Isi website ini', 'Halaman, berita, dll.'], 'lain' => ['fa-link', 'Alamat lain', 'Situs lain, WhatsApp']] as $n => [$ikon, $nama, $contoh])
                    <label><input type="radio" name="tujuan_banner" value="{{ $n }}" @checked($tujuan === $n)><span><i class="fa {{ $ikon }}" aria-hidden="true"></i><b>{{ $nama }}</b><small>{{ $contoh }}</small></span></label>
                @endforeach
            </div>
            <div class="form-group" data-tujuan="halaman">
                <input type="hidden" name="tautan_halaman" id="bnr-halaman" value="{{ $tujuan === 'halaman' ? $tautan : '' }}">
                <div class="bnr-terpilih" id="bnr-terpilih" hidden>
                    <i class="fa fa-check-circle" aria-hidden="true"></i>
                    <span><b></b><small></small></span>
                    <button type="button" class="tnt-tombol" id="bnr-ganti">Ganti</button>
                </div>
                <div id="bnr-pencari">
                    <label class="soft-label" for="bnr-cari">Pilih halaman atau tulisan</label>
                    <input type="search" class="form-control" id="bnr-cari" placeholder="Ketik judulnya, misalnya pendaftaran" autocomplete="off">
                    <div class="bnr-hasil" id="bnr-hasil"></div>
                </div>
            </div>
            <div class="form-group" data-tujuan="lain">
                <label class="soft-label" for="bnr-tautan">Alamat tautan</label>
                <input type="text" class="form-control" id="bnr-tautan" name="tautan_lain" inputmode="url" maxlength="2000" placeholder="https://contoh.com" value="{{ $tujuan === 'lain' ? $tautan : '' }}" aria-describedby="bnr-tautan-bantu">
                <p class="tnt-redup mt-2 mb-0" id="bnr-tautan-bantu">Salin dari kolom alamat di browser. Untuk WhatsApp, tulis nomornya seperti ini: https://wa.me/6281234567890</p>
            </div>
        </fieldset>
    </div>

    <div class="frm-samping">
        <fieldset class="editor-sidebar-card bnr-posisi">
            <legend class="editor-sidebar-card-header"><i class="fa fa-map-marker" style="color:#a16207" aria-hidden="true"></i> Posisi banner</legend>
            <p class="tnt-redup">Tempat banner ini tampil di website. Pilihannya mengikuti template yang dipakai.</p>
            @foreach ($posisi as $p => $info)
                @php $lain = $terisi[$p] ?? 0; $saran = BannerPosition::ukuran((string) $p); $penuh = $info && $info['jumlah'] && $lain >= $info['jumlah']; @endphp
                <label class="tnt-pilih">
                    <input type="radio" name="posisi_banner" value="{{ $p }}" data-saran="{{ $saran['teks'] }}" data-lebar="{{ $saran['lebar'] }}" @checked((string) $p === $dipilih)>
                    <span>
                        <b>{{ BannerPosition::label((string) $p) }}</b>
                        <small>{{ BannerPosition::keterangan((string) $p, $info) }}{{ $lain ? " Sudah ada $lain banner lain." : '' }}</small>
                        @if ($penuh)
                            <small class="awas">Posisi ini sudah penuh. Agar banner ini terlihat, sembunyikan yang lain atau majukan urutannya di daftar banner.</small>
                        @elseif (!$info)
                            <small class="awas">Template yang dipakai tampaknya tidak menampilkan posisi ini, jadi bannernya mungkin tidak terlihat.</small>
                        @endif
                    </span>
                </label>
            @endforeach
            @if (count($diTemplate) === 1)
                <p class="tnt-redup">Template ini tidak menyediakan tempat banner lain selain popup.</p>
            @endif
            <label class="tnt-pilih">
                <input type="radio" name="posisi_banner" value="__lain" data-saran="{{ BannerPosition::ukuran('')['teks'] }}" data-lebar="800">
                <span><b>Posisi lain</b><small>Untuk pembuat template</small></span>
            </label>
            <div class="bnr-lain form-group">
                <label class="soft-label" for="bnr-posisi-lain">Nama posisi</label>
                <input type="text" class="form-control" id="bnr-posisi-lain" name="posisi_lain" maxlength="60" placeholder="Contoh: Banner tengah">
                <p class="tnt-redup mt-2 mb-0" data-nama-dari="bnr-posisi-lain" hidden>Disimpan dengan nama <b></b></p>
            </div>
        </fieldset>
        @if ($post->pinned === 'Y')<input type="hidden" name="pinned" value="Y">@endif
    </div>
</div>
</form>
@endsection

@push('styles')
<style>
    .bnr-tujuan, .bnr-posisi { min-width: 0; }
    .bnr-posisi legend { float: left; width: 100%; } .bnr-posisi legend + * { clear: both; }
    .frm .bnr-tujuan legend { float: left; width: 100%; margin-bottom: 8px; } .bnr-tujuan legend + * { clear: both; }
    .bnr-posisi .tnt-pilih { margin-bottom: 8px; }
    .bnr-posisi .tnt-pilih:has(input:checked) { border-color: var(--tnt-utama); background: #eff5ff; }
    .bnr-posisi .tnt-pilih input { flex: none; margin-top: 3px; }
    .bnr-posisi small { display: block; color: #526076; font-size: 13px; }
    .bnr-posisi small.awas { display: none; margin-top: 4px; color: #8a4b00; }
    .bnr-posisi input:checked + span .awas { display: block; }
    .bnr-lain { display: none; margin: 12px 0 0; }
    .bnr-posisi:has(input[value=__lain]:checked) .bnr-lain { display: block; }
    #bnr-gambar .thumbnail-box > img { width: auto; max-width: 100%; max-height: 380px; margin: 0 auto; }
    #bnr-gambar .upload-overlay .btn { width: auto; min-width: 200px; }
    #bnr-gambar { display: flex; flex-direction: column; } #bnr-gambar > .soft-label { order: -2; } #bnr-pilih { order: -1; }
    #bnr-gambar.kosong .thumbnail-box, #bnr-gambar.kosong .upload-overlay { display: none; }
    .bnr-pilih { display: flex; flex-direction: column; gap: 4px; align-items: center; padding: 44px 16px; border: 2px dashed #b6c1cf; border-radius: 12px; background: #f8fafc; color: #0f172a; font-size: 14px; }
    .bnr-pilih[hidden] { display: none; } .bnr-pilih:hover { border-color: var(--tnt-utama); background: #eff5ff; }
    .bnr-pilih i { color: #64748b; font-size: 30px; } .bnr-pilih span { color: #526076; }
    #bnr-ukuran.awas { color: #8a4b00 !important; font-weight: 600; }
    .bnr-jenis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .bnr-jenis label { position: relative; margin: 0; cursor: pointer; }
    .bnr-jenis input { position: absolute; opacity: 0; }
    .bnr-jenis span { display: flex; flex-direction: column; gap: 2px; height: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; }
    .bnr-jenis span:hover { background: #f8fafc; }
    .bnr-jenis i { margin-bottom: 4px; color: #64748b; font-size: 17px; }
    .bnr-jenis small { color: #526076; font-size: 12px; line-height: 1.35; }
    .bnr-jenis input:checked + span { border-color: var(--tnt-utama); background: #eff5ff; box-shadow: inset 0 0 0 1px var(--tnt-utama); }
    .bnr-jenis input:checked + span i { color: var(--tnt-utama); }
    .bnr-jenis input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    [data-tujuan] { display: none; margin: 14px 0 0; }
    .bnr-tujuan:has(input[value=halaman]:checked) [data-tujuan=halaman], .bnr-tujuan:has(input[value=lain]:checked) [data-tujuan=lain] { display: block; }
    .bnr-hasil { max-height: 216px; margin-top: 8px; padding: 4px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
    .bnr-hasil button { display: flex; gap: 12px; align-items: baseline; justify-content: space-between; width: 100%; padding: 9px 10px; border: 0; border-radius: 7px; background: none; color: #0f172a; text-align: left; cursor: pointer; }
    .bnr-hasil button:hover, .bnr-hasil button:focus { background: #eff5ff; }
    .bnr-hasil button span { min-width: 0; font-weight: 600; overflow-wrap: anywhere; }
    .bnr-hasil button small { flex: none; color: #526076; font-size: 12px; }
    .bnr-hasil p { margin: 0; padding: 10px; color: #526076; font-size: 13px; }
    .bnr-terpilih { display: flex; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid #bbe5c8; border-radius: 10px; background: #f0faf3; }
    .bnr-terpilih[hidden] { display: none; }
    .bnr-terpilih > i { color: #15803d; font-size: 18px; }
    .bnr-terpilih span { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .bnr-terpilih small { display: block; color: #526076; font-size: 13px; }
    @media (max-width: 480px) { .bnr-jenis span { padding: 10px 8px; font-size: 13px; } }
</style>
@endpush
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.posts.form-simpan')
    @include('cms::backend.posts.posisi-nama-skrip')
    <script>
    $(function () {
        var el = function (id) { return document.getElementById(id); }, form = document.querySelector('.editorForm');
        if (!el('bnr-gambar') || form.dataset.banner) return;
        form.dataset.banner = '1';
        var HALAMAN = @json($halaman), CARI = @json(route('menu-target')), SITUS = @json($situs), KOSONG = @json(noimage());

        /* Gambar: ukuran yang cocok mengikuti posisi yang dipilih */
        var gambar = el('thumb');
        function ukuran() {
            var p = form.querySelector('[name=posisi_banner]:checked'), info = el('bnr-ukuran');
            if (p) el('bnr-saran').textContent = p.dataset.saran;
            var ada = gambar.getAttribute('src').indexOf(KOSONG) < 0 && gambar.naturalWidth > 1, kecil = ada && p && gambar.naturalWidth < Number(p.dataset.lebar);
            el('bnr-pilih').hidden = ada; el('bnr-gambar').classList.toggle('kosong', !ada);
            info.textContent = ada ? 'Ukuran gambar ini ' + gambar.naturalWidth + ' × ' + gambar.naturalHeight + ' piksel.' + (kecil ? ' Terlalu kecil, jadi bisa terlihat buram.' : '') : '';
            info.classList.toggle('awas', !!kecil);
        }
        el('bnr-pilih').addEventListener('click', function () { var b = form.querySelector('#bnr-gambar .btn-open-gmedia, #bnr-gambar .btn-text-gmedia'); if (b) b.click(); else form.querySelector('#bnr-gambar input[type=file]').click(); });
        gambar.addEventListener('error', ukuran);
        gambar.addEventListener('load', function () { $('#bnr-gambar .frm-salah').remove(); ukuran(); });
        $(form).on('change', '[name=posisi_banner]', ukuran);
        ukuran();

        /* Tujuan di website ini */
        var nilai = el('bnr-halaman'), cari = el('bnr-cari'), hasil = el('bnr-hasil'), tunda = null, urut = 0;
        function terpilih() {
            var u = nilai.value, h = HALAMAN.find(function (x) { return x.u === u; });
            el('bnr-terpilih').hidden = !u; el('bnr-pencari').hidden = !!u;
            el('bnr-terpilih').querySelector('b').textContent = h ? h.n : u;
            el('bnr-terpilih').querySelector('small').textContent = h ? h.j + ' · ' + u : 'Alamat di website ini';
        }
        function tampilkan(daftar, kosong) {
            hasil.textContent = '';
            daftar.forEach(function (h) {
                var b = document.createElement('button'), n = document.createElement('span'), j = document.createElement('small');
                b.type = 'button'; n.textContent = h.n; j.textContent = h.j; b.append(n, j);
                b.addEventListener('click', function () {
                    if (!HALAMAN.some(function (x) { return x.u === h.u; })) HALAMAN.push(h);
                    nilai.value = h.u; terpilih(); $(nilai).trigger('change'); $(nilai).closest('.form-group').find('.frm-salah').remove(); el('bnr-ganti').focus();
                });
                hasil.append(b);
            });
            if (!daftar.length) { var p = document.createElement('p'); p.textContent = kosong; hasil.append(p); }
        }
        function telusuri() {
            var kata = cari.value.trim().toLowerCase(), nomor = ++urut;
            var dekat = HALAMAN.filter(function (h) { return !kata || h.n.toLowerCase().indexOf(kata) >= 0 || h.u.indexOf(kata) >= 0; });
            tampilkan(dekat, 'Mencari…');
            clearTimeout(tunda);
            if (!kata) return;
            tunda = setTimeout(function () {
                $.get(CARI, { q: kata, situs: SITUS }).done(function (r) {
                    if (nomor !== urut || !Array.isArray(r)) return;
                    tampilkan(dekat.concat(r.filter(function (h) { return !dekat.some(function (d) { return d.u === h.u; }); })), 'Tidak ditemukan. Coba kata lain, atau pilih "Alamat lain".');
                }).fail(function () { if (nomor === urut) tampilkan(dekat, 'Pencarian gagal. Coba lagi.'); });
            }, 300);
        }
        cari.addEventListener('input', function (e) { e.stopPropagation(); telusuri(); });
        cari.addEventListener('change', function (e) { e.stopPropagation(); });
        cari.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var b = hasil.querySelector('button'); if (b && cari.value.trim()) b.click(); } });
        el('bnr-ganti').addEventListener('click', function () { nilai.value = ''; terpilih(); cari.value = ''; telusuri(); $(nilai).trigger('change'); cari.focus(); });
        $(form).on('change', '[name=tujuan_banner]', function () { $('.bnr-tujuan .frm-salah').remove(); terpilih(); });
        terpilih(); telusuri();
    });
    </script>
@endpush
