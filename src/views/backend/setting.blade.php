@extends('cms::backend.layout.app', ['title' => 'Pengaturan › Umum'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@php
    $utama = is_main_domain();
    $multi = (bool) config('modules.multisite_enabled');
    $bisa = !app()->configurationIsCached() || $multi;
    $ya = fn ($k, $bawaan = null) => get_option($k, $bawaan) === 'Y';
    $gambar = fn ($k) => get_option($k) && media_exists(get_option($k)) ? url(get_option($k)) : null;
    $spa = $utama && \Leazycms\Web\Support\SpaNavigate::livewireInstalled();
    $faviconBoleh = $utama || ($multi && !get_option('favicon_for_all'));
    $favicon = $gambar('favicon') ?: (is_file(public_path('favicon.ico')) ? url('favicon.ico') . '?v=' . filemtime(public_path('favicon.ico')) : null);
    $bagian = array_filter([
        'umum' => ['Umum', 'fa-id-card-o', '#2563eb', 'Nama website dan jumlah konten per halaman'],
        'logo' => ['Logo', 'fa-image', '#c2410c', 'Gambar yang mewakili website di halaman depan dan panel admin'],
        'seo' => ['Pencarian Google', 'fa-search', '#15803d', 'Cara website tampil di mesin pencari'],
        'fitur' => ['Tampilan dan fitur', 'fa-magic', '#7c3aed', 'Tombol dan fitur yang dilihat pengunjung'],
        'login' => !($multi && env('LOGIN_FORM_REDIRECT_TO')) && !\Leazycms\Web\Support\LoginTheme::ikutUtama() ? ['Halaman login', 'fa-sign-in', '#be185d', 'Tata letak, latar, dan warna halaman masuk'] : null,
        'pwa' => ['Aplikasi HP', 'fa-mobile', '#c2570c', 'Tampilan saat website dipasang di layar HP'],
        'keamanan' => $utama ? ['Keamanan', 'fa-shield', '#b42318', 'Batas akses, penyaring, dan alamat login'] : null,
        'sistem' => $utama ? ['Sistem', 'fa-server', '#475569', 'Mode kerja, zona waktu, dan kecepatan'] : null,
        'cache' => $utama && !$multi ? ['Cache', 'fa-flash', '#b45309', 'Simpanan sementara supaya website lebih cepat'] : null,
    ]);
    $berhalaman = collect(get_module())->filter(fn ($m) => $m->public && $m->web->index && Route::has($m->name));
    $pintasan = ['right_click' => 'Klik kanan', 'ctrl_u' => 'Ctrl+U (lihat kode sumber)', 'ctrl_s' => 'Ctrl+S (simpan halaman)', 'ctrl_p' => 'Ctrl+P (cetak)', 'ctrl_r' => 'Ctrl+R (muat ulang)', 'ctrl_f5' => 'F5 (muat ulang)'];
@endphp
@include('cms::backend.setting.gaya')
<div class="tnt pos usr set">
    <div class="tnt-atas"><div class="pos-kepala set-kepala"><i class="fa fa-gear" aria-hidden="true"></i><div><h1>Pengaturan Umum</h1><div class="tnt-redup">{{ request()->getHost() }}</div></div></div></div>
    @include('cms::backend.layout.error')
    @if(!$bisa)
        <div class="tnt-kotak tnt-kosong"><i class="fa fa-lock" style="font-size:34px;color:#a9b6c6" aria-hidden="true"></i><p class="mt-3 mb-0">Pengaturan terkunci karena cache pengaturan sedang menyala. Matikan di bawah ini untuk mengubahnya.</p></div>
        <div class="tnt-kotak p-4 mt-3" id="cache"><h2 style="font-size:18px;font-weight:700">Cache</h2>@include('cms::backend.setting.cache')</div>
    @else
    <form class="settingForm tnt-atur" action="{{ route('setting') }}" method="post" enctype="multipart/form-data">
        @method('PUT')
        @csrf
        <nav class="tnt-nav" aria-label="Bagian pengaturan">
            @foreach($bagian as $k => [$n, $ikon, $warna])<button type="button" data-bagian="{{ $k }}" class="{{ $loop->first ? 'kini' : '' }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $n }}</button>@endforeach
        </nav>
        <div class="tnt-kotak">
            <section class="tnt-bagian kini" id="set-umum"><h2>{{ $bagian['umum'][0] }}</h2><p class="tnt-redup">{{ $bagian['umum'][3] }}</p>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'site_title', 'label' => 'Nama website', 'contoh' => 'Contoh: SMA Nusantara'])
                    @include('cms::backend.setting.isian', ['nama' => 'site_url', 'label' => 'Alamat website', 'awal' => get_option('site_url') ?: request()->getHttpHost()])
                </div>
                @include('cms::backend.setting.isian', ['nama' => 'site_description', 'label' => 'Deskripsi singkat', 'jenis' => 'panjang', 'contoh' => 'Satu atau dua kalimat tentang website ini'])
                <div class="set-perhal">
                    @include('cms::backend.setting.isian', ['nama' => 'post_perpage', 'label' => 'Jumlah konten per halaman', 'jenis' => 'number', 'akhiran' => 'konten', 'contoh' => '10', 'awal' => get_option('post_perpage:umum') ?? '', 'bantuan' => 'Dipakai modul yang tidak diatur sendiri, serta halaman pencarian dan tag.'])
                    @if($berhalaman->isNotEmpty())
                        <div class="tnt-kolom"><span class="tnt-label">Per modul</span>
                            <div class="set-modul">@foreach($berhalaman as $m)<a wire:navigate href="{{ route($m->name) }}" title="{{ per_halaman_modul($m->name) ? 'Diatur sendiri' : 'Mengikuti Setting' }}"><i class="fa {{ $m->icon }}" aria-hidden="true"></i>{{ $m->title }}<b class="{{ per_halaman_modul($m->name) ? 'sendiri' : '' }}">{{ per_halaman($m->name) }}</b></a>@endforeach</div>
                            <p class="tnt-redup">Klik modulnya, lalu ubah lewat tombol <b>per halaman</b> di kanan atas.</p>
                        </div>
                    @endif
                </div>
                <h3><i class="fa fa-image" style="color:#2563eb" aria-hidden="true"></i>Gambar</h3>
                <div class="set-tiga">
                    @if($faviconBoleh)
                        @include('cms::backend.setting.gambar', ['nama' => 'favicon', 'label' => 'Ikon tab browser (favicon)', 'bantuan' => $utama ? 'Berkas .ico berukuran 64×64 piksel.' : 'Berkas .ico.', 'terima' => '.ico,image/x-icon,image/vnd.microsoft.icon', 'kini' => $favicon])
                    @endif
                    @include('cms::backend.setting.gambar', ['nama' => 'preview', 'label' => 'Gambar saat dibagikan', 'bantuan' => 'Muncul saat tautan website dikirim lewat WhatsApp atau Facebook. Ideal 1200×630 piksel.', 'kini' => $gambar('preview')])
                </div>
                @if($utama && $multi)<div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => 'favicon_for_all', 'nilai' => 1, 'label' => 'Pakai favicon ini untuk semua website', 'bantuan' => 'Tenant tidak bisa memasang favicon sendiri.', 'aktif' => (bool) get_option('favicon_for_all')])</div>@endif
            </section>

            <section class="tnt-bagian" id="set-logo"><h2>{{ $bagian['logo'][0] }}</h2><p class="tnt-redup">{{ $bagian['logo'][3] }}</p>
                @include('cms::backend.setting.logo')
            </section>

            <section class="tnt-bagian" id="set-seo"><h2>{{ $bagian['seo'][0] }}</h2><p class="tnt-redup">{{ $bagian['seo'][3] }}</p>
                <div class="set-daftar mb-4">
                    @include('cms::backend.setting.saklar', ['nama' => 'allow_search_engine', 'nilai' => 'Y', 'label' => 'Boleh muncul di Google dan mesin pencari lain', 'bantuan' => 'Bila mati, mesin pencari diminta tidak menampilkan website ini.', 'aktif' => $ya('allow_search_engine', $multi && $utama ? 'N' : 'Y')])
                    @if($utama)@include('cms::backend.setting.saklar', ['nama' => 'show_site_title_after_page_name', 'nilai' => 'true', 'label' => 'Tambahkan nama website di judul halaman', 'bantuan' => 'Contoh: Berita Terbaru - ' . (get_option('site_title') ?: 'Nama Website'), 'aktif' => (bool) get_option('show_site_title_after_page_name')])@endif
                </div>
                <span class="tnt-label">Perkiraan tampilan di Google</span>
                <div class="set-hasil" aria-live="polite"><div class="a">{{ request()->getHost() }}</div><div class="j" id="set-contoh-judul"></div><div class="k" id="set-contoh-ket"></div></div>
                @include('cms::backend.setting.isian', ['nama' => 'site_meta_description', 'label' => 'Deskripsi untuk mesin pencari', 'jenis' => 'panjang', 'hitung' => 160, 'bantuan' => 'Sekitar 120–160 karakter. Lebih dari itu biasanya terpotong.'])
                @include('cms::backend.setting.isian', ['nama' => 'site_meta_keyword', 'label' => 'Kata kunci', 'contoh' => 'sekolah, sma, pendidikan', 'bantuan' => 'Pisahkan dengan koma. Google sudah tidak memakainya, jadi boleh dikosongkan.'])
                <h3><i class="fa fa-line-chart" style="color:#15803d" aria-hidden="true"></i>Layanan Google</h3>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'google_analytics_code', 'label' => 'Kode Google Analytics', 'contoh' => 'G-XXXXXXXXXX', 'bantuan' => 'ID pengukuran dari Google Analytics.'])
                    @include('cms::backend.setting.isian', ['nama' => 'google_verification_code', 'label' => 'Kode verifikasi Search Console', 'contoh' => 'aR200GWxv78O3x4u2wYLKn…', 'bantuan' => 'Boleh menempel seluruh tag meta dari Google. Kodenya diambil otomatis.'])
                </div>
            </section>

            <section class="tnt-bagian" id="set-fitur"><h2>{{ $bagian['fitur'][0] }}</h2><p class="tnt-redup">{{ $bagian['fitur'][3] }}</p>
                <div class="set-daftar">
                    @include('cms::backend.setting.saklar', ['nama' => 'top_button', 'label' => 'Tombol kembali ke atas', 'bantuan' => 'Muncul saat pengunjung menggulir halaman.', 'aktif' => $ya('top_button')])
                    @include('cms::backend.setting.saklar', ['nama' => 'accessibility_widget', 'label' => 'Tombol aksesibilitas', 'bantuan' => 'Pengunjung bisa mengatur ukuran teks, kontras, dan pembaca suara.', 'aktif' => $ya('accessibility_widget')])
                    @include('cms::backend.setting.saklar', ['nama' => 'visitor_stats', 'label' => 'Statistik pengunjung di website', 'bantuan' => 'Satu baris di bawah footer: sedang online, hari ini, kemarin, bulan ini, dan total. Tidak dipasang lagi bila template sudah menampilkannya sendiri.', 'aktif' => $ya('visitor_stats')])
                    @include('cms::backend.setting.saklar', ['nama' => 'disable_search', 'label' => 'Matikan pencarian di website', 'bantuan' => 'Pengunjung tidak bisa mencari konten, dan halaman pencarian tidak ditemukan (404).', 'aktif' => $ya('disable_search')])
                    @include('cms::backend.setting.saklar', ['nama' => 'cache_web', 'label' => 'Percepat halaman dengan cache', 'bantuan' => 'Halaman disimpan sementara supaya cepat dibuka. Perubahan bisa sedikit terlambat terlihat.' . ($multi || app()->routesAreCached() ? '' : ' Baru bekerja bila Cache alamat halaman di bagian Cache menyala.'), 'aktif' => $ya('cache_web')])
                    @if(is_main_domain())
                        @include('cms::backend.setting.saklar', ['nama' => 'page_cache', 'label' => 'Halaman cepat', 'bantuan' => 'Halaman yang sering dibuka disimpan dalam bentuk jadi di server, jadi lebih ringan saat website ramai. Perubahan dari panel langsung terlihat.' . ($multi ? ' Hanya untuk website ini; website tenant diatur di menu Tenant.' : ''), 'aktif' => $ya('page_cache')])
                    @endif
                    @include('cms::backend.setting.saklar', ['nama' => 'default_jquery', 'label' => 'Muat jQuery bawaan', 'bantuan' => 'Nyalakan hanya bila template membutuhkannya.', 'aktif' => $ya('default_jquery')])
                </div>
                @include('cms::backend.setting.preload')
            </section>

            @if(isset($bagian['login']))
            <section class="tnt-bagian" id="set-login"><h2>{{ $bagian['login'][0] }}</h2><p class="tnt-redup">{{ $bagian['login'][3] }}</p>
                @if($utama && $multi)
                @php $loginBerlaku = \Leazycms\Web\Support\LoginTheme::berlaku(); @endphp
                <div class="tnt-kolom" data-login-berlaku><label for="set-login_for_all">Halaman login tenant</label>
                    <select class="tnt-isian" id="set-login_for_all" name="login_for_all" onchange="this.nextElementSibling.textContent = this.selectedOptions[0].dataset.jelas">@foreach(\Leazycms\Web\Support\LoginTheme::BERLAKU as $k => [$n, $jelas])<option value="{{ $k }}" data-jelas="{{ $jelas }}" @selected($k === $loginBerlaku)>{{ $n }}</option>@endforeach</select>
                    <p class="tnt-redup mb-1">{{ \Leazycms\Web\Support\LoginTheme::BERLAKU[$loginBerlaku][1] }}</p>
                    <p class="tnt-redup">Nama dan logo di halaman login tetap milik masing-masing website.</p></div>
                @endif
                @include('cms::backend.setting.login')</section>
            @endif

            <section class="tnt-bagian" id="set-pwa"><h2>{{ $bagian['pwa'][0] }}</h2><p class="tnt-redup">{{ $bagian['pwa'][3] }}</p>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'pwa_name', 'label' => 'Nama aplikasi', 'contoh' => get_option('site_title')])
                    @include('cms::backend.setting.isian', ['nama' => 'pwa_short_name', 'label' => 'Nama pendek', 'bantuan' => 'Tertulis di bawah ikon. Maksimal sekitar 12 huruf supaya tidak terpotong.'])
                </div>
                @include('cms::backend.setting.isian', ['nama' => 'pwa_description', 'label' => 'Deskripsi aplikasi'])
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'pwa_theme_color', 'label' => 'Warna utama', 'jenis' => 'warna', 'bantuan' => 'Warna bilah atas di HP.'])
                    @include('cms::backend.setting.isian', ['nama' => 'pwa_background_color', 'label' => 'Warna latar', 'jenis' => 'warna', 'bantuan' => 'Warna layar saat aplikasi dibuka.'])
                </div>
                <h3><i class="fa fa-th-large" style="color:#c2570c" aria-hidden="true"></i>Ikon</h3>
                <p class="tnt-redup">Gambar persegi, format PNG atau WebP. Satu gambar 512×512 piksel bisa dipakai untuk semua ukuran.</p>
                <div class="set-tiga">
                    @foreach([512 => 'Ikon utama', 180 => 'Ikon iPhone', 32 => 'Ikon kecil', 16 => 'Ikon sangat kecil'] as $u => $n)
                        @include('cms::backend.setting.gambar', ['nama' => "pwa_icon_{$u}", 'label' => $n, 'bantuan' => "{$u}×{$u} piksel", 'terima' => 'image/png,image/webp', 'kini' => $gambar("pwa_icon_{$u}")])
                    @endforeach
                </div>
            </section>

            @if($utama)
            <section class="tnt-bagian" id="set-keamanan"><h2>{{ $bagian['keamanan'][0] }}</h2><p class="tnt-redup">{{ $bagian['keamanan'][3] }}</p>
                @if(!app()->routesAreCached())
                    @include('cms::backend.setting.isian', ['nama' => 'admin_path', 'label' => 'Alamat login', 'awal' => admin_path(), 'bantuan' => 'Kata rahasia di belakang ' . url('/') . '/ untuk membuka panel. Minimal 6 huruf kecil dan sulit ditebak; hindari "admin" atau "login".'])
                @endif
                <h3><i class="fa fa-hourglass-half" style="color:#b42318" aria-hidden="true"></i>Batas percobaan</h3>
                <div class="set-tiga">
                    @include('cms::backend.setting.isian', ['nama' => 'time_limit_login', 'label' => 'Salah login', 'jenis' => 'number', 'akhiran' => 'kali', 'contoh' => '5', 'bantuan' => 'Setelah itu harus menunggu. Kosong berarti 5.'])
                    @include('cms::backend.setting.isian', ['nama' => 'time_limit_reload', 'label' => 'Muat ulang halaman yang sama', 'jenis' => 'number', 'akhiran' => 'kali', 'contoh' => '10', 'bantuan' => 'Kosong berarti 10.'])
                    @include('cms::backend.setting.isian', ['nama' => 'limit_duration', 'label' => 'Dihitung dalam waktu', 'jenis' => 'number', 'akhiran' => 'menit', 'contoh' => '1', 'bantuan' => 'Untuk batas muat ulang. Kosong berarti 1.'])
                </div>
                <h3><i class="fa fa-filter" style="color:#b42318" aria-hidden="true"></i>Penyaring</h3>
                <div class="set-daftar mb-3">
                    @include('cms::backend.setting.saklar', ['nama' => 'filter_request_client', 'nilai' => 'Y', 'label' => 'Tolak permintaan dengan kata terlarang', 'bantuan' => 'Pengirim yang berulang kali memakai kata terlarang di alamat halaman akan diblokir.', 'aktif' => $ya('filter_request_client')])
                    @include('cms::backend.setting.saklar', ['nama' => 'frame_embed', 'label' => 'Boleh ditampilkan di dalam website lain', 'bantuan' => 'Bila mati, website lain tidak bisa memuat halaman Anda dalam bingkai (iframe). Lebih aman dimatikan.', 'aktif' => $ya('frame_embed')])
                </div>
                @include('cms::backend.setting.isian', ['nama' => 'forbidden_keyword', 'label' => 'Kata terlarang tambahan', 'contoh' => 'judi, gacor', 'bantuan' => 'Pisahkan dengan koma. Kata umum berbahaya sudah disaring dari bawaan.'])
                <p class="tnt-redup">Izin mengambil data lewat API diatur di <a wire:navigate href="{{ route('api-akses') }}">Pengaturan → Akses API</a>.</p>
                <h3><i class="fa fa-ban" style="color:#b42318" aria-hidden="true"></i>Cegah pengunjung menyalin</h3>
                <p class="tnt-redup">Yang dinyalakan akan diblokir di website. Ini hanya mempersulit, tidak benar-benar mencegah penyalinan.</p>
                <div class="set-daftar set-daftar--dua">
                    @foreach($pintasan as $k => $n)@include('cms::backend.setting.saklar', ['nama' => $k, 'label' => 'Blokir ' . $n, 'bantuan' => '', 'aktif' => $ya($k)])@endforeach
                </div>
                <h3><i class="fa fa-paper-plane" style="color:#0284c7" aria-hidden="true"></i>Pemberitahuan serangan ke Telegram</h3>
                <div class="tnt-dua">
                    @include('cms::backend.setting.isian', ['nama' => 'telegram_token', 'label' => 'Token bot', 'jenis' => 'rahasia', 'awal' => dec64(config('modules.teletoken')), 'contoh' => '123456:ABC…', 'bantuan' => 'Dibuat lewat @BotFather di Telegram.'])
                    @include('cms::backend.setting.isian', ['nama' => 'telegram_chat_id', 'label' => 'ID chat penerima', 'awal' => dec64(config('modules.telechatid')), 'contoh' => '12345678', 'bantuan' => 'Isi keduanya supaya pemberitahuan aktif.'])
                </div>
            </section>

            <section class="tnt-bagian" id="set-sistem"><h2>{{ $bagian['sistem'][0] }}</h2><p class="tnt-redup">{{ $bagian['sistem'][3] }}</p>
                <div class="tnt-dua">
                    <div class="tnt-kolom"><label for="set-timezone">Zona waktu</label><select class="tnt-isian" id="set-timezone" name="timezone">@foreach(['Asia/Jakarta' => 'WIB (Jakarta)', 'Asia/Makassar' => 'WITA (Makassar)', 'Asia/Jayapura' => 'WIT (Jayapura)'] as $k => $n)<option value="{{ $k }}" @selected(config('modules.timezone') === $k)>{{ $n }}</option>@endforeach @if(!in_array(config('modules.timezone'), ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true))<option value="{{ config('modules.timezone') }}" selected>{{ config('modules.timezone') }}</option>@endif</select></div>
                    @include('cms::backend.setting.isian', ['nama' => 'max_image_width', 'label' => 'Lebar gambar maksimal', 'jenis' => 'number', 'akhiran' => 'piksel', 'awal' => get_option('max_image_width', 1500), 'bantuan' => 'Gambar yang diunggah dikecilkan otomatis ke lebar ini. Bawaan 1500.'])
                    @include('cms::backend.setting.isian', ['nama' => 'max_upload_mb', 'label' => 'Ukuran berkas maksimal', 'jenis' => 'number', 'akhiran' => 'MB', 'awal' => get_option('max_upload_mb', \Leazycms\Web\Support\MediaQuota::BAWAAN_MB), 'bantuan' => 'Batas satu berkas di semua formulir, baik di panel maupun di website' . ($multi ? ', dan dipakai tenant yang batasnya tidak diisi di menu Tenants' : '') . '. Bawaan ' . \Leazycms\Web\Support\MediaQuota::BAWAAN_MB . ' MB, dan server ini menerima paling besar ' . size_as_kb((int) \Illuminate\Http\UploadedFile::getMaxFilesize()) . '.'])
                </div>
                <h3><i class="fa fa-power-off" style="color:#475569" aria-hidden="true"></i>Mode kerja</h3>
                <div class="set-daftar">
                    @include('cms::backend.setting.saklar', ['nama' => 'site_maintenance', 'label' => 'Mode perbaikan', 'bantuan' => 'Website menampilkan halaman sedang diperbaiki kepada pengunjung.', 'aktif' => $ya('site_maintenance'), 'bahaya' => $multi ? 'Mode perbaikan memengaruhi website utama dan semua tenant.' : 'Mode perbaikan memengaruhi seluruh pengunjung website.'])
                    @include('cms::backend.setting.saklar', ['nama' => 'app_env', 'label' => 'Mode produksi', 'bantuan' => 'Nyalakan bila website sudah dipakai umum. Matikan hanya saat mengembangkan di komputer sendiri.', 'aktif' => (get_option('app_env') ?: config('app.env')) === 'production', 'bahaya' => 'Mode produksi mengatur pembatasan akses dan cara kesalahan ditampilkan.'])
                </div>
                @if($spa)
                    <h3><i class="fa fa-bolt" style="color:#b45309" aria-hidden="true"></i>Pindah halaman tanpa muat ulang (SPA)</h3>
                    <div class="set-daftar">
                        @include('cms::backend.setting.saklar', ['nama' => 'spa_navigate', 'label' => 'Di panel admin', 'bantuan' => 'Menu admin terbuka lebih cepat.', 'aktif' => (bool) config('modules.spa_navigate')])
                        @include('cms::backend.setting.saklar', ['nama' => 'spa_navigate_frontend', 'label' => 'Di website', 'bantuan' => 'Berlaku untuk semua template' . ($multi ? ' dan semua tenant.' : '.'), 'aktif' => (bool) config('modules.spa_navigate_frontend')])
                    </div>
                @endif
            </section>
            @endif

            @if(isset($bagian['cache']))
            <section class="tnt-bagian" id="set-cache"><h2>{{ $bagian['cache'][0] }}</h2><p class="tnt-redup">{{ $bagian['cache'][3] }}</p>
                @include('cms::backend.setting.cache')
            </section>
            @endif

            <div class="tnt-simpan"><span class="set-belum" id="set-belum" hidden><i class="fa fa-circle" style="font-size:9px" aria-hidden="true"></i> Ada perubahan yang belum disimpan</span><button type="submit" name="save_setting" value="true" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> Simpan pengaturan</button></div>
        </div>
    </form>
    @endif
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.layout.sorot')
    @if($bisa)
        @include('cms::backend.layout.formulir')
        @include('cms::backend.setting.skrip')
    @endif
@endpush
@endsection
