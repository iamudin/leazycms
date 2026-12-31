{{-- Halaman "Pasang Iklan" --}}
@extends('cms::layouts.layout')
@section('content')
@include('cms::layouts.sewa.gaya')
@php
    use Leazycms\Web\Support\BannerOrders;
    $lama = old('ruang');
    $terpilih = is_string($lama) && isset($ruang[$lama]) && !$ruang[$lama]['penuh'] ? $lama : (array_key_first(array_filter($ruang, fn ($r) => !$r['penuh'])) ?? array_key_first($ruang));
    $hariIni = now()->toDateString();
    $satuanTersedia = array_filter(BannerOrders::SATUAN, fn ($s) => (bool) array_filter($ruang, fn ($r) => isset($r['harga'][$s])), ARRAY_FILTER_USE_KEY);
    $hariSatuan = array_map(fn ($s) => $s[1], BannerOrders::SATUAN);
    $untukSkrip = array_map(fn ($r) => ['harga' => $r['harga'], 'terisi' => $r['terisi']], $ruang);
    $isian = fn (string $n, $bawaan = '') => is_scalar(old($n)) ? old($n) : $bawaan;
    $salah = fn (string $n) => $errors->has($n) ? '<p class="cms-psn-galat" role="alert">' . e($errors->first($n)) . '</p>' : '';
@endphp
<main style="display:block;min-height:60vh;padding:clamp(110px,18vh,170px) 0 60px">
<div class="cms-ikut cms-psn not-prose">
    <h1>Pasang Iklan</h1>
    <p>Pilih tempat dan tanggalnya, lalu kirim gambar iklan Anda. Pembayaran langsung ke pengelola website ini, dan iklan tampil setelah pembayarannya diperiksa.</p>
    <form method="post" action="{{ route('sewa.pesan') }}" enctype="multipart/form-data" data-sewa novalidate>
        @csrf
        <div class="cms-jebak" aria-hidden="true"><label>Kosongkan <input type="text" name="_lz_hp" tabindex="-1" autocomplete="off"></label></div>
        <section class="cms-form"><fieldset data-isian>
            <legend>1. Tempat iklan</legend>
            <div class="cms-psn-ruang">
                @foreach($ruang as $k => $r)
                    <label class="cms-psn-pilih"><input type="radio" name="ruang" value="{{ $k }}" @checked($k === $terpilih) @disabled($r['penuh'])>
                        <span class="isi"><b>{{ $r['nama'] }}</b><small>{{ $r['ket'] }}</small><small>Ukuran yang pas {{ $r['ukuran'] }} piksel</small>@if($r['penuh'])<small class="cms-psn-pakai">Penuh untuk {{ BannerOrders::MAKS_HARI_DEPAN }} hari ke depan</small>@elseif($r['kosong'] === $hariIni)<small>Kosong, bisa tampil mulai hari ini</small>@else<small class="cms-psn-pakai">Sedang dipakai, bisa tampil mulai {{ BannerOrders::tanggal($r['kosong']) }}</small>@endif</span>
                        <span class="hrg">@foreach($r['harga'] as $s => $h)<i>{{ BannerOrders::rupiah($h) }} / {{ BannerOrders::SATUAN[$s][0] }}</i>@endforeach</span></label>
                @endforeach
            </div>{!! $salah('ruang') !!}
        </fieldset></section>
        <section class="cms-form">
            <h2>2. Tanggal tampil</h2>
            <div class="cms-baris" style="margin-top:0">
                <div data-isian><label for="psn-mulai">Mulai</label><input type="date" id="psn-mulai" name="mulai" min="{{ now()->toDateString() }}" max="{{ now()->addDays(BannerOrders::MAKS_HARI_DEPAN)->toDateString() }}" value="{{ $isian('mulai', $ruang[$terpilih]['kosong']) }}" required>{!! $salah('mulai') !!}</div>
                <div data-isian><label for="psn-jumlah">Selama</label><input type="number" id="psn-jumlah" name="jumlah" min="1" max="{{ BannerOrders::MAKS_JUMLAH }}" value="{{ $isian('jumlah', 1) }}" inputmode="numeric" required>{!! $salah('jumlah') !!}</div>
                <div data-isian><label for="psn-satuan">Satuan</label><select id="psn-satuan" name="satuan">@foreach($satuanTersedia as $s => [$nama, $hari])<option value="{{ $s }}" @selected($isian('satuan') === $s)>{{ $nama }} ({{ $hari }} hari)</option>@endforeach</select>{!! $salah('satuan') !!}</div>
            </div>
            <p class="cms-redup" id="psn-terisi" style="margin:12px 0 0" hidden></p>
            <div class="cms-psn-info" id="psn-info" role="status" hidden><span></span><br><button type="button" hidden></button></div>
            <div class="cms-psn-total" id="psn-total" aria-live="polite" hidden><span></span><b></b></div>
        </section>
        <section class="cms-form">
            <h2>3. Iklan Anda</h2>
            <div data-isian><label for="psn-gambar">Gambar iklan</label><input type="file" id="psn-gambar" name="gambar" accept="image/jpeg,image/png,image/webp,image/gif" required><small style="margin-top:6px">JPG, PNG, WebP, atau GIF. Melebar, paling besar 3 MB.</small>{!! $salah('gambar') !!}</div>
            <div class="cms-baris">
                <div data-isian><label for="psn-judul">Nama iklan</label><input type="text" id="psn-judul" name="judul" maxlength="100" value="{{ $isian('judul') }}" placeholder="Contoh: Promo Toko Melati" autocomplete="off" required>{!! $salah('judul') !!}</div>
                <div data-isian><label for="psn-tautan">Tujuan saat diklik <span>(boleh kosong)</span></label><input type="url" id="psn-tautan" name="tautan" maxlength="300" value="{{ $isian('tautan') }}" placeholder="https://contoh.id" autocomplete="off">{!! $salah('tautan') !!}</div>
            </div>
        </section>
        <section class="cms-form">
            <h2>4. Data Anda</h2>
            <div class="cms-baris" style="margin-top:0">
                <div data-isian><label for="psn-nama">Nama atau usaha</label><input type="text" id="psn-nama" name="nama" maxlength="80" value="{{ $isian('nama') }}" autocomplete="name" required>{!! $salah('nama') !!}</div>
                <div data-isian><label for="psn-wa">Nomor WhatsApp</label><input type="tel" id="psn-wa" name="whatsapp" maxlength="25" value="{{ $isian('whatsapp') }}" placeholder="081234567890" autocomplete="tel" required>{!! $salah('whatsapp') !!}</div>
            </div>
            @if($setelan['ketentuan'] !== '')
                <div class="cms-psn-baris" data-isian><label>Ketentuan</label><div class="cms-psn-ketentuan" tabindex="0">{{ $setelan['ketentuan'] }}</div><label class="cms-psn-setuju"><input type="checkbox" name="setuju" value="1" @checked($isian('setuju'))><span>Saya sudah membaca dan setuju</span></label>{!! $salah('setuju') !!}</div>
            @endif
            <div class="cms-psn-baris" data-isian><label>Kode di gambar</label>{!! captcha_field('captcha', 'Tulis kodenya') !!}{!! $salah('captcha') !!}</div>
            <div class="cms-psn-info" id="psn-info-akhir" hidden></div>
            <div class="cms-kirim"><button type="submit" class="cms-tombol"><span>Pesan sekarang</span></button><span class="cms-redup">Cara membayar tampil setelah ini.</span>{!! $salah('umum') !!}</div>
        </section>
    </form>
</div>
</main>
@include('cms::layouts.sewa.skrip')
<script>
(function () {
    var ruang = @json($untukSkrip);
    var hari = @json($hariSatuan);
    var kini = @json($hariIni), batas = @json(now()->addDays(BannerOrders::MAKS_HARI_DEPAN)->toDateString());
    var mulai = document.getElementById('psn-mulai'), jumlah = document.getElementById('psn-jumlah'), satuan = document.getElementById('psn-satuan');
    var kotak = document.getElementById('psn-total'), terisi = document.getElementById('psn-terisi'), form = mulai && mulai.form;
    var info = document.getElementById('psn-info'), akhir = document.getElementById('psn-info-akhir');
    if (!form) return;
    var pindah = info.querySelector('button'), sendiri = false;
    /* Tanggal dihitung sebagai UTC supaya tidak bergeser oleh zona waktu perangkat. */
    var geser = function (t, n) { var d = new Date(t + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
    var tulis = function (t) { return new Date(t + 'T00:00:00Z').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }); };
    var cariKosong = function (daftar, lama) {
        var t = kini;
        daftar.some(function (r) { if (geser(t, lama - 1) < r[0]) return true; if (r[1] >= t) t = geser(r[1], 1); return false; });
        return t;
    };
    var atur = function () {
        var r = ruang[(form.querySelector('[name=ruang]:checked') || {}).value];
        if (!r) return;
        Array.prototype.forEach.call(satuan.options, function (o) { o.disabled = o.hidden = !r.harga[o.value]; });
        if (!r.harga[satuan.value]) satuan.value = Object.keys(r.harga)[0];
        var n = parseInt(jumlah.value, 10), sah = n > 0 && n <= {{ BannerOrders::MAKS_JUMLAH }}, lama = hari[satuan.value] * (sah ? n : 1);
        var kosong = cariKosong(r.terisi, lama);
        if (!sendiri) mulai.value = kosong;
        var awal = mulai.value, selesai = awal ? geser(awal, lama - 1) : '';
        var bentrok = awal && r.terisi.filter(function (x) { return x[0] <= selesai && x[1] >= awal; })[0];
        var dipakai = r.terisi.filter(function (x) { return x[0] <= kini && x[1] >= kini; })[0];
        terisi.hidden = !r.terisi.length;
        terisi.textContent = 'Sudah dipesan: ' + r.terisi.map(function (x) { return tulis(x[0]) + ' – ' + tulis(x[1]); }).join('; ');
        var pesan = '';
        if (bentrok) pesan = 'Tanggal ini sudah dipesan orang lain (' + tulis(bentrok[0]) + ' – ' + tulis(bentrok[1]) + '). Tempat ini baru kosong mulai ' + tulis(kosong) + '.';
        else if (kosong > batas && !sendiri) pesan = 'Tempat ini penuh untuk lama tampil itu. Pilih tempat lain atau kurangi lamanya.';
        else if (awal > kini && r.terisi.length) pesan = (dipakai ? 'Tempat ini sedang dipakai iklan lain. ' : 'Tempat ini sudah dipesan untuk beberapa tanggal. ') + 'Iklan Anda tidak langsung tampil, tetapi mulai ' + tulis(awal) + '.';
        var tahan = !!bentrok || (!sendiri && kosong > batas);
        info.hidden = akhir.hidden = !pesan;
        info.querySelector('span').textContent = akhir.textContent = pesan;
        [info, akhir].forEach(function (k) { k.classList.toggle('cms-psn-info--bentrok', tahan); });
        pindah.hidden = info.querySelector('br').hidden = !(bentrok && kosong <= batas);
        pindah.textContent = 'Pakai tanggal ' + tulis(kosong);
        if (tahan) form.dataset.tahan = pesan; else { delete form.dataset.tahan; mulai.closest('[data-isian]').querySelectorAll('.cms-psn-galat').forEach(function (p) { p.remove(); }); }
        kotak.hidden = !sah || !awal || tahan;
        if (kotak.hidden) return;
        kotak.firstChild.textContent = 'Tampil ' + tulis(awal) + ' sampai ' + tulis(selesai);
        kotak.lastChild.textContent = 'Rp' + (r.harga[satuan.value] * n).toLocaleString('id-ID');
    };
    pindah.addEventListener('click', function () { sendiri = false; atur(); });
    mulai.addEventListener('input', function () { sendiri = true; });
    form.addEventListener('input', atur);
    form.addEventListener('change', atur);
    @if(old('mulai')) sendiri = true; @endif
    atur();
})();
</script>
@endsection
