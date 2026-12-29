{{--
    Polling di halaman publik: sebelum memilih tampil pilihannya, sesudahnya hasilnya. Satu ketukan langsung terkirim.
    Warna teks mengikuti template. Warna aksen bisa ditentukan template dengan --polling-warna.
--}}
@php
    $sudah = filled($cookieValue);
    $keterangan = \Leazycms\Web\Support\PollingPlacement::keterangan($data);
    $bergambar = $options->contains(fn ($o) => filled($o->image));
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $huruf = fn ($o) => mb_strtoupper(mb_substr(trim($o->name), 0, 1));
@endphp
<div class="polling-form polling-form-{{ $data->id }}" data-topik="{{ $data->id }}" data-kirim="{{ url('pollingentry/submit') }}" data-segar="{{ url('captcha/refresh') }}" data-token="{{ csrf_token() }}" role="group" aria-label="{{ $data->title }}">
<style>
.polling-form{--pol:var(--polling-warna,var(--color-brand-600,var(--bs-primary,#2563eb)));max-width:560px;margin-right:auto;margin-left:auto;line-height:1.45;text-align:left}
.polling-form *,.polling-form *::before{box-sizing:border-box}
.polling-form [hidden]{display:none!important}
.polling-form .polling-title{margin:0 0 4px;padding:0;color:inherit;font-family:inherit;font-size:20px;font-weight:700;line-height:1.35;text-align:center;text-wrap:balance}
.polling-form .pol-uraian{margin:0 0 10px;padding:0;color:inherit;font-size:16px;line-height:1.5;text-align:center;text-wrap:pretty;overflow-wrap:anywhere}
.polling-form .pol-ket{margin:0 0 18px;padding:0;color:inherit;font-size:14px;text-align:center;opacity:.75}
.polling-form .pol-daftar{display:grid;gap:10px;margin:0;padding:0}
.polling-form .pol-daftar--gambar{grid-template-columns:repeat(auto-fit,minmax(min(46%,150px),1fr));gap:12px}
/* Empat kartu berjajar atau 2 x 2, supaya tidak ada satu yang tertinggal sendiri di baris terakhir */
.polling-form .pol-daftar--4{grid-template-columns:repeat(auto-fit,minmax(min(46%,118px),1fr))}
.polling-form .pol-daftar--4 .pol-jawab{font-size:15px}
.polling-form .pol-daftar--2 .pol-foto{aspect-ratio:4/3}
.polling-form .pol-jawab{position:relative;display:flex;align-items:center;gap:12px;width:100%;min-height:54px;margin:0;padding:12px 16px;border:2px solid rgba(128,128,128,.32);border-radius:14px;background:rgba(128,128,128,.05);color:inherit;font:inherit;font-size:16px;font-weight:600;line-height:1.4;text-align:left;text-transform:none;letter-spacing:normal;box-shadow:none;cursor:pointer;transition:border-color .15s,background-color .15s,transform .15s;-webkit-tap-highlight-color:transparent}
.polling-form .pol-jawab:focus-visible,.polling-form .pol-ganti:focus-visible{outline:3px solid var(--pol);outline-offset:2px}
.polling-form .pol-jawab:active{transform:scale(.98)}
.polling-form .pol-jawab.dipilih{border-color:var(--pol);background:color-mix(in srgb,var(--pol) 12%,transparent)}
.polling-form .pol-jawab:disabled{cursor:default}
.polling-form .pol-jawab:disabled:not(.dipilih){opacity:.5}
.polling-form .pol-teks{flex:1;min-width:0;overflow-wrap:anywhere}
.polling-form .pol-tanda{display:flex;flex:none;align-items:center;justify-content:center;width:24px;height:24px;border:2px solid rgba(128,128,128,.6);border-radius:50%;color:#fff;transition:border-color .15s}
.polling-form .pol-tanda svg{width:14px;height:14px;margin:0;opacity:0}
.polling-form .dipilih .pol-tanda{border-color:var(--pol);background:var(--pol)}
.polling-form .dipilih .pol-tanda svg{opacity:1}
.polling-form .mengirim .pol-tanda{border-color:var(--pol);border-top-color:transparent;background:none;animation:pol-putar .7s linear infinite}
.polling-form .mengirim .pol-tanda svg{opacity:0}
.polling-form .pol-daftar--gambar .pol-jawab{flex-direction:column;align-items:stretch;justify-content:flex-start;gap:0;padding:0;overflow:hidden;text-align:center}
.polling-form .pol-daftar--gambar .pol-teks{flex:none;padding:12px 10px}
.polling-form .pol-daftar--gambar .pol-tanda{position:absolute;top:10px;right:10px;width:30px;height:30px;border-color:#fff;background-color:rgba(15,23,42,.35)}
.polling-form .pol-daftar--gambar .dipilih .pol-tanda{background-color:var(--pol)}
.polling-form .pol-daftar--gambar .mengirim .pol-tanda{border-color:#fff;border-top-color:transparent}
.polling-form .pol-foto{position:relative;display:flex;align-items:center;justify-content:center;width:100%;aspect-ratio:1/1;background:color-mix(in srgb,var(--pol) 14%,transparent);font-size:40px;font-weight:700;overflow:hidden}
.polling-form .pol-foto img{position:absolute;inset:0;display:block;width:100%;height:100%;max-width:none;margin:0;padding:0;border:0;border-radius:0;object-fit:cover;object-position:center 25%;transition:transform .3s}
.polling-form .pol-hasil{display:grid;gap:16px;margin:0;padding:0;list-style:none}
.polling-form .pol-hasil li{display:flex;gap:12px;align-items:center;margin:0;padding:0;list-style:none}
.polling-form .pol-hasil li::before{content:none}
.polling-form .pol-hasil .pol-foto{flex:none;width:52px;border-radius:10px;font-size:20px}
.polling-form .pol-baris{flex:1;min-width:0}
.polling-form .pol-angka{display:flex;gap:12px;align-items:baseline;justify-content:space-between;margin:0 0 6px;font-size:15px}
.polling-form .pol-angka>span{min-width:0;overflow-wrap:anywhere}
.polling-form .pol-angka strong{flex:none;color:inherit;font-size:16px;font-variant-numeric:tabular-nums}
.polling-form .pol-milik{display:inline-block;margin-left:6px;padding:1px 9px;border:1px solid currentColor;border-radius:99px;font-size:12px;font-weight:600;white-space:nowrap}
.polling-form .pol-hasil .saya .pol-angka{font-weight:700}
.polling-form .pol-batang{height:12px;border-radius:99px;background:rgba(128,128,128,.22);overflow:hidden}
.polling-form .pol-batang i{display:block;height:100%;border-radius:99px;background:var(--pol);opacity:.5;animation:pol-tumbuh .8s cubic-bezier(.2,.8,.2,1)}
.polling-form .saya .pol-batang i{opacity:1}
.polling-form .pol-kaki{margin:16px 0 0;font-size:14px;text-align:center}
.polling-form .pol-ganti{display:inline-block;margin:0;padding:8px 12px;border:0;background:none;color:inherit;font:inherit;font-size:14px;font-weight:600;text-decoration:underline;text-underline-offset:3px;box-shadow:none;cursor:pointer}
.polling-form .pol-pesan{margin:14px 0 0;padding:10px 14px;border-radius:10px;background:#fdecea;color:#8f1d14;font-size:14px;text-align:center}
@media (hover:hover){.polling-form .pol-jawab:not(:disabled):hover{border-color:var(--pol)}.polling-form .pol-jawab:not(:disabled):hover .pol-foto img{transform:scale(1.04)}}
@keyframes pol-putar{to{transform:rotate(360deg)}}
@keyframes pol-tumbuh{from{width:0}}
@media (prefers-reduced-motion:reduce){.polling-form *{animation-duration:.01s!important;transition:none!important}.polling-form .mengirim .pol-tanda{animation-duration:2s!important}}
</style>
    <div class="polling-title" role="heading" aria-level="3">{{ $data->title }}</div>
    @if($keterangan !== '')<p class="pol-uraian">{!! nl2br(e($keterangan)) !!}</p>@endif
    <div data-pilih @if($sudah) hidden @endif>
        <p class="pol-ket">Ketuk jawaban Anda{{ $totalVotes ? ' · ' . $angka($totalVotes) . ' suara masuk' : '' }}</p>
        <div class="pol-daftar {{ $bergambar ? 'pol-daftar--gambar pol-daftar--' . $options->count() : '' }}">
            @foreach($options as $o)
                @php $milik = (string) $cookieValue === (string) $o->id; @endphp
                <button type="button" class="pol-jawab {{ $milik ? 'dipilih' : '' }}" data-jawab="{{ $o->id }}">
                    @if($bergambar)<span class="pol-foto" aria-hidden="true">{{ $huruf($o) }}@if($o->image)<img class="no-lazy" src="{{ $o->image }}" alt="" loading="lazy" onerror="this.remove()">@endif</span>@endif
                    <span class="pol-tanda" aria-hidden="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5l3.2 3.2L13 4.8"/></svg></span>
                    <span class="pol-teks">{{ $o->name }}</span>
                </button>
            @endforeach
        </div>
    </div>
    @if($sudah)
        <div data-hasil tabindex="-1" style="outline:0">
            <p class="pol-ket" role="status">Terima kasih, suara Anda sudah tercatat</p>
            <ul class="pol-hasil">
                @foreach($options as $o)
                    @php $milik = (string) $cookieValue === (string) $o->id; @endphp
                    <li class="{{ $milik ? 'saya' : '' }}">
                        @if($bergambar)<span class="pol-foto" aria-hidden="true">{{ $huruf($o) }}@if($o->image)<img class="no-lazy" src="{{ $o->image }}" alt="" loading="lazy" onerror="this.remove()">@endif</span>@endif
                        <div class="pol-baris">
                            <div class="pol-angka"><span>{{ $o->name }}@if($milik) <span class="pol-milik">Pilihan Anda</span>@endif</span><strong>{{ $o->percentage }}%</strong></div>
                            <div class="pol-batang" aria-hidden="true"><i style="width:{{ $o->percentage }}%"></i></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="pol-kaki">{{ $angka($totalVotes) }} suara masuk @if($bolehGanti)<button type="button" class="pol-ganti" data-ganti>Ganti jawaban</button>@endif</div>
        </div>
    @endif
    <p class="pol-pesan" role="alert" hidden></p>
</div>
@include('cms::layouts.interaksi.kontras')
<script>
(function () {
    /* Satu pendengar untuk semua polling, jadi hasil yang baru dimuat ikut berfungsi. Tanpa jQuery. */
    if (window.cmsPolling) return;
    window.cmsPolling = true;
    var kepala = { 'X-Requested-With': 'XMLHttpRequest' };
    var kirim = function (form, jawab, ulang) {
        var data = new FormData();
        data.append('answer', jawab);
        data.append('topic', form.dataset.topik);
        data.append('_token', form.dataset.token);
        return fetch(form.dataset.kirim, { method: 'POST', body: data, headers: kepala, credentials: 'same-origin' }).then(function (r) {
            /* Halaman dari cache membawa token lama: minta yang baru, lalu kirim sekali lagi */
            if (r.status === 419 && !ulang) return fetch(form.dataset.segar, { headers: kepala, credentials: 'same-origin', cache: 'no-store' }).then(function (j) { return j.json(); }).then(function (d) { form.dataset.token = d.csrf; return kirim(form, jawab, true); });
            if (!r.ok) throw r;
            return r.text();
        });
    };
    document.addEventListener('click', function (e) {
        var tombol = e.target.closest && e.target.closest('.polling-form [data-jawab], .polling-form [data-ganti]');
        if (!tombol || tombol.disabled) return;
        var form = tombol.closest('.polling-form'), pilih = form.querySelector('[data-pilih]'), semua = form.querySelectorAll('[data-jawab]'), pesan = form.querySelector('.pol-pesan');
        if (tombol.hasAttribute('data-ganti')) {
            form.querySelector('[data-hasil]').hidden = true;
            pilih.hidden = false;
            (form.querySelector('.dipilih') || semua[0]).focus({ preventScroll: true });
            return;
        }
        pesan.hidden = true;
        semua.forEach(function (b) { b.disabled = true; b.classList.toggle('dipilih', b === tombol); });
        tombol.classList.add('mengirim');
        kirim(form, tombol.dataset.jawab).then(function (html) {
            var baru = new DOMParser().parseFromString(html, 'text/html').querySelector('.polling-form');
            if (!baru) throw null;
            form.replaceWith(baru);
            if (window.cmsKontras) window.cmsKontras();
            var hasil = baru.querySelector('[data-hasil]');
            if (hasil) hasil.focus({ preventScroll: true });
            /* Kartu foto lebih tinggi daripada hasilnya: jaga supaya judulnya tetap terlihat */
            if (baru.getBoundingClientRect().top < 0) baru.scrollIntoView({ block: 'center' });
        }).catch(function (r) {
            semua.forEach(function (b) { b.disabled = false; });
            tombol.classList.remove('mengirim', 'dipilih');
            pesan.textContent = r && r.status === 403 ? 'Polling ini tidak menerima jawaban.' : r && r.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar, lalu ketuk lagi.' : 'Suara belum terkirim. Periksa koneksi internet, lalu ketuk lagi.';
            pesan.hidden = false;
        });
    });
})();
</script>
