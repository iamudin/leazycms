@extends('cms::backend.layout.app', ['title' => 'Pengaturan › Template'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.setting.gaya')
@php
    $utama = is_main_domain();
    $bolehUbahKode = get_option('can_edit_template') == 'Y' || $utama;
    // Pengaturan dari template dikelompokkan menurut judul pemisahnya
    $kelompok = [];
    $judulKini = 'Umum';
    foreach ((array) (config('modules.config.option.template') ?? []) as $f) {
        $jenisF = is_array($f[1] ?? null) ? ($f[1]['type'] ?? null) : (is_object($f[1] ?? null) ? ($f[1]->type ?? null) : ($f[1] ?? null));
        if ($jenisF === 'break') {
            $judulKini = (string) str($f[0])->headline();
            $kelompok[$judulKini] = $kelompok[$judulKini] ?? ['ket' => is_string($f[2] ?? null) ? $f[2] : '', 'isi' => []];
        } else {
            $kelompok[$judulKini]['isi'][] = $f;
        }
    }
    $kelompok = array_filter($kelompok, fn ($g) => !empty($g['isi']));
    $logoKini = get_option('logo_source') === 'buatan' ? null : \Leazycms\Web\Support\LogoMaker::unggahan();
    $logoKini ??= get_option('logo_source') === 'buatan' || \Leazycms\Web\Support\LogoMaker::siap() ? web_logo() : null;
    $opsiLain = array_filter((array) config('modules.config.option', []), fn ($k) => $k !== 'template', ARRAY_FILTER_USE_KEY);
    $rupa = ['#2563eb', '#15803d', '#c2410c', '#7c3aed', '#be185d', '#0f766e', '#a16207', '#0369a1'];
    $warnaTile = fn ($t) => $rupa[crc32($t['folder']) % 8];
    // Bila ada template bergambar, yang lain diberi bidang warna seukuran supaya barisnya rata
    $adaGambar = collect($terpasang)->contains(fn ($t) => $t['gambar']);
    $huruf = fn ($t) => mb_strtoupper(mb_substr($t['nama'], 0, 1));
@endphp
@push('styles')
<style>
    .tpl .set-kepala > i { background: #f2ecfe !important; color: #7c3aed !important; }
    .tpl-huruf { flex: none; display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 12px; color: #fff; font-size: 20px; font-weight: 700; }
    .tpl-kini { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; padding: 16px 20px; margin-bottom: 16px; }
    .tpl-kini > div:nth-child(2) { flex: 1 1 260px; min-width: 0; }
    .tpl-kini h2 { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 3px; font-size: 17px; font-weight: 700; }
    .tpl-ganti { padding: 20px; margin-bottom: 16px; }
    .tpl-ganti[hidden] { display: none; }
    .tpl-ganti-atas { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .tpl-ganti-atas h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .tpl-ganti-atas .cari { position: relative; flex: 0 1 320px; } .tpl-ganti-atas .cari i { position: absolute; left: 13px; top: 13px; color: #64748b; } .tpl-ganti-atas .cari input { padding-left: 36px; }
    .tpl-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 270px), 1fr)); gap: 12px; max-height: 460px; padding: 2px; overflow: auto; }
    .tpl-kartu { display: flex; flex-direction: column; gap: 10px; margin: 0; padding: 14px; border: 1px solid var(--tnt-garis); border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
    .tpl-kartu[hidden] { display: none; }
    .tpl-kartu:hover { border-color: #94a3b8; box-shadow: 0 6px 16px rgba(15, 23, 42, .08); }
    .tpl-kartu.dipakai { border-color: var(--tnt-utama); background: color-mix(in srgb, var(--tnt-utama) 4%, #fff); }
    .tpl-kartu > div { display: flex; gap: 12px; align-items: center; min-width: 0; }
    .tpl-kartu .tpl-huruf { width: 40px; height: 40px; border-radius: 10px; font-size: 17px; }
    .tpl-kartu b, .tpl-kartu small { display: block; overflow-wrap: anywhere; }
    .tpl-kartu p { flex: 1; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin: 0; }
    .tpl-gambar { display: flex; align-items: center; justify-content: center; width: 100%; aspect-ratio: 16 / 10; overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 9px; background: #eef2f6; color: #fff; font-size: 44px; font-weight: 700; }
    .tpl-gambar img { width: 100%; height: 100%; object-fit: cover; object-position: top; transition: transform .25s; }
    .tpl-kartu:hover .tpl-gambar img { transform: scale(1.04); }
    .tpl-kini .tpl-gambar { flex: none; width: 112px; }
    .tpl-kisi.bergambar { max-height: 620px; }
    @media (prefers-reduced-motion: reduce) { .tpl-kartu:hover .tpl-gambar img { transform: none; } }
    .tpl-unggah { margin: 18px 0 0; padding-top: 18px; border-top: 1px solid var(--tnt-garis); }
    .tpl-atur { padding: 20px 20px 0; margin-bottom: 16px; }
    .tpl-atur[hidden] { display: none; }
    .tpl-atur h2 { margin: 0 0 12px; font-size: 17px; font-weight: 700; }
    .tpl-atur .kelompok { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 0 20px; align-items: start; }
    .tpl-atur .kelompok + h2 { padding-top: 16px; border-top: 1px solid var(--tnt-garis); }
    .tpl-alat { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px 12px; border-bottom: 1px solid var(--tnt-garis); }
    .tpl-alat select { flex: 1 1 180px; width: auto; min-width: 0; max-width: 340px; }
    .tpl-alat label { flex: none; margin: 0; color: #475569; font-size: 14px; }
    .tpl-susun { display: flex; flex: 1 1 260px; gap: 8px; align-items: center; min-width: 0; max-width: 480px; }
    .tpl-alat .ujung { display: flex; gap: 8px; align-items: center; margin-left: auto; }
    .tpl-layar { display: inline-flex; padding: 3px; border-radius: 9px; background: #eef2f6; }
    .tpl-layar button { width: 40px; height: 32px; border: 0; border-radius: 7px; background: none; color: #475569; font-size: 16px; cursor: pointer; }
    .tpl-layar button:hover { color: #0f172a; } .tpl-layar button[aria-pressed=true] { background: #fff; color: var(--tnt-utama); box-shadow: 0 1px 3px rgba(15, 23, 42, .18); }
    .tpl-panggung { position: relative; height: calc(100vh - 210px); min-height: 480px; overflow: hidden; border-radius: 0 0 12px 12px; background: #dfe5ec; }
    .tpl-panggung iframe { position: absolute; top: 0; left: 50%; border: 0; background: #fff; transform-origin: 0 0; }
    .tpl-panggung.muat::after { content: "Memuat pratinjau…"; position: absolute; top: 14px; left: 50%; padding: 6px 14px; border-radius: 99px; background: #0f172a; color: #fff; font-size: 13px; transform: translateX(-50%); }
    @media (max-width: 991px) { .tpl-panggung { height: 70vh; } .tpl-kini .tnt-aksi, .tpl-kini .tnt-aksi .tnt-tombol { flex: 1 1 auto; } }
</style>
@endpush
<div class="tnt pos usr set tpl">
    <div class="tnt-atas">
        <div class="pos-kepala set-kepala"><i class="fa fa-paint-brush" aria-hidden="true"></i><div><h1>Template</h1><div class="tnt-redup">Atur tampilan website dan lihat hasilnya langsung</div></div></div>
        <div class="tnt-aksi">
            @if($bolehUbahKode)<a wire:navigate href="{{ route('appearance.editor') }}" class="tnt-tombol"><i class="fa fa-code" style="color:#c2570c" aria-hidden="true"></i> Edit kode</a>@endif
            <a wire:navigate href="{{ route('appearance.template_store') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-shopping-bag" aria-hidden="true"></i> Toko template</a>
        </div>
    </div>
    @include('cms::backend.layout.error')

    <section class="tnt-kotak tpl-kini">
        @if(!$aktif)
        <span class="tpl-huruf" style="background:#64748b" aria-hidden="true"><i class="fa fa-paint-brush"></i></span>
        <div><h2>Belum ada template</h2><div class="tnt-redup">Pilih template terpasang atau cari di Toko template supaya website bisa dibuka.</div></div>
        @else
        @if($aktif['gambar'])<span class="tpl-gambar"><img src="{{ $aktif['gambar'] }}" alt="Tampilan {{ $aktif['nama'] }}"></span>@else<span class="tpl-huruf" style="background:{{ $warnaTile($aktif) }}" aria-hidden="true">{{ $huruf($aktif) }}</span>@endif
        <div>
            <h2>{{ $aktif['nama'] }} <span class="tnt-cap tnt-cap--active">Sedang dipakai</span></h2>
            <div class="tnt-redup">{{ implode(' · ', array_filter([$aktif['kategori'], $aktif['versi'] ? 'Versi ' . $aktif['versi'] : ''])) }}@if($aktif['pembuat'])@if($aktif['kategori'] || $aktif['versi']) · @endif oleh @if($aktif['url'])<a href="{{ $aktif['url'] }}" target="_blank" rel="noopener">{{ $aktif['pembuat'] }}</a>@else{{ $aktif['pembuat'] }}@endif @endif</div>
        </div>
        @endif
        <div class="tnt-aksi">
            @if($versiBaru)
                <form method="post" action="{{ route('appearance') }}" class="m-0" data-tanya="Perbarui template ke {{ $versiBaru }}?" data-teks="Berkas template diganti dengan versi baru. Perubahan kode yang Anda buat sendiri akan tertimpa." data-ya="Ya, perbarui">@csrf<input type="hidden" name="act" value="updatetemplate"><button type="submit" class="tnt-tombol"><i class="fa fa-refresh" style="color:#15803d" aria-hidden="true"></i> Perbarui ke {{ $versiBaru }}</button></form>
            @endif
            @foreach($opsiLain as $k => $v)
                <a wire:navigate href="{{ route('option', str($k)->slug()) }}" class="tnt-tombol"><i class="fa {{ $k === \Leazycms\Web\Support\OptionField::utama() ? 'fa-desktop' : 'fa-list-alt' }}" style="color:#0f766e" aria-hidden="true"></i> {{ \Leazycms\Web\Support\OptionField::namaMenu((string) $k) }}</a>
            @endforeach
            @if($kelompok)<button type="button" class="tnt-tombol" id="tpl-atur-buka" aria-expanded="false" aria-controls="tpl-form"><i class="fa fa-sliders" style="color:#7c3aed" aria-hidden="true"></i> Pengaturan template</button>@endif
            @if($aktif)<a wire:navigate href="{{ route('setting') }}#logo" class="tnt-tombol"><i class="fa fa-image" style="color:#15803d" aria-hidden="true"></i> {{ $logoKini ? 'Ubah logo' : 'Buat logo' }}</a>@endif
            @if($terpasang || $bolehUnggah)<button type="button" class="tnt-tombol" id="tpl-buka" aria-expanded="{{ $aktif ? 'false' : 'true' }}" aria-controls="tpl-ganti"><i class="fa fa-exchange" style="color:#2563eb" aria-hidden="true"></i> {{ $aktif ? 'Ganti' : 'Pilih' }} template</button>@endif
        </div>
    </section>

    @if($terpasang || $bolehUnggah)
    <section class="tnt-kotak tpl-ganti" id="tpl-ganti" @if($aktif) hidden @endif>
        @if($terpasang)
            <div class="tpl-ganti-atas"><h2>Template terpasang <span class="tnt-redup">({{ count($terpasang) }})</span></h2><div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" class="tnt-isian" id="tpl-cari" placeholder="Cari nama atau kategori" aria-label="Cari template terpasang" autocomplete="off"></div></div>
            <div class="tpl-kisi {{ $adaGambar ? 'bergambar' : '' }}">
                @foreach($terpasang as $t)
                    @php $dipakai = $aktif && $t['folder'] === $aktif['folder']; @endphp
                    <form method="post" action="{{ route('appearance') }}" class="tpl-kartu {{ $dipakai ? 'dipakai' : '' }}" data-kata="{{ mb_strtolower($t['nama'] . ' ' . $t['kategori'] . ' ' . $t['folder']) }}" data-tanya="Pakai template {{ $t['nama'] }}?" data-teks="Tampilan website langsung berganti. Konten Anda tetap aman{{ $aktif ? ', dan Anda bisa kembali ke ' . $aktif['nama'] . ' kapan saja' : '' }}." data-ya="Ya, pakai">
                        @csrf<input type="hidden" name="slug" value="{{ $t['folder'] }}">
                        @if($t['gambar'])<span class="tpl-gambar"><img src="{{ $t['gambar'] }}" alt="Tampilan {{ $t['nama'] }}" loading="lazy" decoding="async"></span>@elseif($adaGambar)<span class="tpl-gambar" style="background:{{ $warnaTile($t) }}" aria-hidden="true">{{ $huruf($t) }}</span>@endif
                        <div>@if(!$adaGambar)<span class="tpl-huruf" style="background:{{ $warnaTile($t) }}" aria-hidden="true">{{ $huruf($t) }}</span>@endif<div style="min-width:0"><b>{{ $t['nama'] }}</b><small class="tnt-redup">{{ implode(' · ', array_filter([$t['kategori'], $t['versi'] ? 'v' . ltrim($t['versi'], 'v') : ''])) ?: $t['folder'] }}</small></div></div>
                        <p class="tnt-redup" title="{{ $t['keterangan'] }}">{{ $t['keterangan'] }}</p>
                        @if($dipakai)<span class="tnt-cap tnt-cap--active" style="align-self:flex-start;min-height:38px"><i class="fa fa-check mr-1" aria-hidden="true"></i> Sedang dipakai</span>@else<button type="submit" class="tnt-tombol">Pakai template ini</button>@endif
                    </form>
                @endforeach
            </div>
            <p class="tnt-redup m-0 pt-3" id="tpl-nihil" hidden>Tidak ada template yang cocok.</p>
        @endif
        @if($bolehUnggah)
            <form method="post" action="{{ route('appearance') }}" enctype="multipart/form-data" id="tpl-unggah" class="{{ $terpasang ? 'tpl-unggah' : 'm-0' }}" data-tanya="Pasang template dari berkas ini?" data-teks="Template langsung dipasang dan dipakai. Bila template yang sama sudah ada, berkasnya ditimpa." data-ya="Ya, pasang">
                @csrf
                <span class="tnt-label">Pasang dari berkas ZIP</span>
                <div class="tnt-aksi"><input type="file" accept="application/zip,application/x-zip-compressed,.zip" name="template"><button type="submit" class="tnt-tombol tnt-tombol--utama" id="tpl-pasang" disabled><i class="fa fa-upload" aria-hidden="true"></i> Pasang</button></div>
                <p class="tnt-redup mt-2 mb-0">Hanya pasang template dari sumber yang Anda percaya.</p>
            </form>
        @endif
    </section>
    @endif

    @if($kelompok || $home)
    <form action="{{ route('appearance') }}" id="tpl-form" class="tnt-kotak tpl-atur template-setting" method="post" enctype="multipart/form-data" hidden>
        @csrf
        <input type="hidden" name="template_setting" value="true">
        @foreach($kelompok as $judul => $g)
            <h2>{{ count($kelompok) === 1 && $judul === 'Umum' ? 'Pengaturan template' : $judul }}</h2>
            @if(!empty($g['ket']))<p class="tnt-redup">{{ $g['ket'] }}</p>@endif
            <div class="kelompok">@foreach($g['isi'] as $field) @include('cms::backend.appearance.isian') @endforeach</div>
        @endforeach
        <div class="tnt-simpan"><span class="set-belum" hidden><i class="fa fa-circle" style="font-size:9px" aria-hidden="true"></i> Belum disimpan</span><button type="submit" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
    </form>
    @endif

        <section class="tnt-kotak" aria-label="Pratinjau website">
            <div class="tpl-alat">
                <select class="tnt-isian" id="tpl-halaman" aria-label="Halaman yang dilihat">@foreach($halaman as $grup => $daftar)<optgroup label="{{ $grup }}">@foreach($daftar as $u => $n)<option value="{{ $u }}">{{ $n }}</option>@endforeach</optgroup>@endforeach</select>
                @if($home)<div class="tpl-susun"><label for="set-home_page">Susunan</label><select class="tnt-isian" id="set-home_page" name="home_page" form="tpl-form" title="Susunan halaman utama"><option value="default">Bawaan template</option>@foreach($home as $r)@php $sebut = (string) str(str_replace(['home-', '.blade.php'], '', $r))->headline(); @endphp<option value="{{ $r }}" @selected($r == get_option('home_page'))>{{ is_numeric($sebut) ? 'Susunan ' . $sebut : $sebut }}</option>@endforeach</select><button type="button" class="tnt-tombol tnt-tombol--utama" id="tpl-susun-pakai" hidden><i class="fa fa-check" aria-hidden="true"></i> Pakai</button></div>@endif
                <div class="ujung">
                <div class="tpl-layar" role="group" aria-label="Ukuran layar">
                    @foreach([1280 => ['Komputer', 'fa-desktop'], 820 => ['Tablet', 'fa-tablet'], 390 => ['HP', 'fa-mobile']] as $lebar => [$n, $ikon])<button type="button" data-lebar="{{ $lebar }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" title="{{ $n }}" aria-label="{{ $n }}"><i class="fa {{ $ikon }}" aria-hidden="true"></i></button>@endforeach
                </div>
                <button type="button" class="tnt-tombol tnt-tombol--ikon" id="tpl-ulang" title="Muat ulang pratinjau" aria-label="Muat ulang pratinjau"><i class="fa fa-refresh" aria-hidden="true"></i></button>
                <a href="{{ url('/') }}" id="tpl-tab" target="_blank" rel="noopener" class="tnt-tombol tnt-tombol--ikon" title="Buka di tab baru" aria-label="Buka di tab baru"><i class="fa fa-external-link" aria-hidden="true"></i></a>
                </div>
            </div>
            <div class="tpl-panggung muat" id="tpl-panggung"><iframe src="{{ url('/') }}?reload={{ time() }}" title="Pratinjau website" class="preview"></iframe></div>
        </section>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.layout.sorot')
    @include('cms::backend.layout.formulir')
    <script>
        $(function () {
            var akar = document.querySelector('.tpl'), form = akar && akar.querySelector('.template-setting');
            if (!akar || akar.dataset.siapTemplate) return;
            akar.dataset.siapTemplate = '1';
            /* Tanpa pengaturan template, halaman ini hanya berisi pratinjau */
            var alat = !form ? { ubah: false } : LzFormulir(form, {
                pesan: 'Tampilan disimpan.',
                tersimpan: function () {
                    alat.segarkan();
                    if (susun) { susunAwal = susun.value; pakai.hidden = true; }
                    muat(true);
                }
            });
            if (!alat) return;
            var susun = document.getElementById('set-home_page'), pakai = document.getElementById('tpl-susun-pakai'), susunAwal = susun && susun.value;
            var bingkai = akar.querySelector('iframe.preview'), panggung = document.getElementById('tpl-panggung'), halaman = document.getElementById('tpl-halaman'), lebar = 1280;

            /* Layar selebar aslinya, lalu dikecilkan supaya muat di panggung */
            var ukur = function () {
                var w = panggung.clientWidth, h = panggung.clientHeight, skala = Math.min(1, w / lebar);
                bingkai.style.width = lebar + 'px';
                bingkai.style.height = h / skala + 'px';
                bingkai.style.transform = 'scale(' + skala + ')';
                bingkai.style.left = Math.max(0, (w - lebar * skala) / 2) + 'px';
            };
            new ResizeObserver(ukur).observe(panggung);
            var buka = function (url) { panggung.classList.add('muat'); bingkai.contentWindow.location.replace(url); };
            bingkai.addEventListener('load', function () { panggung.classList.remove('muat'); });
            setTimeout(function () { panggung.classList.remove('muat'); }, 8000);
            /* Tetap di halaman yang sedang dibuka, juga bila pindah lewat tautan di dalam pratinjau */
            function muat(tetap) {
                var u;
                try { u = new URL(tetap ? bingkai.contentWindow.location.href : halaman.value); } catch (e) { u = new URL(halaman.value); }
                if (!/^http/.test(u.protocol)) u = new URL(halaman.value);
                /* Susunan yang belum dipakai hanya terlihat oleh admin di sini */
                if (susun && susun.value !== susunAwal) u.searchParams.set('lz-susunan', susun.value); else u.searchParams.delete('lz-susunan');
                u.searchParams.set('reload', Date.now());
                buka(u.toString());
            }
            halaman.addEventListener('change', function () { document.getElementById('tpl-tab').href = halaman.value; muat(false); });
            if (susun) {
                susun.addEventListener('change', function () {
                    pakai.hidden = susun.value === susunAwal;
                    if (!pakai.hidden) alat.tandai(true);
                    halaman.selectedIndex = 0;
                    halaman.dispatchEvent(new Event('change'));
                });
                pakai.addEventListener('click', function () { form.requestSubmit(); });
            }
            var bukaAtur = document.getElementById('tpl-atur-buka');
            if (bukaAtur) bukaAtur.addEventListener('click', function () { form.hidden = !form.hidden; bukaAtur.setAttribute('aria-expanded', !form.hidden); });
            document.getElementById('tpl-ulang').addEventListener('click', function () { muat(true); });
            akar.querySelectorAll('[data-lebar]').forEach(function (b) {
                b.addEventListener('click', function () {
                    lebar = +b.dataset.lebar;
                    akar.querySelectorAll('[data-lebar]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
                    ukur();
                });
            });
            if (window.innerWidth < 768) akar.querySelector('[data-lebar="390"]').click();

            if (form) form.querySelectorAll('.set-warna').forEach(function (i) { i.addEventListener('input', function () { i.nextElementSibling.textContent = i.value; }); });

            var tombol = document.getElementById('tpl-buka'), panel = document.getElementById('tpl-ganti');
            if (!tombol) return;
            tombol.addEventListener('click', function () {
                panel.hidden = !panel.hidden;
                tombol.setAttribute('aria-expanded', !panel.hidden);
                var c = document.getElementById('tpl-cari');
                if (!panel.hidden && c) c.focus();
            });
            var cari = document.getElementById('tpl-cari');
            if (cari) cari.addEventListener('input', function () {
                var k = cari.value.trim().toLowerCase(), ada = 0;
                panel.querySelectorAll('.tpl-kartu').forEach(function (x) { x.hidden = x.dataset.kata.indexOf(k) < 0; ada += x.hidden ? 0 : 1; });
                document.getElementById('tpl-nihil').hidden = ada > 0;
            });
            var unggah = document.getElementById('tpl-unggah');
            if (unggah) {
                var siap = function () {
                    var b = unggah.querySelector('input[type=file]'), h = unggah.querySelector('input.gmedia-hidden');
                    document.getElementById('tpl-pasang').disabled = !((b && b.files.length) || (h && h.value));
                };
                unggah.addEventListener('change', siap);
                new MutationObserver(siap).observe(unggah, { childList: true, subtree: true, attributes: true, attributeFilter: ['value'] });
            }
            /* Ganti, pasang, dan perbarui template selalu ditanyakan dulu */
            akar.querySelectorAll('form[data-tanya]').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    if (f.dataset.yakin) return;
                    e.preventDefault();
                    konfirmasi({ title: f.dataset.tanya, text: f.dataset.teks + (alat.ubah ? ' Pengaturan yang belum disimpan akan hilang.' : ''), type: 'warning', showCancelButton: true, confirmButtonText: f.dataset.ya, cancelButtonText: 'Batal' }, function (ya) {
                        if (!ya) return;
                        f.dataset.yakin = '1';
                        alat.ubah = false;
                        var b = f.querySelector('[type=submit]');
                        f.submit();
                        b.disabled = true;
                        b.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memproses…';
                    });
                });
            });
        });
    </script>
@endpush
@endsection
