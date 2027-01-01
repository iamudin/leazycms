@extends('cms::backend.layout.app', ['title' => 'Google AdSense'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.setting.gaya')
@php
    use Leazycms\Web\Support\Adsense;
    use Leazycms\Web\Support\SiteCategory;
    $keadaan = match (true) {
        !$isi['id'] => ['Belum diisi', 'inactive'],
        $subdomain => ['Menunggu domain sendiri', 'suspended'],
        !$isi['aktif'] => ['Iklan mati', 'suspended'],
        default => ['Iklan menyala', 'active'],
    };
    $belumLengkap = (bool) \Leazycms\Web\Support\AdsensePages::kurang($wajib);
    $situs = (request()->secure() ? 'https://' : 'http://') . $domain;
@endphp
@push('styles')
<style>
    .ads-hal { margin: 0 0 16px; padding: 0; list-style: none; border: 1px solid var(--tnt-garis); border-radius: 12px; }
    .ads-hal li { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; padding: 14px 16px; }
    .ads-hal li + li { border-top: 1px solid var(--tnt-garis); }
    .ads-hal-teks { flex: 1 1 260px; min-width: 0; } .ads-hal-teks small { display: block; margin-top: 3px; font-size: 13px; }
    .ads-hal .tnt-cap, .ads-wajib h2 .tnt-cap { margin-left: 4px; vertical-align: 1px; }
    .ads-hal .tnt-aksi { display: flex; flex-wrap: wrap; gap: 8px; } .ads-hal-pilih { flex-basis: 100%; } .ads-hal-pilih select { max-width: 420px; }
    .ads-wajib.sibuk { opacity: .6; pointer-events: none; }
    .ads-kepala > i { background: #fff1e0 !important; color: #c2570c !important; }
    .ads-atur { display: grid; grid-template-columns: minmax(0, 1fr) clamp(280px, 27vw, 380px); gap: 16px; align-items: start; }
    .ads-atur > div > .tnt-kotak { margin-bottom: 16px; padding: 22px 20px; }
    .ads-atur h2 { margin: 0 0 4px; font-size: 17px; font-weight: 700; } .ads-atur h2 i { margin-right: 6px; }
    .ads-atur h2 + p { margin: 0 0 16px; }
    .ads-atur .set-daftar { margin-bottom: 18px; }
    .ads-langkah { margin: 0; padding: 0; list-style: none; counter-reset: l; }
    .ads-langkah li { position: relative; padding: 0 0 18px 40px; counter-increment: l; }
    .ads-langkah li:last-child { padding-bottom: 0; }
    .ads-langkah li::before { content: counter(l); position: absolute; left: 0; top: 0; display: flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; background: #fff1e0; color: #a34a0a; font-size: 13px; font-weight: 700; }
    .ads-langkah li:not(:last-child)::after { content: ""; position: absolute; left: 13px; top: 30px; bottom: 4px; width: 1px; background: var(--tnt-garis); }
    .ads-langkah b { display: block; line-height: 26px; } .ads-langkah .tnt-aksi { margin-top: 8px; }
    .ads-domain { overflow-wrap: anywhere; font-weight: 600; }
    .ads-atur .tnt-pilih .tnt-redup { display: block; }
    .set .ads-simpan { border: 1px solid var(--tnt-garis); border-radius: 12px; }
    @media (max-width: 991px) { .ads-atur { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="tnt pos usr set">
    <div class="tnt-atas">
        <div class="pos-kepala ads-kepala"><i class="fa fa-money" aria-hidden="true"></i><div><h1>Google AdSense</h1><div class="tnt-redup">Dapatkan penghasilan dari iklan Google di website ini</div></div></div>
        <span class="tnt-cap tnt-cap--{{ $keadaan[1] }}" id="ads-keadaan">{{ $keadaan[0] }}</span>
    </div>
    @if($subdomain)
        <p class="set-peringatan">Website ini masih memakai alamat <strong>{{ $domain }}</strong>. Google hanya menerima domain sendiri, jadi iklan baru tampil setelah domain Anda terpasang. ID penerbit sudah bisa diisi dari sekarang.</p>
    @endif
    @if(($isi['aktif'] || !empty($tenant['aktif'])) && ($hilang = \Leazycms\Web\Support\AdsensePages::kurang($wajib)))
        <p class="set-peringatan">Iklan sedang menyala, tetapi halaman <strong>{{ collect($hilang)->join(', ', ' dan ') }}</strong> tidak lagi terbit. Lengkapi secepatnya supaya akun AdSense Anda tidak bermasalah.</p>
    @endif
    @if($berkasAda)
        <p class="set-peringatan">Ada berkas <strong>ads.txt</strong> di folder public server. Selama berkas itu ada, isinya yang dibaca Google{{ config('modules.multisite_enabled') ? ' untuk semua website' : '' }}, bukan ID di halaman ini. Hapus berkasnya bila ID di sini yang ingin dipakai.</p>
    @endif
    @if($isi['id'] && get_option('allow_search_engine') === 'N')
        <p class="set-peringatan">Website ini disembunyikan dari mesin pencari, sehingga Google bisa menolak peninjauan. Nyalakan di <a wire:navigate href="{{ route('setting') }}#seo">Pengaturan Umum › Pencarian Google</a>.</p>
    @endif
    <form id="ads-form" method="post" action="{{ route('monetisasi') }}">
        @csrf
        <div class="ads-atur">
            <div>
                <section class="tnt-kotak" id="halaman-wajib">
                    <div id="ads-wajib">@include('cms::backend.iklan.wajib')</div>
                    <div class="set-daftar mb-0" style="margin-top:16px">@include('cms::backend.setting.saklar', ['nama' => 'tautan', 'nilai' => 1, 'label' => 'Tampilkan tautannya di bagian bawah website', 'bantuan' => 'Hanya halaman yang belum ada di menu atau footer. Berlaku setelah ID penerbit diisi.', 'aktif' => $tautan])</div>
                </section>
                <section class="tnt-kotak">
                    <h2><i class="fa fa-id-badge" style="color:#c2570c" aria-hidden="true"></i> Akun</h2>
                    <p class="tnt-redup">Tanda verifikasi dan ads.txt dipasang otomatis setelah ID disimpan.</p>
                    <div class="tnt-kolom mb-0"><label for="ads-id">ID penerbit</label><input class="tnt-isian" id="ads-id" name="id" value="{{ $isi['id'] }}" placeholder="pub-0000000000000000" autocomplete="off" spellcheck="false" style="max-width:340px"><p class="tnt-redup">Ada di akun AdSense, menu Akun › Informasi akun. Kode dari Google juga boleh ditempel, ID-nya diambil otomatis.</p></div>
                </section>
                <section class="tnt-kotak">
                    <h2><i class="fa fa-bullhorn" style="color:#2563eb" aria-hidden="true"></i> Iklan di website ini</h2>
                    <p class="tnt-redup">Letak iklan di dalam halaman ditentukan Google.</p>
                    <div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => 'aktif', 'nilai' => 1, 'label' => 'Tampilkan iklan', 'bantuan' => 'Nyalakan setelah website disetujui Google.', 'aktif' => $isi['aktif'], 'terkunci' => $belumLengkap && !$isi['aktif']])</div>
                    <p class="set-peringatan ads-kunci" @if(!$belumLengkap) hidden @endif><i class="fa fa-lock" aria-hidden="true"></i> Terbitkan dulu semua <a href="#halaman-wajib">halaman wajib</a> untuk menyalakan iklan.</p>
                    <div class="tnt-kolom"><span class="tnt-label">Halaman</span><div class="tnt-pilihan">
                        @foreach(Adsense::HALAMAN as $k => [$nama, $ket])<label class="tnt-pilih"><input type="checkbox" name="halaman[]" value="{{ $k }}" @checked(in_array($k, $isi['halaman'], true))><span><b>{{ $nama }}</b><span class="tnt-redup">{{ $ket }}</span></span></label>@endforeach
                    </div></div>
                    @if($modul->isNotEmpty())
                        <div class="tnt-kolom mb-0"><span class="tnt-label">Jenis konten yang boleh memuat iklan</span><div class="tnt-pilihan">
                            @foreach($modul as $m)<label class="tnt-pilih"><input type="checkbox" name="buka[]" value="{{ $m->name }}" @checked(!in_array($m->name, $isi['tutup'], true))><span><b>{{ $m->title }}</b></span></label>@endforeach
                        </div></div>
                    @endif
                </section>
                @if($tenant)
                    <section class="tnt-kotak">
                        <h2><i class="fa fa-globe" style="color:#0f766e" aria-hidden="true"></i> Iklan Anda di website tenant</h2>
                        <p class="tnt-redup">Berlaku untuk tenant beralamat *.{{ $domain }}, memakai ID dan pilihan halaman di atas. Penghasilannya masuk ke akun Anda.</p>
                        <div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => 'tenant_aktif', 'nilai' => 1, 'label' => 'Tampilkan iklan di website tenant', 'bantuan' => 'Tenant yang diberi izin Bebas iklan tetap tanpa iklan.', 'aktif' => $tenant['aktif'], 'terkunci' => $belumLengkap && !$tenant['aktif']])</div>
                        <p class="set-peringatan">Isi website tenant ikut dinilai Google. Pelanggaran di satu website bisa membuat akun AdSense Anda dibatasi.</p>
                        <div class="tnt-kolom"><span class="tnt-label">Hanya di website berkategori</span><div class="tnt-pilihan">
                            @foreach(SiteCategory::all() as $k => $ket)<label class="tnt-pilih"><input type="checkbox" name="kategori[]" value="{{ $k }}" @checked(in_array($k, $tenant['kategori'], true))><span><b>{{ $k }}</b><span class="tnt-redup">{{ $jumlah[$k] ?? 0 }} website aktif</span></span></label>@endforeach
                            <label class="tnt-pilih"><input type="checkbox" name="tanpa_kategori" value="1" @checked($tenant['tanpa_kategori'])><span><b>Belum berkategori</b><span class="tnt-redup">{{ $jumlah[''] ?? 0 }} website aktif</span></span></label>
                        </div></div>
                        <p class="tnt-redup mb-0">Tenant yang memakai domain sendiri bisa memasang akun AdSense miliknya setelah izin <strong>Google AdSense</strong> dinyalakan di menu Tenants.</p>
                    </section>
                @endif
            </div>
            <div>
                <section class="tnt-kotak">
                    <h2><i class="fa fa-list-ol" style="color:#7c3aed" aria-hidden="true"></i> Cara memulai</h2>
                    <p class="tnt-redup">Peninjauan Google biasanya memakan beberapa hari.</p>
                    <ol class="ads-langkah">
                        <li><b>Terbitkan halaman wajib</b><span class="tnt-redup">Google menolak website yang belum punya halaman ini.</span></li>
                        <li><b>Isi dan simpan ID penerbit</b><span class="tnt-redup">Belum punya akun? Daftar dulu di Google AdSense.</span></li>
                        <li><b>Tambahkan domain ini di AdSense</b><span class="ads-domain">{{ $domain }}</span><div class="tnt-aksi"><button type="button" class="tnt-tombol" data-salin-teks="{{ $domain }}"><i class="fa fa-copy" style="color:#2563eb" aria-hidden="true"></i> Salin</button><a class="tnt-tombol" href="https://adsense.google.com/" target="_blank" rel="noopener"><i class="fa fa-external-link" style="color:#15803d" aria-hidden="true"></i> Buka AdSense</a></div></li>
                        <li><b>Pilih verifikasi dan minta tinjauan</b><span class="tnt-redup">Pilih cara Tag meta atau Cuplikan ads.txt. Keduanya sudah terpasang di sini.</span>@if($isi['id'] && !$subdomain)<div class="tnt-aksi"><a class="tnt-tombol" href="{{ $situs }}/ads.txt" target="_blank" rel="noopener">Lihat ads.txt</a></div>@endif</li>
                        <li><b>Nyalakan Iklan otomatis di AdSense</b><span class="tnt-redup">Menu Iklan, pilih situs ini, lalu Iklan otomatis.</span></li>
                        <li><b>Nyalakan Tampilkan iklan di sini</b><span class="tnt-redup">Iklan pertama bisa muncul sekitar satu jam kemudian.</span></li>
                    </ol>
                </section>
                <section class="tnt-kotak"><h2><i class="fa fa-hand-paper-o" style="color:#b42318" aria-hidden="true"></i> Penting</h2><p class="tnt-redup mb-0">Jangan mengklik iklan di website sendiri atau meminta orang lain mengkliknya. Google bisa menutup akunnya.</p></section>
            </div>
        </div>
        <div class="tnt-simpan ads-simpan"><span class="set-belum" hidden><i class="fa fa-circle" style="font-size:9px" aria-hidden="true"></i> Ada perubahan yang belum disimpan</span><button type="submit" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
    </form>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.layout.formulir')
    <script>
        $(function () {
            var form = document.getElementById('ads-form');
            // Halaman wajib: buat, pilih, dan terbitkan tanpa memuat ulang. Isian lain di formulir tidak ikut berubah.
            var kotak = document.getElementById('ads-wajib');
            var kirim = function (isi) {
                kotak.firstElementChild.classList.add('sibuk');
                $.ajax({ url: @json(route('monetisasi.halaman')), method: 'POST', data: $.extend({ _token: form.elements._token.value }, isi), headers: { Accept: 'application/json' } }).done(function (r) {
                    kotak.innerHTML = r.html;
                    notif($('<i>').text(r.message).html(), r.gagal ? 'danger' : 'success');
                    var siap = kotak.firstElementChild.dataset.siap === '1';
                    form.querySelector('.ads-kunci').hidden = siap;
                    ['aktif', 'tenant_aktif'].forEach(function (n) { var s = form.elements[n]; if (s && !s.checked) s.disabled = !siap; });
                }).fail(function (x) {
                    kotak.firstElementChild.classList.remove('sibuk');
                    notif($('<i>').text(x.status === 419 ? 'Sesi Anda habis. Muat ulang halaman ini.' : ((x.responseJSON || {}).message || 'Server tidak menjawab. Coba lagi.')).html(), 'danger');
                });
            };
            kotak.addEventListener('click', function (e) {
                var b = e.target.closest('[data-hal]');
                if (!b) return;
                if (b.dataset.hal === 'buka-pilihan') {
                    var p = b.closest('li').querySelector('.ads-hal-pilih');
                    p.hidden = !p.hidden;
                    b.setAttribute('aria-expanded', String(!p.hidden));
                    return p.hidden || p.querySelector('select').focus();
                }
                if (b.dataset.hal === 'buat') return kirim({ aksi: 'buat', kunci: b.dataset.kunci });
                konfirmasi({ title: 'Terbitkan ' + b.dataset.judul + '?', text: 'Pastikan isinya sudah Anda baca dan sesuai. Halaman langsung bisa dibuka pengunjung.', type: 'info', confirmButtonText: 'Terbitkan' }, function (ya) { if (ya) kirim({ aksi: 'terbitkan', kunci: b.dataset.kunci }); });
            });
            kotak.addEventListener('change', function (e) {
                if (e.target.matches('select[data-kunci]') && e.target.value) kirim({ aksi: 'pilih', kunci: e.target.dataset.kunci, post: e.target.value });
            });
            LzFormulir(form, { tersimpan: function (r) {
                form.elements.id.value = r.id || '';
                @if(!$subdomain)
                    var cap = document.getElementById('ads-keadaan');
                    cap.textContent = !r.id ? 'Belum diisi' : (r.aktif ? 'Iklan menyala' : 'Iklan mati');
                    cap.className = 'tnt-cap tnt-cap--' + (!r.id ? 'inactive' : (r.aktif ? 'active' : 'suspended'));
                @endif
            } });
        });
    </script>
@endpush
@endsection
