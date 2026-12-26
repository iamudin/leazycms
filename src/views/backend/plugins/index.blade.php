@extends('cms::backend.layout.app', ['title' => 'Plugin'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@php
    $rupa = ['#2563eb', '#15803d', '#c2410c', '#7c3aed', '#be185d', '#0f766e', '#a16207', '#0369a1'];
    $aktif = count(array_filter($plugins, fn ($p) => $p['status']));
    $multi = (bool) config('modules.multisite_enabled');
    $tab = [
        'semua' => ['Semua', 'fa-th-large', '#2563eb', 'Semua plugin yang terpasang di server ini', count($plugins)],
        'aktif' => ['Aktif', 'fa-check-circle', '#15803d', 'Plugin yang bisa dipakai sekarang', $aktif],
        'nonaktif' => ['Nonaktif', 'fa-pause-circle', '#a16207', 'Plugin yang dimatikan. Datanya tetap tersimpan', count($plugins) - $aktif],
        'baru' => ['Perlu diperbarui', 'fa-arrow-circle-up', '#7c3aed', 'Plugin yang punya versi lebih baru', 0],
    ];
@endphp
@push('styles')
<style>
    .plg .pos-kepala > i { background: #e3f6f3 !important; color: #0f766e !important; }
    .plg-alat { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 14px 16px 0; }
    .plg-cari { position: relative; flex: 0 1 340px; } .plg-cari i { position: absolute; left: 13px; top: 13px; color: #64748b; } .plg-cari input { padding-left: 36px; }
    .plg-alat .tnt-redup { margin-left: auto; font-size: 13px; }
    .plg .tnt-tab button { flex: none; padding: 13px 12px 11px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--tnt-redup); font-weight: 600; cursor: pointer; }
    .plg .tnt-tab button:hover { color: var(--tnt-teks); } .plg .tnt-tab button.kini { color: var(--tnt-teks); border-bottom-color: var(--tnt-utama); }
    .plg .tnt-tab button i { margin-right: 5px; font-size: 15px; }
    .plg-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr)); gap: 14px; padding: 14px 16px 18px; }
    .plg-kartu { display: flex; flex-direction: column; gap: 12px; padding: 16px; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .plg-kartu[hidden] { display: none; }
    .plg-kartu:hover { border-color: #94a3b8; box-shadow: 0 8px 22px rgba(15, 23, 42, .08); }
    .plg-kartu.mati { background: #f8fafc; } .plg-kartu.mati .plg-ikon { background: #94a3b8 !important; }
    .plg-kartu header { display: flex; gap: 12px; align-items: center; }
    .plg-kartu header > div { flex: 1; min-width: 0; } .plg-kartu h2 { margin: 0; font-size: 16px; font-weight: 700; overflow-wrap: anywhere; }
    .plg-ikon { flex: none; display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 11px; color: #fff; font-size: 19px; }
    .plg-kartu > p { flex: 1; margin: 0; }
    .plg-ket { display: flex; flex-wrap: wrap; gap: 6px; } .plg-ket .tnt-cap i { margin-right: 5px; }
    .plg-kartu footer { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; min-height: 38px; }
    .plg-lain { position: relative; } .plg-lain summary { list-style: none; cursor: pointer; } .plg-lain summary::-webkit-details-marker { display: none; }
    .plg-lain > div { position: absolute; left: 0; bottom: calc(100% + 6px); z-index: 5; min-width: 220px; max-height: 280px; padding: 6px; overflow: auto; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; box-shadow: 0 12px 28px rgba(15, 23, 42, .16); }
    .plg-lain > div a { display: flex; gap: 9px; align-items: center; padding: 9px 10px; border-radius: 7px; color: #0f172a; text-decoration: none; } .plg-lain > div a:hover { background: #f1f5f9; } .plg-lain > div i { width: 18px; color: #64748b; }
    .plg-baru { border-color: #c4b5fd !important; color: #6d28d9 !important; }
    .plg-unggah { padding: 20px; margin-bottom: 16px; } .plg-unggah[hidden] { display: none; } .plg-unggah h2 { margin: 0 0 12px; font-size: 17px; font-weight: 700; }
    @media (max-width: 575px) { .plg-cari { flex: 1 1 100%; } .plg-alat .tnt-redup { margin-left: 0; } }
</style>
@endpush
<div class="tnt pos usr plg" data-tindak="{{ route('admin.plugins') }}">
    <div class="tnt-atas">
        <div class="pos-kepala"><i class="fa fa-plug" aria-hidden="true"></i><div><h1>Plugin</h1><div class="tnt-redup">Tambahan fitur untuk website Anda</div></div></div>
        <div class="tnt-aksi">
            <button type="button" class="tnt-tombol" id="plg-buka" aria-expanded="false" aria-controls="plg-unggah"><i class="fa fa-upload" style="color:#c2570c" aria-hidden="true"></i> Pasang dari ZIP</button>
            <a wire:navigate href="{{ route('admin.plugins.store') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-shopping-bag" aria-hidden="true"></i> Toko plugin</a>
        </div>
    </div>
    @include('cms::backend.layout.error')

    <section class="tnt-kotak plg-unggah" id="plg-unggah" hidden>
        <h2>Pasang dari berkas ZIP</h2>
        <form action="{{ route('admin.plugins.upload') }}" method="POST" enctype="multipart/form-data" class="m-0">
            @csrf
            <div class="tnt-aksi"><input type="file" name="plugin_file" accept=".zip"><button type="submit" class="tnt-tombol tnt-tombol--utama" id="plg-pasang" disabled><i class="fa fa-upload" aria-hidden="true"></i> Pasang</button></div>
            <p class="tnt-redup mt-2 mb-0">ZIP berisi tepat satu folder plugin. Plugin bisa menjalankan kode di server Anda, jadi pasang hanya dari sumber yang Anda percaya.</p>
        </form>
    </section>

    <section class="tnt-kotak">
        @if(!$plugins)
            <div class="tnt-kosong"><i class="fa fa-plug" style="display:block;margin-bottom:12px;font-size:34px;color:#a9b6c6" aria-hidden="true"></i><p>Belum ada plugin terpasang.</p><a wire:navigate href="{{ route('admin.plugins.store') }}" class="tnt-tombol tnt-tombol--utama">Lihat Toko plugin</a></div>
        @else
            <nav class="tnt-tab" aria-label="Saring plugin">
                @foreach($tab as $k => [$n, $ikon, $warna, $maksud, $jumlah])<button type="button" data-tab="{{ $k }}" data-maksud="{{ $maksud }}." class="{{ $loop->first ? 'kini' : '' }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $n }}<b>{{ $jumlah }}</b></button>@endforeach
            </nav>
            <p class="pos-maksud tnt-redup" id="plg-maksud">{{ $tab['semua'][3] }}.</p>
            <div class="plg-alat">
                <div class="plg-cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" class="tnt-isian" id="plg-cari" placeholder="Cari nama atau fungsi plugin" aria-label="Cari plugin" autocomplete="off"></div>
                <button type="button" class="tnt-tombol" id="plg-periksa"><i class="fa fa-refresh" style="color:#7c3aed" aria-hidden="true"></i> Periksa pembaruan</button>
                <span class="tnt-redup" id="plg-kabar" aria-live="polite"></span>
            </div>
            <div class="plg-kisi">
                @foreach($plugins as $p)
                    @php $utama = $p['menu'][0] ?? null; @endphp
                    <article class="plg-kartu {{ $p['status'] ? '' : 'mati' }}" data-plugin="{{ $p['name'] }}" data-judul="{{ $p['title'] }}" data-domain="{{ implode(', ', $p['domain']) }}" data-website="{{ count($p['website'] ?? []) }}" data-kata="{{ mb_strtolower($p['title'] . ' ' . $p['name'] . ' ' . $p['description']) }}">
                        <header>
                            <span class="plg-ikon" style="background:{{ $rupa[crc32($p['name']) % 8] }}" aria-hidden="true"><i class="fa {{ $utama['icon'] ?? 'fa-plug' }}"></i></span>
                            <div><h2>{{ $p['title'] }}</h2><small class="tnt-redup">{{ $p['version'] ? 'Versi ' . ltrim($p['version'], 'vV') : 'Tanpa keterangan versi' }}</small></div>
                            <label class="pos-saklar" title="{{ $p['status'] ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}"><input type="checkbox" data-saklar aria-label="Aktifkan {{ $p['title'] }}" @checked($p['status'])><span aria-hidden="true"></span></label>
                        </header>
                        <p class="tnt-redup">{{ $p['description'] ?: 'Folder ' . $p['name'] }}</p>
                        <div class="plg-ket">
                            <span class="tnt-cap {{ $p['status'] ? 'tnt-cap--active' : 'tnt-cap--suspended' }}">{{ $p['status'] ? 'Aktif' : 'Nonaktif' }}</span>
                            @if($multi && $p['website'])<span class="tnt-cap tnt-cap--maintenance" data-toggle="tooltip" title="{{ implode(', ', array_slice($p['website'], 0, 10)) }}{{ count($p['website']) > 10 ? ', dan lainnya' : '' }}"><i class="fa fa-sitemap" aria-hidden="true"></i>Dipakai {{ count($p['website']) }} tenant</span>@endif
                            @foreach($p['domain'] as $d)<span class="tnt-cap" data-toggle="tooltip" title="Domain khusus untuk plugin ini"><i class="fa fa-globe" aria-hidden="true"></i>{{ $d }}</span>@endforeach
                            @if($p['git'])<span class="tnt-cap" data-toggle="tooltip" title="Folder plugin ini memakai Git, jadi diperbarui lewat Git dan tidak bisa ditimpa dari halaman ini"><i class="fa fa-code-fork" aria-hidden="true"></i>Dikelola Git</span>@endif
                        </div>
                        <footer>
                            @if($p['status'] && $utama)
                                <a href="{{ $utama['url'] }}" class="tnt-tombol"><i class="fa fa-arrow-right" style="color:#2563eb" aria-hidden="true"></i> Buka</a>
                                @if(count($p['menu']) > 1)<details class="plg-lain"><summary class="tnt-tombol">Menu lain <i class="fa fa-angle-up" aria-hidden="true"></i></summary><div>@foreach(array_slice($p['menu'], 1) as $m)<a href="{{ $m['url'] }}"><i class="fa {{ $m['icon'] }}" aria-hidden="true"></i>{{ $m['title'] }}</a>@endforeach</div></details>@endif
                            @elseif(!$p['status'])<span class="tnt-redup">Aktifkan untuk memakai plugin ini.</span>
                            @else<span class="tnt-redup">Bekerja otomatis, tanpa menu sendiri.</span>@endif
                            <button type="button" class="tnt-tombol plg-baru" data-perbarui hidden><i class="fa fa-arrow-circle-up" aria-hidden="true"></i> <span></span></button>
                        </footer>
                    </article>
                @endforeach
            </div>
            <div class="tnt-kosong" id="plg-nihil" hidden><p class="m-0">Tidak ada plugin yang cocok.</p></div>
        @endif
    </section>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    <script>
        $(function () {
            var akar = document.querySelector('.plg');
            if (!akar || akar.dataset.siapPlugin) return;
            akar.dataset.siapPlugin = '1';
            var url = akar.dataset.tindak, sibuk = false, aman = function (t) { return $('<i>').text(t).html(); };
            var kirim = function (ke, isi) { return $.ajax({ url: ke, method: 'POST', data: $.extend({ _token: '{{ csrf_token() }}' }, isi), headers: { Accept: 'application/json' } }); };
            /* Menu di sidebar ikut berubah, jadi halaman disegarkan lewat SPA lalu hasilnya diberitahukan */
            var segarkan = function (pesan) {
                if (!window.Livewire || !Livewire.navigate) return location.reload();
                document.addEventListener('livewire:navigated', function () { notif(aman(pesan), 'success'); }, { once: true });
                Livewire.navigate(location.href, { preserveScroll: true });
            };
            var tanya = function (judul, teks, ya, lanjut, batal) {
                konfirmasi({ title: judul, text: teks, type: 'warning', showCancelButton: true, confirmButtonText: ya, cancelButtonText: 'Batal' }, function (ok) { ok ? lanjut() : (batal && batal()); });
            };

            var buka = document.getElementById('plg-buka'), panel = document.getElementById('plg-unggah'), form = panel.querySelector('form'), pasang = document.getElementById('plg-pasang');
            buka.addEventListener('click', function () { panel.hidden = !panel.hidden; buka.setAttribute('aria-expanded', !panel.hidden); });
            var siap = function () {
                var b = form.querySelector('input[type=file]'), h = form.querySelector('input.gmedia-hidden');
                if (!sibuk) pasang.disabled = !((b && b.files.length) || (h && h.value));
            };
            form.addEventListener('change', siap);
            new MutationObserver(siap).observe(form, { childList: true, subtree: true, attributes: true, attributeFilter: ['value'] });
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (sibuk) return;
                tanya('Pasang plugin dari berkas ini?', 'Bila plugin yang sama sudah ada, berkas lamanya diganti. Data plugin tidak dihapus.', 'Ya, pasang', function () {
                    sibuk = true;
                    form.submit();
                    pasang.disabled = true;
                    pasang.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memasang…';
                });
            });

            var kartu = Array.prototype.slice.call(akar.querySelectorAll('.plg-kartu'));
            if (!kartu.length) return;
            var cari = document.getElementById('plg-cari'), kini = 'semua';
            var termasuk = function (k, t) { return t === 'semua' || (t === 'baru' ? !!k.dataset.baru : (t === 'aktif') !== k.classList.contains('mati')); };
            var saring = function () {
                var kata = cari.value.trim().toLowerCase(), ada = 0;
                kartu.forEach(function (k) { k.hidden = !termasuk(k, kini) || k.dataset.kata.indexOf(kata) < 0; ada += k.hidden ? 0 : 1; });
                document.getElementById('plg-nihil').hidden = ada > 0;
            };
            var pilih = function (nama) {
                akar.querySelectorAll('[data-tab]').forEach(function (b) {
                    var ya = b.dataset.tab === nama;
                    b.classList.toggle('kini', ya);
                    b.setAttribute('aria-pressed', ya);
                    if (ya) { kini = nama; document.getElementById('plg-maksud').textContent = b.dataset.maksud; }
                });
                saring();
            };
            akar.querySelectorAll('[data-tab]').forEach(function (b) {
                b.addEventListener('click', function () { pilih(b.dataset.tab); history.replaceState(history.state, '', '#' + b.dataset.tab); });
            });
            cari.addEventListener('input', saring);
            pilih(akar.querySelector('[data-tab="' + CSS.escape(location.hash.slice(1)) + '"]') ? location.hash.slice(1) : 'semua');
            $(akar).find('[data-toggle=tooltip]').tooltip({ boundary: 'window' });

            akar.addEventListener('click', function (e) { akar.querySelectorAll('.plg-lain[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; }); });

            kartu.forEach(function (k) {
                var saklar = k.querySelector('[data-saklar]'), judul = k.dataset.judul, perbarui = k.querySelector('[data-perbarui]');
                saklar.addEventListener('change', function () {
                    var nyala = saklar.checked, balik = function () { saklar.checked = !nyala; };
                    if (sibuk) return balik();
                    var teks = nyala ? 'Menu dan halamannya langsung bisa dipakai.' : 'Menu dan halamannya tidak bisa dibuka sampai diaktifkan lagi. Datanya tetap tersimpan.'
                        + (+k.dataset.website ? ' Plugin ini sedang dipakai ' + k.dataset.website + ' tenant.' : '')
                        + (k.dataset.domain ? ' Domain khusus ' + k.dataset.domain + ' dilepas dan perlu diatur ulang nanti.' : '');
                    tanya((nyala ? 'Aktifkan ' : 'Nonaktifkan ') + judul + '?', teks, nyala ? 'Ya, aktifkan' : 'Ya, nonaktifkan', function () {
                        sibuk = saklar.disabled = true;
                        kirim(url, { plugin_name: k.dataset.plugin, action: nyala ? 'enable' : 'disable' }).done(function () {
                            segarkan(judul + (nyala ? ' sudah aktif.' : ' sudah dinonaktifkan.'));
                        }).fail(function (x) { balik(); notif(aman(akar.pesan(x)), 'danger'); }).always(function () { sibuk = saklar.disabled = false; });
                    }, balik);
                });
                perbarui.addEventListener('click', function () {
                    if (sibuk) return;
                    tanya('Perbarui ' + judul + ' ke ' + k.dataset.baru + '?', 'Berkas lama dicadangkan dulu di server, lalu diganti. Perubahan kode yang Anda buat sendiri akan tertimpa.', 'Ya, perbarui', function () {
                        var awal = perbarui.innerHTML;
                        sibuk = perbarui.disabled = true;
                        perbarui.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memperbarui…';
                        kirim(@json(route('admin.plugins.update')), { plugin_name: k.dataset.plugin }).done(function () {
                            segarkan(judul + ' sudah diperbarui.');
                        }).fail(function (x) { perbarui.innerHTML = awal; notif(aman(akar.pesan(x)), 'danger'); }).always(function () { sibuk = perbarui.disabled = false; });
                    });
                });
            });

            /* Pembaruan diperiksa setelah halaman tampil supaya tidak menunggu GitHub */
            var periksa = document.getElementById('plg-periksa'), kabar = document.getElementById('plg-kabar');
            var cek = function (segar) {
                periksa.disabled = true;
                periksa.firstElementChild.classList.add('fa-spin');
                $.ajax({ url: url, data: { pembaruan: segar ? 'segar' : 'ya' }, dataType: 'json' }).done(function (r) {
                    var n = 0;
                    kartu.forEach(function (k) {
                        var v = r.baru[k.dataset.plugin] || '', b = k.querySelector('[data-perbarui]');
                        k.dataset.baru = v;
                        b.hidden = !v;
                        b.querySelector('span').textContent = 'Perbarui ke ' + v;
                        n += v ? 1 : 0;
                    });
                    akar.querySelector('[data-tab=baru] b').textContent = n;
                    kabar.textContent = r.gagal ? r.gagal + ' plugin belum bisa diperiksa.' : (n ? n + ' plugin punya versi baru.' : (segar ? 'Tidak ada pembaruan.' : ''));
                    saring();
                }).fail(function () { if (segar) kabar.textContent = 'Pembaruan belum bisa diperiksa. Coba lagi.'; }).always(function () { periksa.disabled = false; periksa.firstElementChild.classList.remove('fa-spin'); });
            };
            periksa.addEventListener('click', function () { cek(true); });
            cek(false);
        });
    </script>
@endpush
@endsection
