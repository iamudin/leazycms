{{--
    Kartu satu barang toko. Variabel: $item (data toko + kunci _store dari PanelController::storeItems),
    $kind ('template' atau 'plugin'), $canInstall (situs ini boleh memasang dari toko).
--}}
@php
    $info = $item['_store'];
    $detailUrl = $kind === 'template' ? route('appearance.template_detail', $item['id']) : route('admin.plugins.detail', $item['id']);
    $cari = Str::lower(implode(' ', [$item['name'], strip_tags($item['description'] ?? ''), $item['author'] ?? '', implode(' ', $info['categories'])]));
    $thumbnail = $item['thumbnail'] ?? '';
    $hemat = !$info['is_owned'] && $info['price_before'] ? round(100 - $info['price'] / $info['price_before'] * 100) : 0;
@endphp
<article class="toko-kartu" data-toko-kartu data-cari="{{ $cari }}" data-kategori="{{ implode(' ', array_keys($info['categories'])) }}"
    data-nama="{{ Str::lower($item['name']) }}" data-harga="{{ $info['is_premium'] ? $info['price'] : 0 }}"
    data-jenis="{{ $info['is_premium'] ? 'premium' : 'gratis' }}" data-terpasang="{{ $info['is_installed'] ? '1' : '0' }}">
    <a wire:navigate href="{{ $detailUrl }}" class="toko-gambar" data-toko-detail aria-label="Detail {{ $item['name'] }}">
        <span class="toko-gambar-kosong"><i class="fa {{ $kind === 'template' ? 'fa-paint-brush' : 'fa-plug' }}"></i></span>
        @if($thumbnail)
            <img src="{{ $thumbnail }}" alt="" loading="lazy" class="no-lazy" onerror="this.remove()">
        @endif
        @if($info['is_active'])
            <span class="toko-status toko-status--aktif"><i class="fa fa-check-circle"></i> {{ $kind === 'template' ? 'Sedang dipakai' : 'Aktif' }}</span>
        @elseif($info['is_installed'])
            <span class="toko-status"><i class="fa fa-check"></i> Terpasang</span>
        @endif
        @if($hemat > 0)
            <span class="toko-diskon">-{{ $hemat }}%</span>
        @endif
    </a>

    <div class="toko-isi">
        <p class="toko-kategori">{{ implode(', ', $info['categories']) }}</p>
        <h3 class="toko-nama"><a wire:navigate href="{{ $detailUrl }}" data-toko-detail>{{ $item['name'] }}</a></h3>
        <p class="toko-meta">
            @if(!empty($item['author']))<span>{{ $item['author'] }}</span>@endif
            @if(!empty($item['version']))<span>Versi {{ ltrim($item['version'], 'vV') }}</span>@endif
        </p>
        @if($info['has_update'])
            <p class="toko-baru"><span class="toko-label toko-label--baru"><i class="fa fa-arrow-up"></i> Versi baru, terpasang {{ $info['installed_version'] }}</span></p>
        @endif
        <p class="toko-desk">{{ Str::limit(trim(strip_tags($item['description'] ?? '')), 140) ?: 'Belum ada deskripsi.' }}</p>

        <div class="toko-kaki">
            <div class="toko-harga">
                @if(!$info['is_premium'])
                    <strong class="toko-harga-gratis">Gratis</strong>
                @elseif($info['is_owned'])
                    <span class="toko-label toko-label--milik"><i class="fa fa-check"></i> Sudah dibeli</span>
                @else
                    <strong>Rp {{ number_format($info['price'], 0, ',', '.') }}</strong>
                    @if($info['price_before'])
                        <del>Rp {{ number_format($info['price_before'], 0, ',', '.') }}</del>
                    @endif
                @endif
            </div>
            <div class="toko-aksi">
                @if(!$info['is_owned'])
                    <a href="{{ $item['checkout_url'] }}?return_url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener"
                        class="toko-tombol toko-tombol--beli" data-toko-beli>
                        <i class="fa fa-shopping-cart"></i> Beli
                    </a>
                @elseif($info['is_active'] && $kind === 'template')
                    <span class="toko-tombol toko-tombol--diam"><i class="fa fa-check"></i> Dipakai</span>
                @elseif($info['is_active'])
                    <button type="button" class="toko-tombol toko-tombol--redam" data-toko-aksi="nonaktifkan" data-slug="{{ $info['slug'] }}" data-nama="{{ $item['name'] }}">
                        <i class="fa fa-power-off"></i> Nonaktifkan
                    </button>
                @elseif($info['is_installed'])
                    <button type="button" class="toko-tombol toko-tombol--utama" data-toko-aksi="aktifkan" data-slug="{{ $info['slug'] }}" data-nama="{{ $item['name'] }}">
                        <i class="fa fa-power-off"></i> Aktifkan
                    </button>
                @elseif($canInstall)
                    <button type="button" class="toko-tombol toko-tombol--utama" data-toko-aksi="pasang" data-url="{{ $item['url'] }}" data-nama="{{ $item['name'] }}">
                        <i class="fa fa-download"></i> Pasang
                    </button>
                @endif
                <a wire:navigate href="{{ $detailUrl }}" class="toko-tombol toko-tombol--garis" data-toko-detail>Detail</a>
                @if(!empty($item['demo_url']))
                    <a href="{{ $item['demo_url'] }}" target="_blank" rel="noopener" class="toko-tombol toko-tombol--ikon" title="Lihat demo" aria-label="Lihat demo {{ $item['name'] }}">
                        <i class="fa fa-external-link"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>
</article>
