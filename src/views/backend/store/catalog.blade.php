{{--
    Kerangka bersama Toko Template dan Toko Plugin.

    Situs tunggal ($groups terisi): seluruh katalog ditampilkan per kategori. Pencarian, saringan,
    dan pilihan kategori berjalan di browser tanpa memuat ulang halaman.
    Multisite ($paginatedTemplates terisi): pencarian dan kategori dikirim ke toko, hasilnya dibagi per halaman.
--}}
@php
    $isTemplate = $kind === 'template';
    $isTenant = config('modules.multisite_enabled') && !is_main_domain();
    $canInstall = $isTemplate || !$isTenant;
    $noun = $isTemplate ? 'template' : 'plugin';
    $storeUrl = $isTemplate ? route('appearance.template_store') : route('admin.plugins.store');
    $grouped = is_array($groups);
@endphp

@include('cms::backend.store.base')

@push('styles')
<style>
    .toko-kepala { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .toko-kepala h1 { font-size: 1.6rem; font-weight: 700; margin: 0 0 4px; letter-spacing: -0.01em; color: var(--toko-teks); }
    .toko-kepala p { margin: 0; color: var(--toko-redup); max-width: 640px; font-size: 0.95rem; }
    .toko-kepala .toko-ringkas { margin-top: 6px; font-size: 0.85rem; }

    .toko-panel { background: #fff; border: 1px solid var(--toko-garis); border-radius: 14px; padding: 14px; margin-bottom: 24px; }
    .toko-baris { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
    .toko-cari { position: relative; flex: 1 1 280px; margin: 0; }
    .toko-cari i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .toko-cari input, .toko-pilih { width: 100%; height: 42px; border: 1px solid var(--toko-garis); border-radius: 10px; background: var(--toko-latar); padding: 0 14px 0 40px; font-size: 0.95rem; color: var(--toko-teks); transition: border-color .15s, box-shadow .15s, background .15s; }
    .toko-pilih { padding-left: 12px; flex: 0 1 220px; width: auto; }
    .toko-cari input:focus, .toko-pilih:focus { outline: none; background: #fff; border-color: var(--toko-utama); box-shadow: 0 0 0 3px color-mix(in srgb, var(--toko-utama) 18%, transparent); }
    .toko-saring { display: inline-flex; background: var(--toko-latar); border: 1px solid var(--toko-garis); border-radius: 10px; padding: 3px; gap: 2px; flex-wrap: wrap; }
    .toko-saring button { border: 0; background: transparent; color: var(--toko-redup); font-weight: 600; font-size: 0.85rem; padding: 7px 14px; border-radius: 8px; cursor: pointer; }
    .toko-saring button[aria-pressed="true"] { background: #fff; color: var(--toko-teks); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .toko-chip-baris { display: flex; gap: 8px; overflow-x: auto; padding: 12px 2px 2px; margin-top: 12px; border-top: 1px solid #f1f5f9; scrollbar-width: thin; }
    .toko-chip { flex: 0 0 auto; border: 1px solid var(--toko-garis); background: #fff; color: #334155; border-radius: 999px; padding: 6px 14px; font-size: 0.85rem; font-weight: 600; cursor: pointer; white-space: nowrap; transition: all .15s; }
    .toko-chip span { color: #94a3b8; font-weight: 500; margin-left: 4px; }
    .toko-chip:hover { border-color: var(--toko-utama); color: var(--toko-utama); }
    .toko-chip[aria-pressed="true"] { background: var(--toko-utama); border-color: var(--toko-utama); color: #fff; }
    .toko-chip[aria-pressed="true"] span { color: rgba(255, 255, 255, .8); }
    .toko-tombol-cari { height: 42px; }

    .toko-bagian { margin-bottom: 32px; }
    .toko-bagian-kepala { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    .toko-bagian-kepala h2 { font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--toko-teks); }
    .toko-bagian-kepala h2 span { font-size: 0.8rem; font-weight: 600; color: var(--toko-redup); background: #f1f5f9; border-radius: 999px; padding: 2px 9px; margin-left: 6px; vertical-align: middle; }
    .toko-lihat { border: 0; background: none; color: var(--toko-utama); font-weight: 600; font-size: 0.9rem; cursor: pointer; padding: 4px 0; white-space: nowrap; }
    .toko-lihat:hover { text-decoration: underline; }

    .toko-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
    .toko-kartu { display: flex; flex-direction: column; background: #fff; border: 1px solid var(--toko-garis); border-radius: 14px; overflow: hidden; transition: box-shadow .2s, border-color .2s, transform .2s; }
    .toko-kartu:hover { border-color: #cbd5e1; box-shadow: 0 12px 28px -12px rgba(15, 23, 42, .25); transform: translateY(-2px); }
    .toko-kartu[hidden], .toko-bagian[hidden] { display: none; }
    .toko-gambar { position: relative; display: block; aspect-ratio: 16 / 10; background: #f1f5f9; overflow: hidden; }
    .toko-gambar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
    .toko-kartu:hover .toko-gambar img { transform: scale(1.03); }
    .toko-gambar-kosong { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; color: #cbd5e1; }
    .toko-status { position: absolute; top: 10px; left: 10px; background: rgba(255, 255, 255, .95); color: #047857; font-size: 0.75rem; font-weight: 700; border-radius: 999px; padding: 4px 10px; box-shadow: 0 1px 4px rgba(15, 23, 42, .15); }
    .toko-status--aktif { background: var(--toko-utama); color: #fff; }
    .toko-isi { display: flex; flex-direction: column; flex: 1; padding: 14px 16px 16px; }
    .toko-harga { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; min-height: 24px; margin-bottom: 6px; font-size: 1rem; }
    .toko-harga strong { font-weight: 700; color: var(--toko-teks); }
    .toko-harga del { color: #94a3b8; font-size: 0.85rem; }
    .toko-nama { font-size: 1.02rem; font-weight: 700; line-height: 1.35; margin: 0 0 4px; }
    .toko-nama a { color: var(--toko-teks); text-decoration: none; }
    .toko-nama a:hover { color: var(--toko-utama); }
    .toko-meta { margin: 0 0 8px; font-size: 0.8rem; color: var(--toko-redup); }
    .toko-meta span + span::before { content: "·"; margin: 0 6px; }
    .toko-desk { margin: 0 0 14px; font-size: 0.87rem; line-height: 1.5; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.6em; }
    .toko-aksi { display: flex; gap: 8px; margin-top: auto; }
    .toko-aksi .toko-tombol--garis:first-child { flex: 1; }

    .toko-kosong { text-align: center; background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 48px 20px; color: var(--toko-redup); }
    .toko-kosong i { font-size: 2rem; color: #cbd5e1; margin-bottom: 10px; display: block; }
    .toko-kosong h3 { font-size: 1.05rem; font-weight: 700; color: var(--toko-teks); margin: 0 0 4px; }
    .toko-kosong p { margin: 0 0 14px; }
    .toko-kosong .toko-tombol { display: inline-flex; }

    @media (max-width: 576px) {
        .toko-kepala h1 { font-size: 1.35rem; }
        .toko-saring { width: 100%; }
        .toko-saring button { flex: 1; padding: 7px 8px; }
        .toko-grid { gap: 14px; }
    }
</style>
@endpush

<div class="toko" data-toko data-toko-jenis="{{ $kind }}">
    <header class="toko-kepala">
        <div>
            <h1>{{ $isTemplate ? 'Toko Template' : 'Toko Plugin' }}</h1>
            <p>
                @if($isTemplate)
                    Pilih tampilan baru untuk situs Anda. Template gratis bisa langsung dipasang. Template premium cukup dibeli sekali untuk domain ini.
                @else
                    Tambahkan fitur ke situs Anda. Plugin gratis bisa langsung dipasang. Plugin premium cukup dibeli sekali untuk domain ini.
                @endif
            </p>
            @if($grouped && $total > 0)
                <p class="toko-ringkas">{{ $total }} {{ $noun }} dalam {{ count($groups) }} kategori</p>
            @endif
        </div>
        <a href="{{ $isTemplate ? route('appearance') : route('admin.plugins') }}" class="toko-tombol toko-tombol--garis">
            <i class="fa fa-arrow-left"></i> {{ $isTemplate ? 'Template terpasang' : 'Plugin terpasang' }}
        </a>
    </header>

    <div class="toko-info" data-toko-info hidden>
        <span><i class="fa fa-info-circle"></i> Halaman pembayaran dibuka di tab baru. Setelah pembayaran berhasil, muat ulang halaman ini untuk memasang {{ $noun }}.</span>
        <button type="button" class="toko-tombol toko-tombol--garis" data-toko-muat-ulang><i class="fa fa-refresh"></i> Muat ulang</button>
    </div>

    @if($grouped)
        @if($total > 0)
            <div class="toko-panel">
                <div class="toko-baris">
                    <label class="toko-cari">
                        <i class="fa fa-search"></i>
                        <input type="search" data-toko-cari placeholder="Cari {{ $noun }} menurut nama, pembuat, atau kategori" value="{{ request('cari', request('search')) }}" aria-label="Cari {{ $noun }}">
                    </label>
                    <div class="toko-saring" role="group" aria-label="Saring menurut harga">
                        <button type="button" data-toko-saring="semua" aria-pressed="true">Semua</button>
                        <button type="button" data-toko-saring="gratis" aria-pressed="false">Gratis</button>
                        <button type="button" data-toko-saring="premium" aria-pressed="false">Premium</button>
                        <button type="button" data-toko-saring="terpasang" aria-pressed="false">Terpasang</button>
                    </div>
                </div>
                @if(count($groups) > 1)
                    <div class="toko-chip-baris" role="group" aria-label="Pilih kategori">
                        <button type="button" class="toko-chip" data-toko-kategori="" aria-pressed="true">Semua kategori</button>
                        @foreach($groups as $group)
                            <button type="button" class="toko-chip" data-toko-kategori="{{ $group['key'] }}" aria-pressed="false">
                                {{ $group['name'] }}<span>{{ count($group['items']) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @foreach($groups as $group)
                <section class="toko-bagian" data-toko-bagian="{{ $group['key'] }}" aria-labelledby="toko-{{ $group['key'] }}">
                    <div class="toko-bagian-kepala">
                        <h2 id="toko-{{ $group['key'] }}">{{ $group['name'] }}<span data-toko-jumlah>{{ count($group['items']) }}</span></h2>
                        <button type="button" class="toko-lihat" data-toko-lihat="{{ $group['key'] }}" hidden>Lihat semua <i class="fa fa-angle-right"></i></button>
                    </div>
                    <div class="toko-grid">
                        @foreach($group['items'] as $item)
                            @include('cms::backend.store.card')
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="toko-kosong" data-toko-kosong hidden>
                <i class="fa fa-search"></i>
                <h3>Tidak ada {{ $noun }} yang cocok</h3>
                <p>Coba kata lain, atau tampilkan semua {{ $noun }}.</p>
                <button type="button" class="toko-tombol toko-tombol--garis" data-toko-reset>Tampilkan semua</button>
            </div>
        @else
            <div class="toko-kosong">
                <i class="fa fa-cloud"></i>
                <h3>Belum ada {{ $noun }} yang bisa ditampilkan</h3>
                <p>Toko belum bisa dihubungi atau katalognya masih kosong. Coba lagi beberapa saat.</p>
                <a href="{{ $storeUrl }}" class="toko-tombol toko-tombol--garis"><i class="fa fa-refresh"></i> Coba lagi</a>
            </div>
        @endif
    @else
        <form action="{{ $storeUrl }}" method="GET" class="toko-panel toko-baris">
            <label class="toko-cari">
                <i class="fa fa-search"></i>
                <input type="search" name="search" placeholder="Cari {{ $noun }}" value="{{ request('search') }}" aria-label="Cari {{ $noun }}">
            </label>
            @if(!$tenantCategory && count($categories ?? []) > 0)
                <select name="category" class="toko-pilih" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') == $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="toko-tombol toko-tombol--utama toko-tombol-cari" style="flex: 0 0 auto;"><i class="fa fa-search"></i> Cari</button>
        </form>

        @if(count($paginatedTemplates) > 0)
            <div class="toko-grid">
                @foreach($paginatedTemplates as $item)
                    @include('cms::backend.store.card')
                @endforeach
            </div>
            <div class="d-flex justify-content-center mt-4">
                {{ $paginatedTemplates->links('pagination::bootstrap-4') }}
            </div>
        @else
            <div class="toko-kosong">
                <i class="fa fa-search"></i>
                <h3>Tidak ada {{ $noun }}</h3>
                <p>Ubah kata pencarian atau periksa sambungan ke toko.</p>
                @if(request('search') || request('category'))
                    <a href="{{ $storeUrl }}" class="toko-tombol toko-tombol--garis">Tampilkan semua</a>
                @endif
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
// Saringan hanya ada di tampilan per kategori (situs tunggal).
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-toko]');
    var kotakCari = root && root.querySelector('[data-toko-cari]');
    if (!kotakCari || root.dataset.tokoSaringSiap) return;
    root.dataset.tokoSaringSiap = '1';

    var bagian = Array.prototype.slice.call(root.querySelectorAll('[data-toko-bagian]'));
    var kosong = root.querySelector('[data-toko-kosong]');
    var params = new URLSearchParams(window.location.search);
    var keadaan = { cari: kotakCari.value.trim().toLowerCase(), saring: 'semua', kategori: params.get('kategori') || '' };

    if (keadaan.kategori && !root.querySelector('[data-toko-bagian="' + CSS.escape(keadaan.kategori) + '"]')) {
        keadaan.kategori = '';
    }

    // Jumlah kolom dihitung dari lebar toko, bukan dari grid, karena grid di kategori yang tersembunyi tidak punya ukuran.
    // Angka 250 sama dengan lebar minimum kartu di CSS .toko-grid.
    function kolom() {
        var jarak = parseFloat(getComputedStyle(root.querySelector('.toko-grid')).columnGap) || 0;
        return Math.max(1, Math.floor((root.clientWidth + jarak) / (250 + jarak)));
    }

    function cocok(kartu) {
        if (keadaan.cari && kartu.dataset.cari.indexOf(keadaan.cari) === -1) return false;
        if (keadaan.saring === 'terpasang') return kartu.dataset.terpasang === '1';
        return keadaan.saring === 'semua' || kartu.dataset.jenis === keadaan.saring;
    }

    function simpanAlamat() {
        var url = new URL(window.location.href);
        url.searchParams.delete('search');
        keadaan.kategori ? url.searchParams.set('kategori', keadaan.kategori) : url.searchParams.delete('kategori');
        keadaan.cari ? url.searchParams.set('cari', kotakCari.value.trim()) : url.searchParams.delete('cari');
        history.replaceState(history.state, '', url);
    }

    function tampilkan() {
        // Tanpa saringan apa pun, tiap kategori cukup menampilkan satu baris. Sisanya lewat "Lihat semua".
        var ringkas = !keadaan.cari && keadaan.saring === 'semua' && !keadaan.kategori && bagian.length > 1;
        var adaHasil = false;
        var batas = ringkas ? Math.max(kolom(), 2) : Infinity;

        bagian.forEach(function (sec) {
            var kartu = sec.querySelectorAll('[data-toko-kartu]');
            var tampil = 0;
            var cocokSemua = 0;
            kartu.forEach(function (k) {
                var ok = cocok(k);
                if (ok) cocokSemua++;
                k.hidden = !(ok && tampil < batas);
                if (!k.hidden) tampil++;
            });
            var terlihat = (!keadaan.kategori || sec.dataset.tokoBagian === keadaan.kategori) && cocokSemua > 0;
            sec.hidden = !terlihat;
            sec.querySelector('[data-toko-jumlah]').textContent = cocokSemua;
            var lihat = sec.querySelector('[data-toko-lihat]');
            lihat.hidden = !(ringkas && cocokSemua > tampil);
            lihat.innerHTML = 'Lihat semua ' + cocokSemua + ' <i class="fa fa-angle-right"></i>';
            if (terlihat) adaHasil = true;
        });

        kosong.hidden = adaHasil;
        root.querySelectorAll('[data-toko-saring]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tokoSaring === keadaan.saring)); });
        root.querySelectorAll('[data-toko-kategori]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tokoKategori === keadaan.kategori)); });
        simpanAlamat();
    }

    function pilihKategori(key) {
        keadaan.kategori = key;
        tampilkan();
        var panel = root.querySelector('.toko-panel');
        if (panel && panel.getBoundingClientRect().top < 0) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    kotakCari.addEventListener('input', function () { keadaan.cari = kotakCari.value.trim().toLowerCase(); tampilkan(); });
    root.querySelectorAll('[data-toko-saring]').forEach(function (b) {
        b.addEventListener('click', function () { keadaan.saring = b.dataset.tokoSaring; tampilkan(); });
    });
    root.querySelectorAll('[data-toko-kategori]').forEach(function (b) {
        b.addEventListener('click', function () { pilihKategori(b.dataset.tokoKategori); });
    });
    root.querySelectorAll('[data-toko-lihat]').forEach(function (b) {
        b.addEventListener('click', function () { pilihKategori(b.dataset.tokoLihat); });
    });
    root.querySelector('[data-toko-reset]').addEventListener('click', function () {
        kotakCari.value = '';
        keadaan = { cari: '', saring: 'semua', kategori: '' };
        tampilkan();
    });

    // Jumlah kolom berubah saat jendela diubah ukurannya. Pendengar lama dilepas karena navigasi SPA memakai jendela yang sama.
    if (window.__tokoUkuran) window.removeEventListener('resize', window.__tokoUkuran);
    var jeda;
    window.__tokoUkuran = function () {
        if (!document.body.contains(root)) return window.removeEventListener('resize', window.__tokoUkuran);
        clearTimeout(jeda);
        jeda = setTimeout(tampilkan, 120);
    };
    window.addEventListener('resize', window.__tokoUkuran);

    tampilkan();
});
</script>
@include('cms::backend.layout.js')
@endpush
