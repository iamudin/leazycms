{{--
    Halaman detail barang toko, dipakai Toko Template dan Toko Plugin.
    Variabel: $template (data toko + kunci _store dari PanelController::storeItems), $kind ('template' atau 'plugin').
--}}
@php
    $isTemplate = $kind === 'template';
    $isTenant = config('modules.multisite_enabled') && !is_main_domain();
    $canInstall = $isTemplate || !$isTenant;
    $noun = $isTemplate ? 'template' : 'plugin';
    $info = $template['_store'];
    $storeUrl = $isTemplate ? route('appearance.template_store') : route('admin.plugins.store');
    $images = array_values(array_unique(array_filter(array_merge([$template['thumbnail'] ?? null], (array) ($template['screenshots'] ?? [])), 'is_string')));
    $description = trim(strip_tags($template['description'] ?? ''));
@endphp

@include('cms::backend.store.base')

@push('styles')
<style>
    .toko-kembali { display: inline-flex; align-items: center; gap: 8px; color: var(--toko-redup); font-weight: 600; font-size: 0.9rem; margin-bottom: 16px; text-decoration: none !important; }
    .toko-kembali:hover { color: var(--toko-utama); }

    .toko-detail-tata { display: grid; grid-template-columns: minmax(0, 1fr) 360px; grid-template-areas: "galeri beli" "tentang beli"; gap: 24px; align-items: start; }
    .toko-galeri { grid-area: galeri; }
    .toko-beli { grid-area: beli; position: sticky; top: 80px; display: flex; flex-direction: column; gap: 16px; }
    .toko-tentang { grid-area: tentang; }

    .toko-galeri-utama { position: relative; aspect-ratio: 16 / 10; background: #f1f5f9; border: 1px solid var(--toko-garis); border-radius: 16px; overflow: hidden; }
    .toko-galeri-utama > a { position: absolute; inset: 0; display: block; cursor: zoom-in; }
    .toko-galeri-utama img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .toko-galeri-kosong { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: #cbd5e1; }
    .toko-galeri-geser { position: absolute; top: 50%; transform: translateY(-50%); width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .92); color: var(--toko-teks); box-shadow: 0 2px 8px rgba(15, 23, 42, .2); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .toko-galeri-geser:hover { background: #fff; }
    .toko-galeri-geser--kiri { left: 12px; }
    .toko-galeri-geser--kanan { right: 12px; }
    .toko-galeri-nomor { position: absolute; right: 12px; bottom: 12px; background: rgba(15, 23, 42, .7); color: #fff; font-size: 0.75rem; font-weight: 600; border-radius: 999px; padding: 3px 10px; pointer-events: none; }
    .toko-galeri-mini { display: flex; gap: 10px; margin-top: 12px; overflow-x: auto; padding-bottom: 4px; }
    .toko-galeri-mini button { flex: 0 0 auto; width: 104px; aspect-ratio: 16 / 10; padding: 0; border: 2px solid transparent; border-radius: 10px; overflow: hidden; background: #f1f5f9; cursor: pointer; opacity: .7; transition: opacity .15s, border-color .15s; }
    .toko-galeri-mini button:hover { opacity: 1; }
    .toko-galeri-mini button[aria-current="true"] { border-color: var(--toko-utama); opacity: 1; }
    .toko-galeri-mini img { width: 100%; height: 100%; object-fit: cover; object-position: top center; display: block; }

    .toko-kotak { background: #fff; border: 1px solid var(--toko-garis); border-radius: 16px; padding: 20px; }
    .toko-beli h1 { font-size: 1.45rem; font-weight: 700; line-height: 1.25; margin: 8px 0 4px; color: var(--toko-teks); }
    .toko-meta { margin: 0; font-size: 0.85rem; color: var(--toko-redup); }
    .toko-meta span + span::before { content: "·"; margin: 0 6px; }
    .toko-beli-harga { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin: 18px 0; padding: 14px 0; border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9; }
    .toko-beli-harga strong { font-size: 1.7rem; font-weight: 800; letter-spacing: -0.02em; color: var(--toko-teks); }
    .toko-beli-harga del { color: #94a3b8; }
    .toko-beli-harga .toko-label { font-size: 0.85rem; padding: 5px 10px; }
    .toko-beli-aksi { display: flex; flex-direction: column; gap: 10px; }
    .toko-beli-aksi .toko-tombol { flex: none; }
    .toko-catatan { margin: 14px 0 0; font-size: 0.85rem; color: var(--toko-redup); display: flex; gap: 8px; }
    .toko-catatan i { margin-top: 3px; }
    .toko-langkah { margin: 16px 0 0; padding: 0; list-style: none; counter-reset: langkah; font-size: 0.87rem; color: #475569; }
    .toko-langkah li { counter-increment: langkah; display: flex; gap: 10px; align-items: flex-start; margin-top: 10px; }
    .toko-langkah li::before { content: counter(langkah); flex: 0 0 22px; height: 22px; border-radius: 50%; background: #f1f5f9; color: var(--toko-teks); font-weight: 700; font-size: 0.75rem; display: flex; align-items: center; justify-content: center; }

    .toko-fakta { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 10px 16px; font-size: 0.88rem; }
    .toko-fakta dt { color: var(--toko-redup); font-weight: 500; }
    .toko-fakta dd { margin: 0; color: var(--toko-teks); font-weight: 600; text-align: right; display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
    .toko-fakta a { color: var(--toko-utama); background: #f1f5f9; border-radius: 999px; padding: 2px 10px; font-size: 0.8rem; text-decoration: none; }
    .toko-fakta a:hover { background: color-mix(in srgb, var(--toko-utama) 12%, #fff); }

    .toko-tentang h2 { font-size: 1.1rem; font-weight: 700; margin: 0 0 12px; color: var(--toko-teks); }
    .toko-tentang-isi { font-size: 0.95rem; line-height: 1.7; color: #334155; }

    @media (max-width: 991px) {
        .toko-detail-tata { grid-template-columns: minmax(0, 1fr); grid-template-areas: "galeri" "beli" "tentang"; }
        .toko-beli { position: static; }
    }
</style>
@endpush

<div class="toko" data-toko data-toko-jenis="{{ $kind }}">
    <a wire:navigate href="{{ $storeUrl }}" class="toko-kembali" data-toko-kembali="{{ $storeUrl }}">
        <i class="fa fa-arrow-left"></i> {{ $isTemplate ? 'Toko Template' : 'Toko Plugin' }}
    </a>

    <div class="toko-info" data-toko-info hidden>
        <span><i class="fa fa-info-circle"></i> Halaman pembayaran dibuka di tab baru. Setelah pembayaran berhasil, muat ulang halaman ini untuk memasang {{ $noun }}.</span>
        <button type="button" class="toko-tombol toko-tombol--garis" data-toko-muat-ulang><i class="fa fa-refresh"></i> Muat ulang</button>
    </div>

    <div class="toko-detail-tata">
        <div class="toko-galeri" data-toko-galeri>
            <div class="toko-galeri-utama">
                @if(count($images) > 0)
                    <a href="{{ $images[0] }}" target="_blank" rel="noopener" data-toko-galeri-tautan aria-label="Buka gambar ukuran penuh">
                        <img src="{{ $images[0] }}" alt="Tampilan {{ $template['name'] }}" class="no-lazy" data-toko-galeri-gambar>
                    </a>
                    @if(count($images) > 1)
                        <button type="button" class="toko-galeri-geser toko-galeri-geser--kiri" data-toko-galeri-geser="-1" aria-label="Gambar sebelumnya"><i class="fa fa-angle-left"></i></button>
                        <button type="button" class="toko-galeri-geser toko-galeri-geser--kanan" data-toko-galeri-geser="1" aria-label="Gambar berikutnya"><i class="fa fa-angle-right"></i></button>
                        <span class="toko-galeri-nomor" data-toko-galeri-nomor>1 / {{ count($images) }}</span>
                    @endif
                @else
                    <span class="toko-galeri-kosong"><i class="fa {{ $isTemplate ? 'fa-paint-brush' : 'fa-plug' }}"></i></span>
                @endif
            </div>
            @if(count($images) > 1)
                <div class="toko-galeri-mini" role="group" aria-label="Pilih gambar">
                    @foreach($images as $i => $image)
                        <button type="button" data-toko-galeri-pilih="{{ $i }}" data-src="{{ $image }}" aria-label="Gambar {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}">
                            <img src="{{ $image }}" alt="" loading="lazy" class="no-lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="toko-beli">
            <div class="toko-kotak">
                @if($info['is_active'])
                    <span class="toko-label toko-label--gratis"><i class="fa fa-check-circle"></i> {{ $isTemplate ? 'Sedang dipakai di situs ini' : 'Aktif di situs ini' }}</span>
                @elseif($info['is_installed'])
                    <span class="toko-label toko-label--milik"><i class="fa fa-check"></i> Sudah terpasang</span>
                @endif
                <h1>{{ $template['name'] }}</h1>
                <p class="toko-meta">
                    @if(!empty($template['author']))<span>{{ $template['author'] }}</span>@endif
                    @if(!empty($template['version']))<span>Versi {{ ltrim($template['version'], 'vV') }}</span>@endif
                </p>

                <div class="toko-beli-harga">
                    @if(!$info['is_premium'])
                        <strong>Gratis</strong>
                    @elseif($info['is_owned'])
                        <span class="toko-label toko-label--milik"><i class="fa fa-check"></i> Sudah dibeli untuk domain ini</span>
                    @else
                        <strong>Rp {{ number_format($info['price'], 0, ',', '.') }}</strong>
                        @if($info['price_before'])
                            <del>Rp {{ number_format($info['price_before'], 0, ',', '.') }}</del>
                            <span class="toko-label toko-label--hemat">Hemat {{ round(100 - $info['price'] / $info['price_before'] * 100) }}%</span>
                        @endif
                    @endif
                </div>

                <div class="toko-beli-aksi">
                    @if(!$info['is_owned'])
                        <a href="{{ $template['checkout_url'] }}?return_url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener"
                            class="toko-tombol toko-tombol--beli toko-tombol--besar" data-toko-beli>
                            <i class="fa fa-shopping-cart"></i> Beli sekarang
                        </a>
                    @elseif($info['is_active'] && $isTemplate)
                        <span class="toko-tombol toko-tombol--diam toko-tombol--besar"><i class="fa fa-check"></i> Sedang dipakai</span>
                    @elseif($info['is_active'])
                        <button type="button" class="toko-tombol toko-tombol--redam toko-tombol--besar" data-toko-aksi="nonaktifkan" data-slug="{{ $info['slug'] }}" data-nama="{{ $template['name'] }}">
                            <i class="fa fa-power-off"></i> Nonaktifkan plugin
                        </button>
                    @elseif($info['is_installed'])
                        <button type="button" class="toko-tombol toko-tombol--utama toko-tombol--besar" data-toko-aksi="aktifkan" data-slug="{{ $info['slug'] }}" data-nama="{{ $template['name'] }}">
                            <i class="fa fa-power-off"></i> Aktifkan {{ $noun }}
                        </button>
                    @elseif($canInstall)
                        <button type="button" class="toko-tombol toko-tombol--utama toko-tombol--besar" data-toko-aksi="pasang" data-url="{{ $template['url'] }}" data-nama="{{ $template['name'] }}">
                            <i class="fa fa-download"></i> Pasang sekarang
                        </button>
                    @endif
                    @if(!empty($template['demo_url']))
                        <a href="{{ $template['demo_url'] }}" target="_blank" rel="noopener" class="toko-tombol toko-tombol--garis toko-tombol--besar">
                            <i class="fa fa-external-link"></i> Lihat demo
                        </a>
                    @endif
                </div>

                @if(!$info['is_owned'])
                    <ol class="toko-langkah">
                        <li><span>Bayar di halaman pembayaran yang terbuka di tab baru.</span></li>
                        <li><span>Kembali ke halaman ini, lalu klik Muat ulang.</span></li>
                        <li><span>Klik Pasang. Lisensi berlaku untuk <strong>{{ request()->getHost() }}</strong>.</span></li>
                    </ol>
                @elseif($info['is_premium'])
                    <p class="toko-catatan"><i class="fa fa-lock"></i> <span>Lisensi berlaku untuk <strong>{{ request()->getHost() }}</strong>.</span></p>
                @endif
            </div>

            <div class="toko-kotak">
                <dl class="toko-fakta">
                    @if(count($info['categories']) > 0)
                        <dt>Kategori</dt>
                        <dd>
                            @foreach($info['categories'] as $key => $category)
                                <a wire:navigate href="{{ $storeUrl }}?kategori={{ $key }}">{{ $category }}</a>
                            @endforeach
                        </dd>
                    @endif
                    @if(!empty($template['version']))
                        <dt>Versi</dt>
                        <dd>{{ ltrim($template['version'], 'vV') }}</dd>
                    @endif
                    @if($info['installed_version'])
                        <dt>Versi terpasang</dt>
                        <dd>{{ $info['installed_version'] }} @if($info['has_update'])<span class="toko-label toko-label--baru">Ada versi baru</span>@endif</dd>
                    @endif
                    @if(!empty($template['author']))
                        <dt>Pembuat</dt>
                        <dd>{{ $template['author'] }}</dd>
                    @endif
                    <dt>Jenis</dt>
                    <dd>{{ $isTemplate ? 'Template' : 'Plugin' }} {{ $info['is_premium'] ? 'premium' : 'gratis' }}</dd>
                </dl>
            </div>
        </aside>

        <section class="toko-tentang toko-kotak">
            <h2>Tentang {{ $noun }} ini</h2>
            <div class="toko-tentang-isi">
                @if($description !== '')
                    {!! nl2br(e($description)) !!}
                @else
                    Belum ada deskripsi untuk {{ $noun }} ini.
                @endif
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-toko]');
    if (!root || root.dataset.tokoDetailSiap) return;
    root.dataset.tokoDetailSiap = '1';

    // Kembali ke toko dengan tab, pencarian, dan posisi gulir yang tadi, bila pengguna datang dari sana.
    var kembali = root.querySelector('[data-toko-kembali]');
    try {
        var asal = JSON.parse(sessionStorage.getItem('toko-asal') || 'null');
        if (asal && asal.url.split('?')[0] === kembali.dataset.tokoKembali) {
            kembali.href = asal.url;
            kembali.addEventListener('click', function () { sessionStorage.setItem('toko-gulir', JSON.stringify(asal)); });
        }
    } catch (e) { /* penyimpanan sesi tidak tersedia */ }

    var galeri = root.querySelector('[data-toko-galeri]');
    var pilihan = galeri ? Array.prototype.slice.call(galeri.querySelectorAll('[data-toko-galeri-pilih]')) : [];
    if (pilihan.length < 2) return;

    var gambar = galeri.querySelector('[data-toko-galeri-gambar]');
    var tautan = galeri.querySelector('[data-toko-galeri-tautan]');
    var nomor = galeri.querySelector('[data-toko-galeri-nomor]');
    var sekarang = 0;

    function tampil(i) {
        sekarang = (i + pilihan.length) % pilihan.length;
        gambar.src = tautan.href = pilihan[sekarang].dataset.src;
        nomor.textContent = (sekarang + 1) + ' / ' + pilihan.length;
        pilihan.forEach(function (b, j) { b.setAttribute('aria-current', String(j === sekarang)); });
        pilihan[sekarang].scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    pilihan.forEach(function (b, j) { b.addEventListener('click', function () { tampil(j); }); });
    galeri.querySelectorAll('[data-toko-galeri-geser]').forEach(function (b) {
        b.addEventListener('click', function () { tampil(sekarang + Number(b.dataset.tokoGaleriGeser)); });
    });
    galeri.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') tampil(sekarang - 1);
        if (e.key === 'ArrowRight') tampil(sekarang + 1);
    });
});
</script>
@endpush
