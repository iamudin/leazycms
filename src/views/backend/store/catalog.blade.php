{{--
    Kerangka bersama Toko Template dan Toko Plugin, untuk situs tunggal maupun multisite.
    Variabel: $kind, $items (hasil PanelController::storeItems), $tabs (kategori beserta jumlahnya).
    Seluruh katalog dikirim sekali; tab, pencarian, saringan, dan urutan berjalan di browser.
--}}
@php
    $isTemplate = $kind === 'template';
    $isTenant = config('modules.multisite_enabled') && !is_main_domain();
    $canInstall = $isTemplate || !$isTenant;
    $noun = $isTemplate ? 'template' : 'plugin';
    $storeUrl = $isTemplate ? route('appearance.template_store') : route('admin.plugins.store');
    $total = count($items);
    // Alamat lama memakai ?category=Nama dan ?search=
    $tabAwal = request('kategori') ?: Str::slug((string) request('category'));
    $saringan = ['semua' => 'Semua', 'gratis' => 'Gratis', 'premium' => 'Premium', 'terpasang' => 'Terpasang'];
@endphp

@include('cms::backend.store.base')

@push('styles')
<style>
    .toko-kepala { display: flex; justify-content: space-between; align-items: center; gap: 16px 24px; flex-wrap: wrap; margin-bottom: 20px; padding: 24px; border-radius: 18px; border: 1px solid color-mix(in srgb, var(--toko-utama) 16%, var(--toko-garis)); background: color-mix(in srgb, var(--toko-utama) 7%, #fff); }
    .toko-kepala h1 { font-size: 1.65rem; font-weight: 700; margin: 0 0 4px; letter-spacing: -0.01em; color: var(--toko-teks); }
    .toko-kepala p { margin: 0; color: #475569; max-width: 62ch; font-size: 0.95rem; line-height: 1.55; }
    .toko-kepala > div { flex: 1 1 320px; }

    .toko-panel { background: #fff; border: 1px solid var(--toko-garis); border-radius: 16px; margin-bottom: 18px; overflow: hidden; }
    .toko-tab-baris { position: relative; display: flex; flex-wrap: wrap; gap: 0 4px; padding: 0 12px; border-bottom: 1px solid var(--toko-garis); }
    .toko-tab { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 8px; border: 0; border-bottom: 3px solid transparent; background: none; color: var(--toko-redup); font-weight: 600; font-size: 0.92rem; padding: 14px 12px 11px; cursor: pointer; white-space: nowrap; transition: color .15s, border-color .15s; }
    .toko-tab span { font-size: 0.75rem; font-weight: 700; min-width: 24px; text-align: center; background: #f1f5f9; color: #475569; border-radius: 999px; padding: 2px 8px; font-variant-numeric: tabular-nums; }
    .toko-tab:hover { color: var(--toko-teks); }
    .toko-tab[aria-selected="true"] { color: var(--toko-utama); border-bottom-color: var(--toko-utama); }
    .toko-tab[aria-selected="true"] span { background: var(--toko-utama); color: #fff; }
    .toko-tab:focus-visible, .toko-saring button:focus-visible, .toko-tombol:focus-visible, .toko-kartu a:focus-visible { outline: 2px solid var(--toko-utama); outline-offset: -2px; }

    .toko-baris { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; padding: 14px; }
    .toko-cari { position: relative; flex: 1 1 260px; margin: 0; }
    .toko-cari i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #64748b; pointer-events: none; }
    .toko-cari input, .toko-urut { height: 42px; border: 1px solid var(--toko-garis); border-radius: 10px; background: var(--toko-latar); font-size: 0.92rem; color: var(--toko-teks); transition: border-color .15s, box-shadow .15s, background .15s; }
    .toko-cari input { width: 100%; padding: 0 14px 0 40px; }
    .toko-urut { padding: 0 10px; flex: 0 1 auto; }
    .toko-cari input:focus, .toko-urut:focus { outline: none; background: #fff; border-color: var(--toko-utama); box-shadow: 0 0 0 3px color-mix(in srgb, var(--toko-utama) 18%, transparent); }
    .toko-saring { display: inline-flex; background: var(--toko-latar); border: 1px solid var(--toko-garis); border-radius: 10px; padding: 3px; gap: 2px; }
    .toko-saring button { border: 0; background: transparent; color: var(--toko-redup); font-weight: 600; font-size: 0.85rem; padding: 7px 12px; border-radius: 8px; cursor: pointer; white-space: nowrap; }
    .toko-saring button span { font-weight: 500; margin-left: 3px; font-variant-numeric: tabular-nums; }
    .toko-saring button[aria-pressed="true"] { background: #fff; color: var(--toko-teks); box-shadow: 0 1px 3px rgba(15, 23, 42, .14); }

    .toko-hasil { margin: 0 2px 14px; font-size: 0.88rem; color: var(--toko-redup); }

    .toko-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 20px; }
    .toko-kartu { display: flex; flex-direction: column; background: #fff; border: 1px solid var(--toko-garis); border-radius: 16px; overflow: hidden; transition: box-shadow .2s, border-color .2s; }
    .toko-kartu:hover { border-color: #cbd5e1; box-shadow: 0 14px 30px -14px rgba(15, 23, 42, .28); }
    .toko-kartu[hidden] { display: none; }
    .toko-gambar { position: relative; display: block; aspect-ratio: 16 / 10; background: #f1f5f9; overflow: hidden; }
    .toko-gambar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .toko-gambar-kosong { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; color: #cbd5e1; }
    .toko-status, .toko-diskon { position: absolute; top: 10px; font-size: 0.75rem; font-weight: 700; border-radius: 999px; padding: 4px 10px; box-shadow: 0 1px 4px rgba(15, 23, 42, .15); }
    .toko-status { left: 10px; background: #fff; color: #047857; }
    .toko-status--aktif { background: #047857; color: #fff; }
    .toko-diskon { right: 10px; background: #c2410c; color: #fff; }
    .toko-isi { display: flex; flex-direction: column; flex: 1; padding: 14px 16px 16px; }
    .toko-kategori { margin: 0 0 4px; font-size: 0.78rem; font-weight: 600; color: var(--toko-utama); }
    .toko-nama { font-size: 1.05rem; font-weight: 700; line-height: 1.35; margin: 0 0 2px; overflow-wrap: anywhere; }
    .toko-nama a { color: var(--toko-teks); text-decoration: none; }
    .toko-nama a:hover { color: var(--toko-utama); }
    .toko-meta { margin: 0 0 8px; font-size: 0.8rem; color: var(--toko-redup); }
    .toko-meta span + span::before { content: "·"; margin: 0 6px; }
    .toko-baru { margin: 0 0 8px; }
    .toko-desk { margin: 0 0 14px; font-size: 0.87rem; line-height: 1.5; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .toko-kaki { margin-top: auto; padding-top: 12px; border-top: 1px solid #f1f5f9; }
    .toko-harga { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; min-height: 26px; margin-bottom: 10px; font-size: 1.05rem; }
    .toko-harga strong { font-weight: 700; color: var(--toko-teks); font-variant-numeric: tabular-nums; }
    .toko-harga .toko-harga-gratis { color: #047857; }
    .toko-harga del { color: #64748b; font-size: 0.85rem; }
    .toko-aksi { display: flex; gap: 8px; }
    .toko-aksi .toko-tombol--garis:first-child { flex: 1; }

    .toko-kosong { text-align: center; background: #fff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px 20px; color: var(--toko-redup); }
    .toko-kosong[hidden] { display: none; }
    .toko-kosong i { font-size: 2rem; color: #94a3b8; margin-bottom: 10px; display: block; }
    .toko-kosong h3 { font-size: 1.05rem; font-weight: 700; color: var(--toko-teks); margin: 0 0 4px; }
    .toko-kosong p { margin: 0 0 14px; }
    .toko-kosong .toko-tombol { display: inline-flex; }
    .toko-kosong .toko-tombol i { font-size: inherit; margin: 0; color: inherit; display: inline; }

    @media (max-width: 576px) {
        .toko-tab-baris { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .toko-tab-baris::-webkit-scrollbar { display: none; }
        .toko-kepala { padding: 18px; }
        .toko-kepala h1 { font-size: 1.35rem; }
        .toko-saring { width: 100%; overflow-x: auto; }
        .toko-saring button { flex: 1 0 auto; padding: 7px 5px; font-size: 0.8rem; }
        .toko-urut { flex: 1 1 100%; }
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
                @elseif($isTenant)
                    Aktifkan fitur yang sudah disediakan admin induk untuk situs Anda.
                @else
                    Tambahkan fitur ke situs Anda. Plugin gratis bisa langsung dipasang. Plugin premium cukup dibeli sekali untuk domain ini.
                @endif
            </p>
        </div>
        <a wire:navigate href="{{ $isTemplate ? route('appearance') : route('admin.plugins') }}" class="toko-tombol toko-tombol--garis">
            <i class="fa fa-arrow-left"></i> {{ $isTemplate ? 'Template terpasang' : 'Plugin terpasang' }}
        </a>
    </header>

    <div class="toko-info" data-toko-info hidden>
        <span><i class="fa fa-info-circle"></i> Halaman pembayaran dibuka di tab baru. Setelah pembayaran berhasil, muat ulang daftar ini untuk memasang {{ $noun }}.</span>
        <button type="button" class="toko-tombol toko-tombol--garis" data-toko-muat-ulang><i class="fa fa-refresh"></i> Muat ulang</button>
    </div>

    @if($total > 0)
        <div class="toko-panel">
            <div class="toko-tab-baris" role="tablist" aria-label="Kategori {{ $noun }}">
                <button type="button" class="toko-tab" role="tab" id="toko-tab-semua" aria-controls="toko-daftar" aria-selected="true" data-toko-tab="">Semua <span>{{ $total }}</span></button>
                @foreach($tabs as $tab)
                    <button type="button" class="toko-tab" role="tab" id="toko-tab-{{ $tab['key'] }}" aria-controls="toko-daftar" aria-selected="false" tabindex="-1" data-toko-tab="{{ $tab['key'] }}">{{ $tab['name'] }} <span>{{ $tab['count'] }}</span></button>
                @endforeach
            </div>
            <div class="toko-baris">
                <label class="toko-cari">
                    <i class="fa fa-search"></i>
                    <input type="search" data-toko-cari placeholder="Cari nama, pembuat, atau kategori" value="{{ request('cari', request('search')) }}" aria-label="Cari {{ $noun }}">
                </label>
                <div class="toko-saring" role="group" aria-label="Saring {{ $noun }}">
                    @foreach($saringan as $kunci => $nama)
                        <button type="button" data-toko-saring="{{ $kunci }}" aria-pressed="{{ $kunci === 'semua' ? 'true' : 'false' }}">{{ $nama }}<span></span></button>
                    @endforeach
                </div>
                <select class="toko-urut" data-toko-urut aria-label="Urutkan">
                    <option value="">Urutan toko</option>
                    <option value="nama">Nama A-Z</option>
                    <option value="murah">Harga terendah</option>
                    <option value="mahal">Harga tertinggi</option>
                </select>
            </div>
        </div>

        <p class="toko-hasil" data-toko-hasil aria-live="polite">{{ $total }} {{ $noun }}</p>

        <div class="toko-grid" id="toko-daftar" role="tabpanel" aria-labelledby="toko-tab-semua" data-toko-tab-awal="{{ $tabAwal }}">
            @foreach($items as $item)
                @include('cms::backend.store.card')
            @endforeach
        </div>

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
            <p>{{ !$canInstall ? 'Admin induk belum memasang plugin dari toko, atau toko belum bisa dihubungi.' : 'Toko belum bisa dihubungi atau katalognya masih kosong. Coba lagi beberapa saat.' }}</p>
            <a wire:navigate href="{{ $storeUrl }}" class="toko-tombol toko-tombol--garis"><i class="fa fa-refresh"></i> Coba lagi</a>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-toko]');
    var cari = root && root.querySelector('[data-toko-cari]');
    if (!cari || root.dataset.tokoSaringSiap) return;
    root.dataset.tokoSaringSiap = '1';

    var daftar = root.querySelector('#toko-daftar');
    var kartu = Array.prototype.slice.call(daftar.querySelectorAll('[data-toko-kartu]'));
    var tab = Array.prototype.slice.call(root.querySelectorAll('[data-toko-tab]'));
    var saring = Array.prototype.slice.call(root.querySelectorAll('[data-toko-saring]'));
    var urut = root.querySelector('[data-toko-urut]');
    var barisTab = root.querySelector('.toko-tab-baris');
    var params = new URLSearchParams(window.location.search);
    var satuan = root.dataset.tokoJenis;

    // Nilai dari alamat hanya dipakai bila memang ada pilihannya
    function sah(nilai, pilihan, kunci) {
        return pilihan.some(function (b) { return b.dataset[kunci] === nilai; }) ? nilai : null;
    }
    var pilih = {
        tab: sah(daftar.dataset.tokoTabAwal, tab, 'tokoTab') || '',
        saring: sah(params.get('tampil'), saring, 'tokoSaring') || 'semua'
    };
    urut.value = params.get('urut') || '';
    if (urut.selectedIndex < 0) urut.value = '';

    function cocokTab(k, nilai) { return !nilai || k.dataset.kategori.split(' ').indexOf(nilai) > -1; }
    function cocokSaring(k, nilai) {
        return nilai === 'semua' || (nilai === 'terpasang' ? k.dataset.terpasang === '1' : k.dataset.jenis === nilai);
    }

    function simpanAlamat() {
        var url = new URL(window.location.href);
        ['search', 'category', 'page'].forEach(function (lama) { url.searchParams.delete(lama); });
        var isi = { kategori: pilih.tab, cari: cari.value.trim(), tampil: pilih.saring === 'semua' ? '' : pilih.saring, urut: urut.value };
        Object.keys(isi).forEach(function (k) { isi[k] ? url.searchParams.set(k, isi[k]) : url.searchParams.delete(k); });
        if (url.href !== window.location.href) history.replaceState(history.state, '', url);
    }

    function tampilkan() {
        var kata = cari.value.trim().toLowerCase().split(/\s+/);
        var ditemukan = kartu.filter(function (k) { return kata.every(function (w) { return k.dataset.cari.indexOf(w) > -1; }); });
        var jumlah = 0;
        kartu.forEach(function (k) {
            k.hidden = !(ditemukan.indexOf(k) > -1 && cocokTab(k, pilih.tab) && cocokSaring(k, pilih.saring));
            if (!k.hidden) jumlah++;
        });

        // Angka di tab dan saringan mengikuti pilihan lain, jadi selalu sama dengan jumlah yang akan tampil bila diklik
        tab.forEach(function (b) {
            var aktif = b.dataset.tokoTab === pilih.tab;
            b.setAttribute('aria-selected', String(aktif));
            b.tabIndex = aktif ? 0 : -1;
            b.querySelector('span').textContent = ditemukan.filter(function (k) { return cocokTab(k, b.dataset.tokoTab) && cocokSaring(k, pilih.saring); }).length;
            if (aktif) {
                daftar.setAttribute('aria-labelledby', b.id);
                barisTab.scrollLeft = b.offsetLeft - (barisTab.clientWidth - b.offsetWidth) / 2;
            }
        });
        saring.forEach(function (b) {
            b.setAttribute('aria-pressed', String(b.dataset.tokoSaring === pilih.saring));
            b.querySelector('span').textContent = ' ' + ditemukan.filter(function (k) { return cocokTab(k, pilih.tab) && cocokSaring(k, b.dataset.tokoSaring); }).length;
        });

        root.querySelector('[data-toko-hasil]').textContent = jumlah === kartu.length ? jumlah + ' ' + satuan : jumlah + ' dari ' + kartu.length + ' ' + satuan;
        root.querySelector('[data-toko-kosong]').hidden = jumlah > 0;
        simpanAlamat();
    }

    function urutkan() {
        var banding = {
            nama: function (a, b) { return a.dataset.nama.localeCompare(b.dataset.nama, 'id'); },
            murah: function (a, b) { return a.dataset.harga - b.dataset.harga; },
            mahal: function (a, b) { return b.dataset.harga - a.dataset.harga; }
        }[urut.value];
        (banding ? kartu.slice().sort(banding) : kartu).forEach(function (k) { daftar.appendChild(k); });
    }

    tab.forEach(function (b, i) {
        b.addEventListener('click', function () { pilih.tab = b.dataset.tokoTab; tampilkan(); });
        b.addEventListener('keydown', function (e) {
            var tuju = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tab.length - 1 }[e.key];
            if (tuju === undefined) return;
            e.preventDefault();
            var baru = tab[(tuju + tab.length) % tab.length];
            baru.click();
            baru.focus();
        });
    });
    saring.forEach(function (b) { b.addEventListener('click', function () { pilih.saring = b.dataset.tokoSaring; tampilkan(); }); });
    cari.addEventListener('input', tampilkan);
    urut.addEventListener('change', function () { urutkan(); tampilkan(); });
    root.querySelector('[data-toko-reset]').addEventListener('click', function () {
        cari.value = '';
        pilih = { tab: '', saring: 'semua' };
        tampilkan();
    });

    // Diingat supaya tombol kembali di halaman detail membuka tab dan posisi yang sama
    daftar.addEventListener('click', function (e) {
        if (!e.target.closest('[data-toko-detail]')) return;
        try { sessionStorage.setItem('toko-asal', JSON.stringify({ url: window.location.href, y: window.scrollY })); } catch (err) { /* tidak tersedia */ }
    }, true);

    urutkan();
    tampilkan();
});
</script>
@endpush
