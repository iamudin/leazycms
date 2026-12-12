{{--
    Kartu satu barang toko. Variabel: $item (data toko + kunci _store dari PanelController::storeItems),
    $kind ('template' atau 'plugin'), $canInstall (situs ini boleh memasang dari toko).
--}}
@php
    $info = $item['_store'];
    $detailUrl = $kind === 'template' ? route('appearance.template_detail', $item['id']) : route('admin.plugins.detail', $item['id']);
    $hargaTeks = 'Rp ' . number_format($info['price'], 0, ',', '.');
    $cari = Str::lower(implode(' ', [$item['name'], $item['description'] ?? '', $item['author'] ?? '', implode(' ', $info['categories'])]));
    $thumbnail = $item['thumbnail'] ?? '';
@endphp
<article class="toko-kartu" data-toko-kartu data-cari="{{ $cari }}"
    data-jenis="{{ $info['is_premium'] ? 'premium' : 'gratis' }}" data-terpasang="{{ $info['is_installed'] ? '1' : '0' }}">
    <a href="{{ $detailUrl }}" class="toko-gambar" aria-label="Detail {{ $item['name'] }}">
        @if($thumbnail)
            <img src="{{ $thumbnail }}" alt="" loading="lazy" class="no-lazy">
        @else
            <span class="toko-gambar-kosong"><i class="fa {{ $kind === 'template' ? 'fa-paint-brush' : 'fa-plug' }}"></i></span>
        @endif
        @if($info['is_active'])
            <span class="toko-status toko-status--aktif"><i class="fa fa-check-circle"></i> {{ $kind === 'template' ? 'Sedang dipakai' : 'Aktif' }}</span>
        @elseif($info['is_installed'])
            <span class="toko-status"><i class="fa fa-check"></i> Terpasang</span>
        @endif
    </a>

    <div class="toko-isi">
        <div class="toko-harga">
            @if(!$info['is_premium'])
                <span class="toko-label toko-label--gratis">Gratis</span>
            @elseif($info['is_owned'])
                <span class="toko-label toko-label--milik"><i class="fa fa-check"></i> Sudah dibeli</span>
            @else
                <strong>{{ $hargaTeks }}</strong>
                @if($info['price_before'])
                    <del>Rp {{ number_format($info['price_before'], 0, ',', '.') }}</del>
                    <span class="toko-label toko-label--hemat">-{{ round(100 - $info['price'] / $info['price_before'] * 100) }}%</span>
                @endif
            @endif
        </div>

        <h3 class="toko-nama"><a href="{{ $detailUrl }}">{{ $item['name'] }}</a></h3>
        <p class="toko-meta">
            @if(!empty($item['author']))<span>{{ $item['author'] }}</span>@endif
            @if(!empty($item['version']))<span>Versi {{ ltrim($item['version'], 'vV') }}</span>@endif
        </p>
        <p class="toko-desk">{{ Str::limit(strip_tags($item['description'] ?? ''), 140) ?: 'Belum ada deskripsi.' }}</p>

        <div class="toko-aksi">
            @if(!$info['is_owned'])
                <a href="{{ $item['checkout_url'] }}?return_url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener"
                    class="toko-tombol toko-tombol--beli" data-toko-beli>
                    <i class="fa fa-shopping-cart"></i> Beli
                </a>
            @elseif($info['is_active'] && $kind === 'template')
                <span class="toko-tombol toko-tombol--diam"><i class="fa fa-check"></i> Sedang dipakai</span>
            @elseif($info['is_active'])
                <button type="button" class="toko-tombol toko-tombol--redam" data-toko-aksi="nonaktifkan" data-slug="{{ $info['slug'] }}" data-nama="{{ $item['name'] }}">
                    <i class="fa fa-power-off"></i> Nonaktifkan
                </button>
            @elseif($info['is_installed'])
                <button type="button" class="toko-tombol toko-tombol--utama" data-toko-aksi="aktifkan" data-slug="{{ $info['slug'] }}"
                    data-original-slug="{{ $info['original_slug'] }}" data-nama="{{ $item['name'] }}">
                    <i class="fa fa-power-off"></i> Aktifkan
                </button>
            @elseif($canInstall)
                <button type="button" class="toko-tombol toko-tombol--utama" data-toko-aksi="pasang" data-url="{{ $item['url'] }}" data-nama="{{ $item['name'] }}">
                    <i class="fa fa-download"></i> Pasang
                </button>
            @endif
            <a href="{{ $detailUrl }}" class="toko-tombol toko-tombol--garis">Detail</a>
            @if(!empty($item['demo_url']))
                <a href="{{ $item['demo_url'] }}" target="_blank" rel="noopener" class="toko-tombol toko-tombol--ikon" title="Lihat demo" aria-label="Lihat demo {{ $item['name'] }}">
                    <i class="fa fa-external-link"></i>
                </a>
            @endif
        </div>
    </div>
</article>
