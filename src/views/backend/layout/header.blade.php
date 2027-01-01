@php
    $hdUser = auth()->user();
    $hdSitus = trim((string) get_option('site_title')) ?: 'Admin Panel';
    // Alamat logo hanya berubah saat logonya diganti, supaya tidak diunduh ulang di setiap halaman
    $hdLogo = $hdLogoTerang = null;
    $hdBuatan = get_option('logo_source') === 'buatan';
    if (!$hdBuatan && ($hdUnggah = \Leazycms\Web\Support\LogoMaker::unggahan())) {
        $hdLogo = $hdUnggah;
    } elseif ($hdBuatan || \Leazycms\Web\Support\LogoMaker::siap()) {
        $hdLogo = web_logo(dark: true);
        $hdLogoTerang = web_logo(); // untuk warna panel yang headernya terang
    } elseif (mb_strlen($hdSitus) <= 24) {
        // Nama yang lebih panjang tetap ditulis biasa; sebagai gambar hurufnya jadi terlalu kecil
        $hdLogo = web_logo($hdSitus, '', dark: true);
        $hdLogoTerang = web_logo($hdSitus, '');
    }
    // Di dashboard tombol ini sudah ada di samping sapaan
    $hdTambah = $hdUser && !Route::is('panel.dashboard') ? \Leazycms\Web\Support\PanelModules::bisaTambah($hdUser) : collect();
@endphp
<style>
    .app-header.hd { display: flex !important; align-items: center; height: 50px; padding: 0 12px 0 0; color: var(--header-font, #fff); }
    .hd a, .hd button { color: inherit; }
    .hd .app-header__logo { display: flex !important; align-items: center; justify-content: flex-start; gap: 10px; flex: 0 0 230px; width: 230px; height: 50px; padding: 0 14px; line-height: 1.2; text-align: left; font-size: 15px; font-weight: 600; text-decoration: none; }
    .hd .app-header__logo img { display: block; flex: 0 1 auto; width: auto; max-width: 100%; height: auto; max-height: 34px; object-fit: contain; object-position: left center; }
    html[data-kepala=terang] .hd .app-header__logo img.untuk-gelap, html:not([data-kepala=terang]) .hd .app-header__logo img.untuk-terang { display: none; }
    .hd .app-header__logo .inisial { flex: 0 0 32px; height: 32px; border-radius: 8px; background: var(--theme-primary, #0d6efd); color: #fff; line-height: 32px; text-align: center; }
    .hd .app-header__logo .nama { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .hd .app-header__logo img + .nama { display: none; }
    .hd .app-header__logo img.kotak { flex-shrink: 0; }
    .hd .app-header__logo img.kotak + .nama { display: block; }
    .hd .app-sidebar__toggle { display: flex; align-items: center; justify-content: center; flex: 0 0 50px; width: 50px; height: 50px; padding: 0; line-height: 1; }
    .hd-cari { position: relative; flex: 0 1 440px; min-width: 0; margin: 0 12px; }
    .hd-cari__kotak { display: flex; align-items: center; gap: 9px; height: 34px; padding: 0 10px; border: 1px solid rgba(128, 142, 165, .38); border-radius: 8px; background: rgba(128, 142, 165, .16); transition: border-color .15s, background-color .15s; }
    .hd-cari__kotak:hover { background: rgba(128, 142, 165, .24); }
    .hd-cari__kotak:focus-within { border-color: var(--theme-primary, #0d6efd); background: rgba(128, 142, 165, .24); }
    .hd-cari input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0; outline: 0; background: none; color: inherit; font-size: 14px; }
    .hd-cari input::placeholder { color: inherit; opacity: .72; }
    .hd-cari input::-webkit-search-cancel-button { display: none; }
    .hd-cari kbd { padding: 2px 6px; border: 1px solid rgba(128, 142, 165, .45); border-radius: 5px; background: none; color: inherit; font-size: 11px; opacity: .8; white-space: nowrap; }
    .hd-cari__tutup { display: none; border: 0; background: none; padding: 0 4px; font-size: 18px; }
    .hd-hasil { position: absolute; top: calc(100% + 8px); left: 0; right: 0; max-height: min(440px, calc(100vh - 70px)); overflow-y: auto; padding: 6px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; box-shadow: 0 14px 34px rgba(15, 23, 42, .2); }
    .hd-hasil b.kelompok { display: block; padding: 8px 10px 4px; color: #64748b; font-size: 12px; font-weight: 600; }
    .hd-hasil a { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 7px; color: #0f172a; font-size: 14px; line-height: 1.35; text-decoration: none; }
    .hd-hasil a i { flex: 0 0 20px; color: #2563eb; text-align: center; }
    .hd-hasil a span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .hd-hasil a small { flex: 0 1 auto; max-width: 48%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #64748b; }
    .hd-hasil a.pilih { background: #eff6ff; }
    .hd-hasil p { margin: 0; padding: 14px 10px; color: #64748b; font-size: 14px; }
    .hd .app-nav { display: flex; align-items: center; flex: 0 0 auto; gap: 4px; margin: 0 0 0 auto; }
    .hd .app-nav__item { position: relative; display: flex; align-items: center; justify-content: center; gap: 8px; min-width: 40px; height: 38px; padding: 0 10px; border: 0; border-radius: 8px; background: none; color: inherit; font-size: 14px; line-height: 1; text-decoration: none; transition: background-color .15s; }
    .hd .app-nav__item:hover, .hd .app-nav__item:focus, .hd .show > .app-nav__item { background-color: var(--sidebar-hover-bg, rgba(255, 255, 255, .15)); color: inherit; }
    .hd .app-nav__item:focus-visible, .hd .app-sidebar__toggle:focus-visible { outline: 2px solid var(--theme-primary, #0d6efd); outline-offset: -2px; }
    .hd .notif-lonceng .badge { position: absolute; top: 2px; right: 1px; padding: 3px 5px; font-size: 10px; }
    .hd .hd-buat { gap: 6px; height: 30px; margin: 0 4px; border-radius: 7px; background: var(--theme-primary, #0d6efd); color: #fff; font-size: 13px; font-weight: 600; }
    .hd .hd-buat:hover, .hd .hd-buat:focus, .hd .show > .hd-buat { background: var(--theme-primary-dark, #0a58ca); color: #fff; }
    .hd-akun img { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; }
    .hd-akun .huruf { width: 28px; height: 28px; border-radius: 50%; background: #dbeafe; color: #1e40af; font-size: 13px; font-weight: 700; line-height: 28px; text-align: center; }
    .hd-akun .nama { max-width: 130px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; line-height: 1.3; }
    .hd .hd-menu { min-width: 230px; max-height: calc(100vh - 70px); overflow-y: auto; padding: 6px; border-radius: 10px; color: #0f172a; }
    .hd-menu .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 9px 10px; border-radius: 7px; color: #0f172a; font-size: 14px; }
    .hd-menu .dropdown-item i { flex: 0 0 20px; color: #2563eb; text-align: center; }
    .hd-menu .dropdown-item:hover, .hd-menu .dropdown-item:focus { background: #eff6ff; color: #0f172a; }
    .hd-menu .dropdown-item.keluar, .hd-menu .dropdown-item.keluar i { color: #c62828; }
    .hd-menu__kepala { padding: 8px 10px 10px; margin-bottom: 6px; border-bottom: 1px solid #e2e8f0; font-size: 14px; line-height: 1.4; overflow-wrap: anywhere; }
    .hd-menu__kepala small { display: block; color: #64748b; }
    .hd-warna { display: flex; align-items: center; gap: 8px; margin: 6px 0; padding: 10px; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
    .hd-warna span { flex: 1; }
    .hd-warna button { width: 22px; height: 22px; padding: 0; border: 1px solid #94a3b8; border-radius: 50%; cursor: pointer; transition: transform .15s; }
    .hd-warna button:hover { transform: scale(1.15); }
    .hd-warna button[aria-pressed=true] { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2563eb; }
    .hd .hd-hp { display: none; }
    @media (max-width: 991px) { .hd-akun .nama, .hd-cari kbd { display: none; } }
    @media (max-width: 767px) {
        .app-header.hd { padding-right: 6px; }
        .hd .app-sidebar__toggle { order: 0; flex-basis: 46px; width: 46px; }
        .hd .app-header__logo { order: 1; flex: 1 1 0; width: auto; min-width: 0; padding: 0 6px 0 2px; }
        .hd .app-nav { order: 2; gap: 0; }
        .hd .hd-hp { display: flex; }
        .hd .hd-lebar { display: none; }
        .hd .app-nav__item { min-width: 40px; padding: 0 8px; }
        .hd .hd-buat { min-width: 32px; height: 32px; margin: 0 3px; }
        .hd-cari { display: none; position: absolute; inset: 0; z-index: 2; margin: 0; padding: 7px 8px; background: var(--header-bg, #111518); }
        .hd-cari.buka { display: block; }
        .hd-cari__kotak { height: 36px; }
        .hd-cari input { font-size: 16px; }
        .hd-cari__tutup { display: block; }
        .hd-hasil { top: 52px; left: 8px; right: 8px; }
    }
    @media (max-width: 400px) { .hd .app-header__logo img.kotak + .nama { display: none; } }
</style>
<header class="app-header hd">
    <a wire:navigate href="{{ route('panel.dashboard') }}" class="app-header__logo" title="{{ $hdSitus }}">
        @if($hdLogo)
            @if($hdLogoTerang)
            {{-- Logo buatan sudah memuat namanya, kecuali bila hanya lambang --}}
            @php $hdKotak = get_option('logo_layout') === 'gambar' ? 'kotak' : ''; @endphp
            <img class="no-lazy untuk-terang {{ $hdKotak }}" src="{{ $hdLogoTerang }}" alt="{{ $hdSitus }}">
            <img class="no-lazy untuk-gelap {{ $hdKotak }}" src="{{ $hdLogo }}" alt="{{ $hdSitus }}">
            @else
            <img src="{{ $hdLogo }}" alt="{{ $hdSitus }}" onload="this.classList.toggle('kotak', this.naturalWidth < this.naturalHeight * 1.7)">
            @endif
        @else
            <span class="inisial" aria-hidden="true">{{ Str::upper(mb_substr($hdSitus, 0, 1)) }}</span>
        @endif
        <span class="nama" @if($hdLogo) aria-hidden="true" @endif>{{ $hdSitus }}</span>
    </a>
    <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="Buka atau tutup menu samping"></a>

    <div class="hd-cari" data-cari data-url="{{ route('panel.search') }}" role="search">
        <div class="hd-cari__kotak">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" placeholder="Cari menu atau konten" aria-label="Cari menu atau konten" autocomplete="off" spellcheck="false" maxlength="80" role="combobox" aria-expanded="false" aria-controls="hd-hasil">
            <kbd aria-hidden="true">Ctrl K</kbd>
            <button type="button" class="hd-cari__tutup" data-cari-tutup aria-label="Tutup pencarian"><i class="fa fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="hd-hasil" id="hd-hasil" role="listbox" hidden></div>
    </div>

    <ul class="app-nav">
        <li class="hd-hp"><button type="button" class="app-nav__item" data-cari-buka aria-label="Cari menu atau konten"><i class="fa fa-search fa-lg" aria-hidden="true"></i></button></li>
        @if($hdTambah->isNotEmpty())
            <li class="dropdown">
                <button type="button" class="app-nav__item hd-buat" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Buat konten baru"><i class="fa fa-plus" aria-hidden="true"></i><span class="hd-lebar">Buat</span></button>
                <div class="dropdown-menu dropdown-menu-right hd-menu">
                    @foreach($hdTambah as $m)<a wire:navigate class="dropdown-item" href="{{ route($m->name . '.create') }}"><i class="fa {{ $m->icon }}" aria-hidden="true"></i> {{ $m->title }}</a>@endforeach
                </div>
            </li>
        @endif
        <li class="hd-lebar"><a class="app-nav__item" href="{{ url('/') }}" target="_blank" rel="noopener" title="Lihat website" aria-label="Lihat website"><i class="fa fa-external-link fa-lg" aria-hidden="true"></i></a></li>
        @include('cms::backend.layout.notif')
        @if($hdUser)
            <li class="dropdown">
                <button type="button" class="app-nav__item hd-akun" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Menu akun">@if($hdUser->photo && media_exists($hdUser->photo))<img src="{{ $hdUser->photo_user }}" alt="">@else<span class="huruf" aria-hidden="true">{{ Str::upper(mb_substr($hdUser->name, 0, 1)) }}</span>@endif<span class="nama">{{ $hdUser->name }}</span><i class="fa fa-angle-down hd-lebar" aria-hidden="true"></i></button>
                <div class="dropdown-menu dropdown-menu-right hd-menu">
                    <div class="hd-menu__kepala"><strong>{{ $hdUser->name }}</strong><small>{{ $hdUser->email }}</small></div>
                    <a class="dropdown-item hd-hp" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i> Lihat website</a>
                    <a wire:navigate class="dropdown-item" href="{{ route('user.account') }}"><i class="fa fa-user" aria-hidden="true"></i> Akun saya</a>
                    @if($hdUser->isAdmin() && \Leazycms\Web\Support\TenantReview::kunci() === 'terbuka')
                        <a wire:navigate class="dropdown-item" href="{{ route('setting') }}"><i class="fa fa-gear" aria-hidden="true"></i> Pengaturan</a>
                    @endif
                    <div class="hd-warna"><span>Warna</span>
                        @foreach(['dark' => ['Gelap', '#1D2327'], 'navy' => ['Biru tua', '#1e293b'], 'purple' => ['Ungu', '#4c1d95'], 'forest' => ['Hijau', '#064e3b'], 'light' => ['Terang', '#ffffff']] as $k => [$n, $w])
                            <button type="button" data-warna="{{ $k }}" style="background:{{ $w }}" title="{{ $n }}" aria-label="Warna {{ $n }}" aria-pressed="false"></button>
                        @endforeach
                    </div>
                    <a class="dropdown-item keluar" href="javascript:void(0)" onclick="confirmLogout(event)"><i class="fa fa-sign-out" aria-hidden="true"></i> Keluar</a>
                </div>
            </li>
        @endif
    </ul>
</header>
<script>
    /* Berjalan lagi di setiap navigasi SPA. CmsSpa sudah melepas pendengar halaman sebelumnya, jadi jangan diberi penanda "sudah dipasang". */
    (function () {
        var tunggu, minta, konten = [], keadaan = '';
        function kotak() { return document.querySelector('[data-cari]'); }
        function isian() { return kotak().querySelector('input'); }
        function hasil() { return document.getElementById('hd-hasil'); }
        function polos(t) { return t.replace(/\s+/g, ' ').trim(); }

        function menu(kata) {
            var ada = {}, daftar = [];
            document.querySelectorAll('.app-sidebar .app-menu a[href]').forEach(function (a) {
                var alamat = a.getAttribute('href');
                if (!alamat || alamat === '#' || alamat.indexOf('javascript:') === 0 || ada[a.href]) { return; }
                var induk = a.closest('.treeview'), label = induk && induk.querySelector('.app-menu__label');
                var item = { judul: polos((a.querySelector('.app-menu__label') || a).textContent), ket: label ? polos(label.textContent) : '', url: a.href, spa: a.hasAttribute('wire:navigate') };
                var ikon = a.querySelector('i');
                item.ikon = ikon ? (ikon.className.match(/fa-[\w-]+/g) || []).join(' ') : 'fa-angle-right';
                var teks = (item.judul + ' ' + item.ket + ' ' + (a.dataset.cariJuga || '')).toLowerCase();
                if (!item.judul || !kata.every(function (k) { return teks.indexOf(k) > -1; })) { return; }
                ada[a.href] = 1;
                item.awal = item.judul.toLowerCase().indexOf(kata[0]) > -1 ? 0 : 1;
                daftar.push(item);
            });
            return daftar.sort(function (a, b) { return a.awal - b.awal; }).slice(0, 6);
        }
        function baris(r) {
            var a = document.createElement('a'), i = document.createElement('i'), s = document.createElement('span');
            a.href = r.url; a.setAttribute('role', 'option');
            if (r.spa) { a.setAttribute('data-spa', ''); }
            i.className = 'fa ' + r.ikon; i.setAttribute('aria-hidden', 'true');
            s.textContent = r.judul; a.append(i, s);
            if (r.ket) { var k = document.createElement('small'); k.textContent = r.ket; a.append(k); }
            return a;
        }
        function tampil() {
            var q = isian().value.trim().toLowerCase(), h = hasil();
            h.textContent = '';
            if (!q) { tutup(); return; }
            var m = menu(q.split(/\s+/));
            [['Menu', m], ['Konten', konten]].forEach(function (g) {
                if (!g[1].length) { return; }
                var b = document.createElement('b'); b.className = 'kelompok'; b.textContent = g[0]; h.append(b);
                g[1].forEach(function (r) { h.append(baris(r)); });
            });
            var pesan = keadaan === 'galat' ? 'Konten belum bisa dicari. Periksa koneksi lalu coba lagi.'
                : keadaan === 'muat' ? (konten.length ? '' : 'Mencari konten…')
                : !m.length && !konten.length ? (q.length < 2 ? 'Ketik minimal 2 huruf.' : 'Tidak ada menu atau konten yang cocok.') : '';
            if (pesan) { var p = document.createElement('p'); p.textContent = pesan; h.append(p); }
            pilih(h.querySelector('a'));
            h.hidden = false; isian().setAttribute('aria-expanded', 'true');
        }
        function pilih(a) {
            hasil().querySelectorAll('a').forEach(function (x) { x.classList.toggle('pilih', x === a); x.setAttribute('aria-selected', x === a); });
            if (a) { a.scrollIntoView({ block: 'nearest' }); }
        }
        function tutup() {
            if (!kotak()) { return; }
            hasil().hidden = true; isian().setAttribute('aria-expanded', 'false');
        }
        function lipat() { tutup(); if (kotak()) { kotak().classList.remove('buka'); isian().blur(); } }
        function buka() { kotak().classList.add('buka'); isian().focus(); isian().select(); if (isian().value) { tampil(); } }
        function cari() {
            var q = isian().value.trim();
            clearTimeout(tunggu); if (minta) { minta.abort(); }
            if (q.length < 2) { konten = []; keadaan = ''; tampil(); return; }
            keadaan = 'muat'; tampil();
            tunggu = setTimeout(function () {
                var ini = minta = new AbortController();
                fetch(kotak().dataset.url + '?q=' + encodeURIComponent(q), { signal: ini.signal, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
                    .then(function (d) { konten = d.konten.map(function (r) { r.spa = true; return r; }); keadaan = ''; })
                    .catch(function (g) { if (g.name === 'AbortError') { throw g; } konten = []; keadaan = 'galat'; })
                    .then(function () { if (kotak() && document.activeElement === isian()) { tampil(); } }, function () {});
            }, 250);
        }
        function tandaiWarna() {
            var kini = localStorage.getItem('sidebar_theme_{{ $hdUser->id ?? 0 }}') || 'dark';
            document.querySelectorAll('[data-warna]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.warna === kini); });
        }
        document.addEventListener('input', function (e) { if (e.target.closest('[data-cari]')) { cari(); } });
        document.addEventListener('focusin', function (e) { if (e.target.matches('[data-cari] input') && e.target.value) { tampil(); } });
        document.addEventListener('mouseover', function (e) { var a = e.target.closest('.hd-hasil a'); if (a && !a.classList.contains('pilih')) { pilih(a); } });
        document.addEventListener('click', function (e) {
            var a = e.target.closest('.hd-hasil a'), w = e.target.closest('[data-warna]');
            if (w) { e.stopPropagation(); window.changePanelTheme(w.dataset.warna); tandaiWarna(); return; }
            if (a) {
                if (e.metaKey || e.ctrlKey || e.shiftKey) { return; }
                e.preventDefault(); lipat(); isian().value = ''; konten = [];
                if (a.hasAttribute('data-spa') && window.CmsSpa && window.Livewire && typeof window.Livewire.navigate === 'function') { window.Livewire.navigate(a.href); }
                else { window.location.assign(a.href); }
                return;
            }
            if (e.target.closest('[data-cari-buka]')) { buka(); return; }
            if (e.target.closest('[data-cari-tutup]')) { isian().value = ''; konten = []; lipat(); return; }
            if (!e.target.closest('[data-cari]')) { tutup(); }
        }, true);
        document.addEventListener('keydown', function (e) {
            if (!kotak()) { return; }
            /* Di dalam editor, Ctrl+K dipakai untuk menyisipkan tautan */
            if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k' && !(e.target.closest && e.target.closest('[contenteditable=true], .CodeMirror'))) { e.preventDefault(); buka(); return; }
            if (e.target !== isian()) { return; }
            if (e.key === 'Escape') { lipat(); return; }
            var semua = Array.from(hasil().querySelectorAll('a')), kini = semua.findIndex(function (x) { return x.classList.contains('pilih'); });
            if (hasil().hidden || !semua.length) { return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); pilih(semua[(kini + (e.key === 'ArrowDown' ? 1 : -1) + semua.length) % semua.length]); }
            else if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); semua[Math.max(kini, 0)].click(); }
        });
        function siap() { tandaiWarna(); var k = document.querySelector('.hd-cari kbd'); if (k && /Mac/.test(navigator.platform)) { k.textContent = '⌘ K'; } }
        siap();
    })();
</script>
