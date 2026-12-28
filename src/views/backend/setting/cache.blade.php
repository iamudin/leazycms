{{-- Pengaturan cache, hanya untuk website tunggal. Tiap sakelar langsung berlaku, terpisah dari tombol Simpan pengaturan. --}}
@php
    $cacheAda = [
        'cache_config' => ['Cache pengaturan', 'fa-gear', '#2563eb', 'Pengaturan dibaca dari satu berkas jadi, jadi website lebih ringan. Selama menyala, Pengaturan Umum dan Identitas Website terkunci.', app()->configurationIsCached()],
        'cache_route' => ['Cache alamat halaman', 'fa-link', '#7c3aed', 'Daftar alamat halaman tidak disusun ulang tiap kunjungan. Selama menyala, alamat login tidak bisa diganti.', app()->routesAreCached()],
    ];
@endphp
<div class="set-daftar" id="set-cache-daftar" data-url="{{ route('cache-manager') }}" data-abaikan>
    @foreach($cacheAda as $k => [$n, $ikon, $warna, $ket, $nyala])
        <label class="set-saklar pos-saklar">
            <i class="fa {{ $ikon }}" style="width:20px;color:{{ $warna }}" aria-hidden="true"></i>
            <span class="set-teks"><b>{{ $n }}</b><small class="tnt-redup">{{ $ket }}</small></span>
            <input type="checkbox" data-cache="{{ $k }}" data-judul="{{ $n }}" @checked($nyala)><span class="set-geser" aria-hidden="true"></span>
        </label>
    @endforeach
    <div class="set-saklar pos-saklar" style="cursor:default">
        <i class="fa fa-image" style="width:20px;color:#15803d" aria-hidden="true"></i>
        <span class="set-teks"><b>Data media, menu, dan banner</b><small class="tnt-redup">Tersimpan otomatis saat dipakai. Perbarui bila gambar, menu, atau banner di website belum berubah.</small></span>
        <button type="button" class="tnt-tombol" data-cache-perbarui><i class="fa fa-refresh" style="color:#15803d" aria-hidden="true"></i> Perbarui</button>
    </div>
</div>
<p class="tnt-redup mt-3">Pengaturan di bagian ini langsung berlaku tanpa menekan Simpan pengaturan. Setelah mengubah kode atau berkas .env sendiri, matikan lalu nyalakan lagi supaya perubahannya terbaca.</p>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var kotak = document.getElementById('set-cache-daftar');
        if (!kotak || kotak.dataset.siap) return;
        kotak.dataset.siap = '1';
        var sibuk = false, aman = function (t) { return $('<i>').text(t).html(); };
        var kirim = function (isi) { return $.ajax({ url: kotak.dataset.url, method: 'POST', data: $.extend({ _token: '{{ csrf_token() }}' }, isi), headers: { Accept: 'application/json' } }); };
        var gagal = function (x) { notif(aman((x.responseJSON || {}).message || 'Server tidak menjawab. Coba lagi.'), 'danger'); };
        var tanya = function (judul, teks, ya, lanjut, batal) { konfirmasi({ title: judul, text: teks, type: 'warning', showCancelButton: true, confirmButtonText: ya, cancelButtonText: 'Batal' }, function (ok) { ok ? lanjut() : (batal && batal()); }); };
        kotak.querySelectorAll('[data-cache]').forEach(function (i) {
            i.addEventListener('change', function () {
                var nyala = i.checked, balik = function () { i.checked = !nyala; }, isi = {}, tanda = document.querySelector('.set-belum');
                if (sibuk) return balik();
                var teks = i.dataset.cache === 'cache_config' ? (nyala ? 'Pengaturan Umum dan Identitas Website akan terkunci sampai cache ini dimatikan.' : 'Pengaturan Umum dan Identitas Website bisa diubah lagi.') : (nyala ? 'Alamat login tidak bisa diganti sampai cache ini dimatikan.' : 'Alamat login bisa diganti lagi.');
                if (tanda && !tanda.hidden) teks += ' Perubahan lain yang belum disimpan akan hilang.';
                tanya((nyala ? 'Nyalakan ' : 'Matikan ') + i.dataset.judul.toLowerCase() + '?', teks, nyala ? 'Ya, nyalakan' : 'Ya, matikan', function () {
                    sibuk = i.disabled = true;
                    isi[i.dataset.cache] = nyala ? 'Y' : 'N';
                    kirim(isi).done(function (r) {
                        if (tanda) tanda.hidden = true;
                        kotak.dispatchEvent(new CustomEvent('cache-berubah', { bubbles: true }));
                        sibuk = false;
                        if (!window.Livewire || !Livewire.navigate) return setTimeout(function () { location.reload(); }, 900);
                        document.addEventListener('livewire:navigated', function () {
                            history.replaceState(history.state, '', '#cache');
                            setTimeout(function () { window.dispatchEvent(new HashChangeEvent('hashchange')); notif(aman(r.message), 'success'); });
                        }, { once: true });
                        Livewire.navigate(location.pathname);
                    }).fail(function (x) { sibuk = i.disabled = false; balik(); gagal(x); });
                }, balik);
            });
        });
        var b = kotak.querySelector('[data-cache-perbarui]');
        b.addEventListener('click', function () {
            if (sibuk) return;
            tanya('Perbarui data media, menu, dan banner?', 'Semua berkas media diperiksa satu per satu, jadi bisa agak lama bila jumlahnya banyak.', 'Ya, perbarui', function () {
                var awal = b.innerHTML;
                sibuk = b.disabled = true;
                b.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Memperbarui…';
                kirim({ cache_media: 'Y' }).done(function (r) { notif(aman(r.message), 'success'); }).fail(gagal).always(function () { sibuk = b.disabled = false; b.innerHTML = awal; });
            });
        });
    });
</script>
