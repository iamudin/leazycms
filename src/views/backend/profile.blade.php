@extends('cms::backend.layout.app', ['title' => 'Identitas Website'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.setting.gaya')
@php
    $bisa = !app()->configurationIsCached() || config('modules.multisite_enabled');
    $logo = get_option('logo_organisasi') && media_exists(get_option('logo_organisasi')) ? get_option('logo_organisasi') : null;
    // Baris baru tersimpan sebagai <br>; dikembalikan jadi satu baris baru supaya tidak bertambah tiap disimpan
    $teks = fn ($k) => html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>\r?\n?/i', "\n", (string) get_option($k))));
    $bagian = [
        'identitas' => ['Nama dan logo', 'fa-id-card-o', '#2563eb', 'Nama, logo, keterangan, dan jam kerja'],
        'visi' => ['Visi dan misi', 'fa-bullseye', '#7c3aed', 'Tujuan organisasi yang tampil di halaman profil'],
        'alamat' => ['Alamat dan peta', 'fa-map-marker', '#b42318', 'Supaya pengunjung mudah menemukan lokasi Anda'],
        'kontak' => ['Kontak', 'fa-phone', '#15803d', 'Cara pengunjung menghubungi Anda'],
        'medsos' => ['Media sosial', 'fa-share-alt', '#0284c7', 'Tautan ke akun resmi Anda'],
        'sambutan' => ['Sambutan suara', 'fa-volume-up', '#c2570c', 'Ucapan yang dibacakan di halaman utama'],
        'halaman' => ['Halaman profil', 'fa-file-text-o', '#0f766e', 'Halaman berisi cerita tentang organisasi Anda'],
    ];
    // [nama isian, sebutan, bagian] untuk hitungan kelengkapan
    $penting = [['logo_organisasi', 'logo', 'identitas'], ['nama_organisasi', 'nama', 'identitas'], ['keterangan_organisasi', 'keterangan', 'identitas'], ['jam_kerja_organisasi', 'jam kerja', 'identitas'],
        ['visi', 'visi', 'visi'], ['misi', 'misi', 'visi'], ['alamat', 'alamat', 'alamat'], ['latitude', 'titik peta', 'alamat'], ['email', 'email', 'kontak'], ['telepon', 'telepon', 'kontak'], ['whatsapp', 'WhatsApp', 'kontak'], ['facebook,instagram,twitter,youtube', 'media sosial', 'medsos']];
    $halaman = collect(array_merge(['Sejarah', 'Visi dan Misi', 'Struktur Organisasi'], (array) config('modules.static_menu_profile')))->unique()->mapWithKeys(fn ($h) => [(string) str($h)->slug() => $h === 'Visi dan Misi' ? $h : (string) str($h)->headline()]);
    $adaHalaman = get_module('page') ? query()->onType('page')->whereIn('slug', $halaman->keys())->when(config('modules.multisite_enabled') && app()->has('tenant'), fn ($q) => $q->where('posts.tenant_id', tenant()->id))->get(['id', 'slug', 'status', 'url', 'type'])->keyBy('slug') : null;
@endphp
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<style>
    .prf .set-kepala > i { background: #eaf1fe !important; color: #2563eb !important; }
    .prf-lengkap { min-width: 240px; max-width: 420px; flex: 0 1 420px; }
    .prf-lengkap > div:first-child { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; font-weight: 600; }
    .prf-lengkap .tnt-meter { height: 8px; }
    .prf-atas { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 0 24px; }
    .prf .prf-atas .media-preview-wrapper { flex-direction: column; align-items: stretch; text-align: center; }
    .prf .prf-atas .media-preview-wrapper img { max-width: 100%; height: 130px; margin: 0 auto; }
    .prf .ql-toolbar.ql-snow { border-color: #cbd5e1; border-radius: 8px 8px 0 0; background: #f8fafc; }
    .prf .ql-container.ql-snow { height: 220px; border-color: #cbd5e1; border-radius: 0 0 8px 8px; font-size: 14px; }
    .prf-empat { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap: 0 16px; }
    .profil-peta { margin-bottom: 18px; }
    .profil-peta-alat { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
    .profil-peta-cari { position: relative; flex: 1 1 260px; }
    .profil-peta-cari > i { position: absolute; top: 13px; left: 13px; color: #64748b; }
    .profil-peta-cari input { padding-left: 36px; }
    .profil-peta-hasil { position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 1001; max-height: 260px; overflow: auto; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; box-shadow: 0 12px 28px rgba(15, 23, 42, .14); }
    .profil-peta-hasil button { display: block; width: 100%; padding: 10px 13px; border: 0; border-bottom: 1px solid #eef2f6; background: none; color: #0f172a; font-size: 14px; text-align: left; cursor: pointer; }
    .profil-peta-hasil button:hover, .profil-peta-hasil button:focus { background: #f5f8ff; }
    .profil-peta-hasil p { margin: 0; padding: 10px 13px; color: var(--tnt-redup); }
    .profil-peta-kanvas { height: 380px; border: 1px solid #cbd5e1; border-radius: 12px; background: #e2e8f0; z-index: 0; }
    .profil-peta-kabar { margin-top: 8px; color: var(--tnt-redup); font-size: 13px; }
    .profil-peta-kabar.ok { color: #15803d; } .profil-peta-kabar.galat { color: #b42318; }
    .prf .tnt-isian.baru-terisi { border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34, 197, 94, .18); }
    .prf-halaman { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 12px; }
    .prf-halaman article { display: flex; flex-direction: column; gap: 12px; padding: 16px; border: 1px solid var(--tnt-garis); border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
    .prf-halaman article:hover { border-color: #94a3b8; box-shadow: 0 8px 22px rgba(15, 23, 42, .08); }
    .prf-halaman header { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; }
    .prf-halaman h3 { margin: 0; padding: 0; border: 0; font-size: 15px; }
    @media (max-width: 1199px) { .prf-atas { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 575px) { .profil-peta-kanvas { height: 300px; } .profil-peta-alat .tnt-tombol { width: 100%; } .prf-lengkap { flex: 1 1 100%; max-width: none; } }
</style>
@endpush
<div class="tnt pos usr set prf">
    <div class="tnt-atas">
        <div class="pos-kepala set-kepala"><i class="fa fa-building-o" aria-hidden="true"></i><div><h1>Identitas Website</h1><div class="tnt-redup">Nama, logo, alamat, dan kontak yang tampil di seluruh website</div></div></div>
        @if($bisa)<div class="prf-lengkap" id="prf-lengkap" data-penting='@json($penting)'><div><span>Kelengkapan data</span><span data-persen></span></div><div class="tnt-meter"><span style="width:0"></span></div><div class="tnt-redup" data-kurang></div></div>@endif
    </div>
    @include('cms::backend.layout.error')
    @if(!$bisa)
        <div class="tnt-kotak tnt-kosong"><i class="fa fa-lock" style="font-size:34px;color:#a9b6c6" aria-hidden="true"></i><p class="mt-3">Identitas website terkunci karena cache pengaturan sedang menyala.</p><a wire:navigate href="{{ route('setting') }}#cache" class="tnt-tombol tnt-tombol--utama">Buka pengaturan cache</a></div>
    @else
    <form method="POST" action="{{ route('profile') }}" class="tnt-atur" id="form-profil" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <nav class="tnt-nav" aria-label="Bagian identitas website">
            @foreach($bagian as $k => [$n, $ikon, $warna])<button type="button" data-bagian="{{ $k }}" class="{{ $loop->first ? 'kini' : '' }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $n }}</button>@endforeach
        </nav>
        <div class="tnt-kotak">
            <section class="tnt-bagian kini" id="set-identitas"><h2>{{ $bagian['identitas'][0] }}</h2><p class="tnt-redup">{{ $bagian['identitas'][3] }}</p>
                <div class="prf-atas">
                    @include('cms::backend.setting.gambar', ['nama' => 'logo_organisasi', 'label' => 'Logo organisasi', 'bantuan' => 'PNG, JPG, atau WebP. Maksimal 5 MB.', 'terima' => 'image/webp,image/png,image/jpeg', 'kini' => $logo])
                    <div>
                        <div class="tnt-dua">
                            @include('cms::backend.setting.isian', ['nama' => 'nama_organisasi', 'label' => 'Nama organisasi', 'contoh' => 'Contoh: Dinas Pendidikan Bengkalis', 'wajib' => true])
                            @include('cms::backend.setting.isian', ['nama' => 'singkatan_organisasi', 'label' => 'Singkatan', 'contoh' => 'Contoh: DISDIK'])
                        </div>
                        @include('cms::backend.setting.isian', ['nama' => 'keterangan_organisasi', 'label' => 'Keterangan', 'jenis' => 'panjang', 'contoh' => 'Penjelasan singkat tentang organisasi Anda'])
                        @include('cms::backend.setting.isian', ['nama' => 'jam_kerja_organisasi', 'label' => 'Jam kerja', 'jenis' => 'panjang', 'baris' => 4, 'awal' => $teks('jam_kerja_organisasi'), 'contoh' => "Senin - Kamis: 08.00 - 16.00\nJumat: 08.00 - 11.30\nSabtu - Minggu: Tutup", 'bantuan' => 'Satu hari atau rentang hari per baris.'])
                    </div>
                </div>
            </section>

            <section class="tnt-bagian" id="set-visi"><h2>{{ $bagian['visi'][0] }}</h2><p class="tnt-redup">{{ $bagian['visi'][3] }}</p>
                @include('cms::backend.setting.isian', ['nama' => 'visi', 'label' => 'Visi', 'jenis' => 'panjang', 'awal' => $teks('visi'), 'contoh' => 'Gambaran masa depan yang ingin dicapai'])
                <div class="tnt-kolom"><span class="tnt-label">Misi</span><div id="misi-editor">{!! strip_tags((string) get_option('misi'), '<p><br><ul><ol><li><b><strong><i><em><u>') !!}</div><input type="hidden" name="misi" id="misi-input" value="{{ get_option('misi') }}"><p class="tnt-redup">Gunakan tombol daftar bernomor supaya tiap misi mudah dibaca.</p></div>
            </section>

            <section class="tnt-bagian" id="set-alamat"><h2>{{ $bagian['alamat'][0] }}</h2><p class="tnt-redup">{{ $bagian['alamat'][3] }}</p>
                @include('cms::backend.setting.isian', ['nama' => 'alamat', 'label' => 'Alamat lengkap', 'jenis' => 'panjang', 'baris' => 2, 'contoh' => 'Nama jalan, nomor, dan kode pos'])
                <div class="profil-peta" data-profil-peta>
                    <span class="tnt-label">Titik di peta</span>
                    <div class="profil-peta-alat">
                        <div class="profil-peta-cari" data-abaikan><i class="fa fa-search" aria-hidden="true"></i><input type="search" class="tnt-isian" data-peta-cari autocomplete="off" placeholder="Cari tempat, misalnya Kantor Bupati Bengkalis" aria-label="Cari tempat di peta"><div class="profil-peta-hasil" data-peta-hasil hidden></div></div>
                        <button type="button" class="tnt-tombol" data-peta-gps><i class="fa fa-crosshairs" style="color:#2563eb" aria-hidden="true"></i> Lokasi saya</button>
                    </div>
                    <div class="profil-peta-kanvas" data-peta-kanvas></div>
                    <div class="profil-peta-kabar" data-peta-kabar aria-live="polite">Klik peta atau geser penanda ke lokasi kantor. Wilayah di bawah terisi otomatis bila terdeteksi.</div>
                </div>
                <div class="prf-empat">
                    @foreach(['kelurahan' => 'Kelurahan / desa', 'kecamatan' => 'Kecamatan', 'kabupaten' => 'Kabupaten / kota', 'provinsi' => 'Provinsi'] as $k => $n)@include('cms::backend.setting.isian', ['nama' => $k, 'label' => $n])@endforeach
                </div>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'latitude', 'label' => 'Latitude', 'contoh' => '1.4667', 'bantuan' => 'Boleh menempel "latitude, longitude" sekaligus dari Google Maps.'])
                    @include('cms::backend.setting.isian', ['nama' => 'longitude', 'label' => 'Longitude', 'contoh' => '102.1095'])
                </div>
            </section>

            <section class="tnt-bagian" id="set-kontak"><h2>{{ $bagian['kontak'][0] }}</h2><p class="tnt-redup">{{ $bagian['kontak'][3] }}</p>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'email', 'label' => 'Email resmi', 'jenis' => 'email', 'lambang' => 'fa fa-envelope', 'tinta' => '#2563eb', 'contoh' => 'nama@organisasi.go.id'])
                    @include('cms::backend.setting.isian', ['nama' => 'telepon', 'label' => 'Nomor telepon', 'jenis' => 'tel', 'lambang' => 'fa fa-phone', 'tinta' => '#475569', 'contoh' => '0766 123456'])
                    <div>@include('cms::backend.setting.isian', ['nama' => 'whatsapp', 'label' => 'WhatsApp', 'jenis' => 'tel', 'lambang' => 'fa fa-whatsapp', 'tinta' => '#15803d', 'contoh' => '081234567890'])<a href="#" id="prf-wa" class="tnt-tombol mb-3" target="_blank" rel="noopener" hidden><i class="fa fa-external-link" aria-hidden="true"></i> Coba buka chat</a></div>
                </div>
                <div class="tnt-kolom prf-melayang"><input type="hidden" name="float_btn_whatsapp" value="N"><div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => 'float_btn_whatsapp', 'nilai' => 'Y', 'label' => 'Tampilkan tombol WhatsApp melayang', 'bantuan' => 'Tombol chat di pojok layar website.', 'aktif' => get_option('float_btn_whatsapp', 'N') === 'Y'])</div></div>
            </section>

            <section class="tnt-bagian" id="set-medsos"><h2>{{ $bagian['medsos'][0] }}</h2><p class="tnt-redup">{{ $bagian['medsos'][3] }}. Cukup tulis nama akunnya, misalnya @namaorganisasi.</p>
                <div class="tnt-dua">
                    @foreach(['facebook' => ['Facebook', '#1877f2', 'https://facebook.com/'], 'instagram' => ['Instagram', '#d62976', 'https://instagram.com/'], 'twitter' => ['X (Twitter)', '#0f172a', 'https://x.com/'], 'youtube' => ['YouTube', '#dc2626', 'https://youtube.com/@']] as $k => [$n, $w, $dasar])
                        <div class="prf-akun" data-dasar="{{ $dasar }}">@include('cms::backend.setting.isian', ['nama' => $k, 'label' => $n, 'lambang' => 'fa fa-' . ($k === 'twitter' ? 'x-twitter' : $k), 'tinta' => $w, 'contoh' => $dasar . 'namaorganisasi'])</div>
                    @endforeach
                </div>
            </section>

            <section class="tnt-bagian" id="set-sambutan"><h2>{{ $bagian['sambutan'][0] }}</h2><p class="tnt-redup">{{ $bagian['sambutan'][3] }}</p>
                <div class="set-daftar mb-4">@include('cms::backend.setting.saklar', ['nama' => 'welcome_speech_active', 'nilai' => 'Y', 'label' => 'Bacakan sambutan di halaman utama', 'bantuan' => 'Terdengar saat pengunjung pertama kali membuka halaman utama.', 'aktif' => get_option('welcome_speech_active', 'N') === 'Y'])</div>
                @include('cms::backend.setting.isian', ['nama' => 'welcome_speech', 'label' => 'Kalimat sambutan', 'jenis' => 'panjang', 'contoh' => 'Selamat datang di website resmi ' . (get_option('nama_organisasi') ?: 'kami'), 'bantuan' => 'Satu atau dua kalimat pendek paling enak didengar.'])
                <button type="button" class="tnt-tombol" id="prf-dengar"><i class="fa fa-play" style="color:#c2570c" aria-hidden="true"></i> <span>Dengarkan contoh</span></button>
            </section>

            <section class="tnt-bagian" id="set-halaman"><h2>{{ $bagian['halaman'][0] }}</h2><p class="tnt-redup">{{ $bagian['halaman'][3] }}</p>
                <div class="prf-halaman">
                    @foreach($halaman as $slug => $n)
                        @php $h = $adaHalaman?->get($slug); @endphp
                        <article>
                            <header><h3>{{ $n }}</h3><span class="tnt-cap {{ !$h ? '' : ($h->status === 'publish' ? 'tnt-cap--active' : 'tnt-cap--suspended') }}">{{ !$h ? 'Belum dibuat' : ($h->status === 'publish' ? 'Terbit' : 'Draf') }}</span></header>
                            <div class="tnt-aksi">
                                @if($h)
                                    <a wire:navigate href="{{ route('page.edit', $h->id) }}" class="tnt-tombol"><i class="fa fa-pencil" style="color:#2563eb" aria-hidden="true"></i> Ubah</a>
                                    @if($h->status === 'publish')<a href="{{ url($h->url) }}" target="_blank" rel="noopener" class="tnt-tombol tnt-tombol--ikon" title="Lihat di website" aria-label="Lihat {{ $n }} di website"><i class="fa fa-external-link" aria-hidden="true"></i></a><button type="button" class="tnt-tombol tnt-tombol--ikon" data-salin-teks="{{ url($h->url) }}" title="Salin alamat" aria-label="Salin alamat {{ $n }}"><i class="fa fa-copy" aria-hidden="true"></i></button>@endif
                                @elseif(Route::has('page.create'))
                                    <a href="{{ route('page.create') }}?slug={{ $slug }}" class="tnt-tombol"><i class="fa fa-plus" style="color:#2563eb" aria-hidden="true"></i> Buat halaman</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <div class="tnt-simpan"><span class="set-belum" hidden><i class="fa fa-circle" style="font-size:9px" aria-hidden="true"></i> Ada perubahan yang belum disimpan</span><button type="submit" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
        </div>
    </form>
    @endif
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.layout.sorot')
    @if($bisa)
    @include('cms::backend.layout.formulir')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/profile-form.js') !!}</script>
    <script>
        $(function () {
            var form = document.getElementById('form-profil');
            var alat = LzFormulir(form, {
                pesan: 'Identitas website disimpan.',
                bagian: function (nama) { if (nama === 'alamat') form.dispatchEvent(new Event('peta-tampil')); },
                tersimpan: function () { alat.segarkan().done(function () { hitung(); penanda(); }); }
            });
            if (!alat) return;
            var isian = function (n) { return form.elements[n]; };

            /* Kelengkapan dihitung langsung dari isian yang terlihat */
            var kotak = document.getElementById('prf-lengkap'), penting = JSON.parse(kotak.dataset.penting);
            var terisi = function (n) {
                if (n === 'logo_organisasi') return !!form.querySelector('.set-gambar img') && !form.querySelector('.removed-media-hidden') || Array.prototype.some.call(form.querySelectorAll('[name=logo_organisasi]'), function (i) { return !!i.value; });
                return n.split(',').some(function (k) { return isian(k) && isian(k).value.replace(/<[^>]*>/g, '').trim() !== ''; });
            };
            function hitung() {
                var kurang = penting.filter(function (p) { return !terisi(p[0]); }), persen = Math.round((penting.length - kurang.length) / penting.length * 100);
                kotak.querySelector('[data-persen]').textContent = persen + '%';
                kotak.querySelector('.tnt-meter span').style.width = persen + '%';
                kotak.querySelector('[data-kurang]').innerHTML = kurang.length ? 'Belum diisi: ' + kurang.slice(0, 3).map(function (p) { return '<button type="button" class="tnt-tautan" data-ke="' + p[2] + '" data-isian="' + p[0].split(',')[0] + '">' + p[1] + '</button>'; }).join(', ') + (kurang.length > 3 ? ', dan ' + (kurang.length - 3) + ' lainnya' : '') : 'Semua data penting sudah terisi.';
            }
            /* Titik kuning di menu ikut hilang begitu data pentingnya tersimpan */
            function penanda() {
                var titik = document.querySelector('[data-identitas-kurang]');
                if (titik && @json(\Leazycms\Web\Support\TemplateNeeds::IDENTITAS_PENTING).every(terisi)) titik.remove();
            }
            kotak.addEventListener('click', function (e) {
                var b = e.target.closest('[data-ke]');
                if (!b) return;
                alat.buka(b.dataset.ke);
                var i = isian(b.dataset.isian);
                if (i && i.focus && i.offsetParent) i.focus();
            });
            form.addEventListener('input', hitung);
            hitung();

            var pasangMisi = function (coba) {
                if (!window.Quill) return coba < 100 && setTimeout(function () { pasangMisi(coba + 1); }, 100);
                var q = new Quill('#misi-editor', { theme: 'snow', modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']] } });
                q.on('text-change', function () {
                    var i = isian('misi');
                    i.value = q.getText().trim() === '' ? '' : q.root.innerHTML;
                    i.dispatchEvent(new Event('input', { bubbles: true }));
                });
            };
            pasangMisi(0);

            var wa = document.getElementById('prf-wa');
            var tautanWa = function () {
                var n = isian('whatsapp').value.replace(/\D/g, '').replace(/^0/, '62');
                wa.hidden = n.length < 9;
                wa.href = 'https://wa.me/' + n;
                form.querySelector('.prf-melayang small').textContent = n ? 'Tombol chat di pojok layar website.' : 'Isi dulu nomor WhatsApp supaya tombolnya muncul.';
            };
            isian('whatsapp').addEventListener('input', tautanWa);
            tautanWa();

            /* Nama akun dilengkapi menjadi alamat penuh */
            form.querySelectorAll('.prf-akun').forEach(function (w) {
                var i = w.querySelector('input');
                i.addEventListener('change', function () {
                    var v = i.value.trim();
                    if (v && !/^https?:\/\//i.test(v)) i.value = /^[\w.-]+\.[a-z]{2,}\//i.test(v) ? 'https:/' + '/' + v : w.dataset.dasar + v.replace(/^@/, '');
                });
            });

            var dengar = document.getElementById('prf-dengar');
            dengar.addEventListener('click', function () {
                var teks = isian('welcome_speech').value.trim() || isian('welcome_speech').placeholder;
                if (!window.speechSynthesis) return notif('Browser ini tidak bisa membacakan teks.', 'danger');
                speechSynthesis.cancel();
                var u = new SpeechSynthesisUtterance(teks), suara = speechSynthesis.getVoices().filter(function (s) { return /^id/i.test(s.lang); })[0];
                u.lang = 'id-ID';
                if (suara) u.voice = suara;
                speechSynthesis.speak(u);
            });
        });
    </script>
    @endif
@endpush
@endsection
