@extends('cms::backend.layout.app', ['title' => $tenant ? 'Kelola Tenant' : 'Tambah Tenant'])
@include('cms::backend.tenants.style')
@php
    $utama = $tenant && parse_url(config('app.url'), PHP_URL_HOST) == $tenant->domain;
    $menyala = fn (string $nama, string $bawaan = '0') => in_array(old("options.$nama", $options[$nama] ?? $bawaan), ['1', 1, 'true', true, 'Y', 'y'], true);
    $statusKini = old('status', $tenant->status ?? 'active');
    $kategoriTenant = \Leazycms\Web\Support\SiteCategory::current(old('options.category', $options['category'] ?? ''));
    $activeTheme = old('theme', $tenant ? ($options['template'] ?? $tenant->theme) : null);
    $temaKhusus = old('custom_theme') == '1' || ($tenant && $tenant->custom_theme);
    $modulMati = old('modules', $tenant->modules ?? []) ?: [];
    // Modul yang sudah tidak terdaftar tetap ditampilkan supaya tidak hilang saat disimpan
    $daftarModul = collect($modules)->union(collect($modulMati)->mapWithKeys(fn ($nama) => [$nama => $nama]));
    $statusDomain = $options['parked_domain_status'] ?? 'verified';
    $bagian = array_filter([
        'website' => 'Website',
        'tampilan' => 'Tampilan',
        'akun' => $utama ? null : 'Akun admin',
        'izin' => 'Kapasitas & izin',
        'fitur' => 'Modul & plugin',
        'seo' => $utama ? null : 'SEO',
    ]);
    $ikon = [
        'website' => ['fa-globe', '#2563eb', 'Nama, domain, kategori, dan status website'],
        'tampilan' => ['fa-paint-brush', '#7c3aed', 'Template yang dipakai dan izin mengubahnya'],
        'akun' => ['fa-user', '#0f766e', 'Akun untuk masuk ke panel tenant'],
        'izin' => ['fa-sliders', '#b45309', 'Batas penyimpanan dan apa saja yang boleh dilakukan tenant'],
        'fitur' => ['fa-puzzle-piece', '#be185d', 'Modul yang disembunyikan dan plugin yang boleh dipakai'],
        'seo' => ['fa-search', '#15803d', 'Judul, deskripsi, dan kode dari Google'],
    ];
    $izin = [
        ['allow_backup', 'Backup mandiri', 'Tenant bisa membuat dan memulihkan backup websitenya sendiri. Satu backup sehari, tiga terbaru disimpan.', '0', !$utama],
        ['allow_api', 'Akses API (premium)', 'Tenant bisa membuat kunci supaya aplikasi lain mengambil isi websitenya. Bila dimatikan, semua kuncinya langsung tidak berlaku.', '0', !$utama],
        ['izin_adsense', 'Google AdSense (premium)', 'Tenant bisa memasang akun AdSense miliknya. Iklannya baru tampil setelah tenant memakai domain sendiri.', '0', !$utama && config('modules.ads_tools')],
        ['izin_sewa_banner', 'Sewa ruang iklan (premium)', 'Tenant bisa menerima pesanan iklan dari pengunjung websitenya. Pembayarannya langsung ke tenant.', '0', !$utama && config('modules.ads_tools')],
        ['izin_login', 'Tampilan login sendiri', 'Tenant bisa mengatur tata letak, latar, dan warna halaman loginnya. ' . [
            0 => 'Saat ini semua tenant memang bebas mengaturnya, jadi izin ini belum berpengaruh.',
            1 => 'Saat ini belum berpengaruh, karena Pengaturan › Umum › Halaman login memakai pilihan "Wajib sama semua".',
            2 => 'Tanpa izin ini, tampilannya mengikuti website utama.',
        ][\Leazycms\Web\Support\LoginTheme::berlaku()], '0', !$utama],
        ['page_cache', 'Halaman cepat', 'Halaman yang sering dibuka disimpan dalam bentuk jadi, jadi server lebih ringan saat website ramai. Perubahan dari panel langsung terlihat. Tidak berlaku selama akun demo menyala.', '0', !$utama],
        ['allow_manage_user', 'Kelola pengguna', 'Menu User tampil di panel tenant.', '0', true],
        ['allow_multi_login', 'Boleh masuk di beberapa perangkat', 'Satu akun bisa dipakai bersamaan di beberapa perangkat.', '0', $utama],
        ['allow_edit_modules', 'Edit modul template', 'Tenant bisa mengubah berkas modules di editor template.', '0', true],
        ['bebas_iklan', 'Bebas iklan', 'Iklan tenant dan AdSense dari platform tidak tampil di website ini.', '0', !$utama],
        ['show_master_brand', 'Tampilkan merek platform', 'Tulisan "Powered by" tampil di footer website.', '1', !$utama],
    ];
@endphp
@section('content')
<div class="tnt">
    <div class="tnt-atas">
        <div class="tnt-kepala"><i class="fa fa-globe" aria-hidden="true"></i><div>
            <h1 id="page-title-text">{{ $tenant ? $tenant->name : 'Tambah tenant' }}</h1>
            @if($tenant)<a href="{{ (request()->secure() ? 'https://' : 'http://') . $tenant->domain }}" target="_blank" rel="noopener" class="tnt-alamat">{{ $tenant->domain }}</a>@endif
        </div></div>
        <div class="tnt-aksi">
            @if($tenant && $tenant->id !== 1)<a wire:navigate href="{{ route('backup', ['tenant' => $tenant->id]) }}" class="tnt-tombol">Backup</a>@endif
            @if($tenant && $tenant->id !== 1)<a href="{{ route('tenant.login', $tenant->id) }}" target="_blank" class="tnt-tombol">Masuk ke panelnya</a>@endif
            <a wire:navigate href="{{ $tenant ? \Leazycms\Web\Http\Controllers\TenantController::alamatTab($tenant) : route('tenant.index') }}" class="tnt-tombol"><i class="fa fa-arrow-left" aria-hidden="true"></i> Daftar tenant</a>
        </div>
    </div>

    <div id="ajax-alert-container"></div>
    @include('cms::backend.layout.error')

    <form id="form-tenant" autocomplete="off" action="{{ $tenant ? route('tenant.update', $tenant->id) : route('tenant.store') }}" method="post">
        @csrf
        @if($tenant) @method('PUT') @endif
        <div class="tnt-atur">
            <nav class="tnt-nav" aria-label="Bagian pengaturan tenant">
                @foreach($bagian as $kunci => $nama)
                    <button type="button" data-ke="{{ $kunci }}" class="{{ $loop->first ? 'kini' : '' }}" @if($loop->first) aria-current="true" @endif data-toggle="tooltip" data-trigger="hover" data-placement="top" title="{{ $ikon[$kunci][2] }}"><i class="fa {{ $ikon[$kunci][0] }}" style="color:{{ $ikon[$kunci][1] }}" aria-hidden="true"></i>{{ $nama }}</button>
                @endforeach
            </nav>
            <div class="tnt-kotak">
                <section class="tnt-bagian kini" data-bagian="website">
                    <h2><i class="fa {{ $ikon['website'][0] }}" style="color:{{ $ikon['website'][1] }}" aria-hidden="true"></i>Website</h2>
                    <div class="tnt-kolom">
                        <label for="tnt-name">Nama website</label>
                        <input id="tnt-name" class="tnt-isian" name="name" type="text" maxlength="100" value="{{ old('name', $tenant->name ?? '') }}" required>
                    </div>
                    <div class="tnt-dua">
                        <div class="tnt-kolom">
                            <label for="tnt-domain">Domain</label>
                            <input id="tnt-domain" class="tnt-isian" name="domain" type="text" maxlength="100" placeholder="sekolah.domainanda.com" value="{{ old('domain', $tenant->domain ?? '') }}" autocapitalize="none" spellcheck="false" required>
                        </div>
                        <div class="tnt-kolom">
                            <label for="input_parked_domain">Domain sendiri (opsional)</label>
                            <input class="tnt-isian" name="parked_domain" id="input_parked_domain" type="text" maxlength="100" placeholder="namasekolah.sch.id" value="{{ old('parked_domain', $options['parked_domain'] ?? '') }}" autocapitalize="none" spellcheck="false">
                            @if(!empty($options['parked_domain']))
                                <p class="tnt-redup"><span class="tnt-cap tnt-cap--{{ $statusDomain === 'verified' ? 'active' : 'suspended' }}">{{ ['verified' => 'Terverifikasi', 'pending' => 'Menunggu verifikasi', 'released' => 'Dilepas'][$statusDomain] ?? ucfirst($statusDomain) }}</span> {{ $options['parked_domain_verified_at'] ?? '' }}</p>
                            @endif
                        </div>
                    </div>
                    @unless($utama)
                        <div class="tnt-kolom">
                            <label for="tnt-kategori">Kategori</label>
                            <select id="tnt-kategori" name="options[category]" class="tnt-isian">
                                <option value="">Belum dipilih</option>
                                @foreach(\Leazycms\Web\Support\SiteCategory::options([$kategoriTenant]) as $cat => $contoh)
                                    <option value="{{ $cat }}" @selected($kategoriTenant === $cat)>{{ $cat }}{{ $contoh ? ' (' . $contoh . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="tnt-kolom">
                            <span class="tnt-label">Status</span>
                            <div class="tnt-pilihan tnt-pilihan--dua">
                                @foreach(['active' => 'Website bisa dibuka.', 'maintenance' => 'Pengunjung melihat halaman perbaikan.', 'suspended' => 'Pengunjung melihat halaman ditangguhkan.', 'inactive' => 'Website tidak dilayani.'] as $kunci => $arti)
                                    <label class="tnt-pilih"><input name="status" type="radio" value="{{ $kunci }}" @checked($statusKini === $kunci)><span><b>{{ \Leazycms\Web\Http\Controllers\TenantController::STATUSES[$kunci] }}</b><span class="tnt-redup">{{ $arti }}</span></span></label>
                                @endforeach
                            </div>
                        </div>
                        @if($tenant)
                            @php $tinjau = \Leazycms\Web\Support\TenantReview::untuk($tenant->id); @endphp
                            <div class="tnt-kolom">
                                <span class="tnt-label">Masa tinjau</span>
                                <div class="tnt-pilihan tnt-pilihan--dua"><label class="tnt-pilih"><input id="tnt-tinjau" type="checkbox" data-url="{{ route('tenant.tinjau', $tenant->id) }}" @checked($tinjau)><span><b>Sedang ditinjau</b><span class="tnt-redup">Pengunjung belum bisa membuka website ini, panelnya dibatasi, dan unggahannya paling besar {{ \Leazycms\Web\Support\MediaQuota::TINJAU_MB }} MB. Matikan untuk menyetujuinya. Langsung berlaku tanpa menekan Simpan.</span>@if(($tinjau['status'] ?? '') === 'ditolak')<span class="tnt-redup" data-ditolak>Website ini sudah ditolak{{ $tinjau['alasan'] ? ': ' . $tinjau['alasan'] : '' }}. Panelnya terkunci penuh.</span>@endif</span></label></div>
                            </div>
                        @endif
                    @endunless
                </section>

                <section class="tnt-bagian" data-bagian="tampilan">
                    <h2><i class="fa {{ $ikon['tampilan'][0] }}" style="color:{{ $ikon['tampilan'][1] }}" aria-hidden="true"></i>Tampilan</h2>
                    <div class="tnt-kolom">
                        <label for="theme-select">Template</label>
                        <div id="theme-select-wrapper">
                            <select class="tnt-isian" name="theme" id="theme-select" @required(!$temaKhusus)>
                                <option value="">Pilih template</option>
                                <option value="default" @selected($activeTheme == 'default')>Default</option>
                                @if($activeTheme && $activeTheme != 'default' && !$themes->contains('path', $activeTheme))
                                    <option value="{{ $activeTheme }}" selected>{{ Str::headline($activeTheme) }} (sedang dipakai)</option>
                                @endif
                                @foreach($themes as $row)
                                    <option value="{{ $row->path }}" @selected($activeTheme == $row->path)>{{ $row->name }} ({{ $row->path }})</option>
                                @endforeach
                                <option value="__manual__">Tulis nama folder sendiri…</option>
                            </select>
                        </div>
                        <div id="theme-manual-wrapper" style="display:none">
                            <input type="text" class="tnt-isian" id="theme-manual-input" placeholder="websekolah" value="{{ $activeTheme }}" aria-label="Nama folder template" disabled>
                            <p class="tnt-redup">Nama folder di <code>resources/views/template/</code>.</p>
                        </div>
                        <button type="button" id="toggle-theme-input" class="tnt-tautan mt-2"><span id="toggle-theme-text">Tulis nama folder</span></button>
                    </div>
                    <div class="tnt-izin">
                        <label class="tnt-pilih"><input name="custom_theme" id="custom-theme-check" type="checkbox" value="1" @checked($temaKhusus)><span><b>Buat salinan khusus</b><span class="tnt-redup">Template disalin untuk tenant ini, sehingga bisa diubah tanpa memengaruhi tenant lain.</span></span></label>
                        @unless($utama)
                            @foreach(['can_edit_template' => ['Boleh mengedit template', 'Tenant bisa membuka editor template.'], 'can_upload_template' => ['Boleh mengunggah template', 'Tenant bisa memasang template dari berkas miliknya.']] as $nama => [$judul, $arti])
                                <label class="tnt-pilih"><input type="hidden" name="options[{{ $nama }}]" value="N"><input name="options[{{ $nama }}]" type="checkbox" value="Y" @checked($menyala($nama, 'N'))><span><b>{{ $judul }}</b><span class="tnt-redup">{{ $arti }}</span></span></label>
                            @endforeach
                        @endunless
                    </div>
                </section>

                @unless($utama)
                <section class="tnt-bagian" data-bagian="akun">
                    <h2><i class="fa {{ $ikon['akun'][0] }}" style="color:{{ $ikon['akun'][1] }}" aria-hidden="true"></i>Akun admin</h2>
                    @if($tenant && $admin)
                        @php $blokir = \Leazycms\Web\Support\TenantOwnerBlock::untuk($tenant); @endphp
                        <div class="tnt-kolom" id="tnt-akun-blokir">
                            <div class="tnt-aksi" style="justify-content:space-between">
                                <div style="flex:1 1 220px;min-width:0"><span @class(['tnt-cap', 'tnt-cap--inactive' => $blokir, 'tnt-cap--active' => !$blokir]) data-cap>{{ $blokir ? 'Diblokir' : 'Bisa masuk' }}</span>
                                <div class="tnt-redup" data-alasan style="overflow-wrap:anywhere">{{ $blokir['alasan'] ?? '' }}</div></div>
                                <button type="button" class="tnt-tombol" data-blokir="{{ $blokir ? 0 : 1 }}" data-url="{{ route('tenant.blokir', $tenant->id) }}" data-nama="{{ $tenant->name }}">{{ $blokir ? 'Buka blokir' : 'Blokir akun' }}</button>
                            </div>
                        </div>
                    @endif
                        @if($tenant && $tenant->id !== 1)
                        <style>.tnt-lokasi { padding: 14px 16px; border: 1px solid var(--tnt-garis); border-radius: 11px; font-size: 14px; overflow-wrap: anywhere; } .tnt-lokasi-baris { display: flex; gap: 14px; justify-content: space-between; padding: 8px 0; } .tnt-lokasi-baris + .tnt-lokasi-baris { border-top: 1px solid var(--tnt-garis); } .tnt-lokasi-baris time { flex: none; }</style>
                        <div class="tnt-kolom"><span class="tnt-label">Lokasi</span><div class="tnt-lokasi" id="tnt-lokasi" data-url="{{ route('platform.lokasi', $tenant->id) }}" aria-live="polite"><span class="tnt-redup">Memuat lokasi…</span></div></div>
                        <script>
                            (function () {
                                var w = document.getElementById('tnt-lokasi');
                                fetch(w.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok || r.redirected) throw r; return r.text(); })
                                    .then(function (h) { w.innerHTML = h; }).catch(function () { w.textContent = 'Lokasi gagal dimuat. Muat ulang halaman untuk mencoba lagi.'; });
                            })();
                        </script>
                        @endif
                    <div class="tnt-dua">
                        <div class="tnt-kolom"><label for="tnt-admin-name">Nama</label><input id="tnt-admin-name" class="tnt-isian" name="admin_name" type="text" maxlength="100" value="{{ old('admin_name', $admin->name ?? '') }}" required></div>
                        <div class="tnt-kolom"><label for="tnt-admin-email">Email</label><input id="tnt-admin-email" class="tnt-isian" name="admin_email" type="email" value="{{ old('admin_email', $admin->email ?? '') }}" required></div>
                    </div>
                    <div class="tnt-kolom">
                        <label for="admin_username">Username</label>
                        <div class="tnt-gabung">
                            <input class="tnt-isian" name="admin_username" id="admin_username" type="text" minlength="5" oninput="this.value=this.value.replace(/\s+/g,'').toLowerCase()" value="{{ old('admin_username', $admin->username ?? '') }}" autocomplete="off" autocapitalize="none" spellcheck="false" required>
                            <button type="button" class="tnt-tombol" onclick="generateUsername()">Buatkan</button>
                        </div>
                    </div>
                    <div class="tnt-kolom">
                        <label for="admin_password" id="label-admin-password">{{ $admin ? 'Password baru (kosongkan jika tidak diganti)' : 'Password' }}</label>
                        <div class="tnt-gabung">
                            <input type="password" id="admin_password" name="admin_password" class="tnt-isian" autocomplete="new-password" @required(!$admin)>
                            <button type="button" class="tnt-tombol" onclick="generatePassword()">Buatkan</button>
                            <button type="button" class="tnt-tombol tnt-tombol--ikon" onclick="togglePassword()" aria-label="Tampilkan atau sembunyikan password"><i class="fa fa-eye" aria-hidden="true"></i></button>
                        </div>
                        <p class="tnt-redup">Minimal 8 karakter, berisi huruf besar, huruf kecil, angka, dan salah satu simbol <code>$ @ ! % * ? &amp;</code>. Simbol lain ditolak.</p>
                    </div>
                    @php $demoNyala = $menyala('akun_demo'); $menitDemo = (int) old('options.demo_menit', $options['demo_menit'] ?? \Leazycms\Web\Support\DemoMode::MENIT_BAWAAN); @endphp
                    <div class="tnt-izin">
                        <label class="tnt-pilih" for="tnt-multi"><input type="hidden" name="options[allow_multi_login]" value="0"><input id="tnt-multi" name="options[allow_multi_login]" type="checkbox" value="1" @checked($menyala('allow_multi_login') || $demoNyala)><span><b>Boleh masuk di beberapa perangkat</b><span class="tnt-redup" data-arti>Satu akun bisa dipakai bersamaan di beberapa perangkat.</span></span></label>
                        <label class="tnt-pilih" for="tnt-demo"><input type="hidden" name="options[akun_demo]" value="0"><input id="tnt-demo" name="options[akun_demo]" type="checkbox" value="1" @checked($demoNyala)><span><b>Akun demo</b><span class="tnt-redup">Siapa pun boleh mencoba panel website ini tanpa password. Data lama dan pengaturannya terkunci.</span></span></label>
                    </div>
                    <div class="tnt-demo" id="tnt-demo-isi" @if(!$demoNyala) hidden @endif>
                        <div class="tnt-dua">
                            <div class="tnt-kolom"><label for="tnt-demo-menit">Data baru terhapus setelah</label><select id="tnt-demo-menit" class="tnt-isian" name="options[demo_menit]">@foreach(\Leazycms\Web\Support\DemoMode::MENIT as $m)<option value="{{ $m }}" @selected($menitDemo === $m)>{{ $m }} menit</option>@endforeach</select><p class="tnt-redup">Dihitung dari terakhir disimpan, dan hanya terlihat oleh pembuatnya.</p></div>
                            @if($tenant)<div class="tnt-kolom"><label for="tnt-demo-alamat">Alamat masuk panel demo</label><div class="tnt-gabung"><input id="tnt-demo-alamat" class="tnt-isian" type="text" readonly value="{{ (request()->secure() ? 'https://' : 'http://') . $tenant->domain . '/coba-admin' }}"><button type="button" class="tnt-tombol tnt-tombol--ikon" id="tnt-demo-salin" aria-label="Salin alamat"><i class="fa fa-copy" aria-hidden="true"></i></button></div><p class="tnt-redup">Tombol ke alamat ini juga tampil di websitenya.</p></div>@endif
                        </div>
                        <div class="tnt-kolom"><label for="tnt-demo-tautan">Tautan tombol "Buat website saya"</label><input id="tnt-demo-tautan" class="tnt-isian" type="url" name="options[demo_tautan]" maxlength="255" placeholder="https://contoh.id/register" value="{{ old('options.demo_tautan', array_key_exists('demo_tautan', $options) ? $options['demo_tautan'] : \Leazycms\Web\Support\DemoMode::tautanBawaan()) }}"><p class="tnt-redup">Tampil di website demo dan panelnya. Template website ini ikut terpilih di halaman pendaftaran.</p></div>
                        <p class="tnt-redup mb-0"><i class="fa fa-info-circle" aria-hidden="true"></i> Hapus dulu data pribadi sungguhan dari website ini, karena semua isinya bisa dilihat pengunjung demo. Saat dimatikan, isi password baru dan semua data percobaan langsung terhapus.</p>
                    </div>
                    <style>.tnt-demo { margin-top: 12px; padding: 16px; border: 1px solid #dbe2ea; border-radius: 10px; background: #f8fafc; } .tnt-demo[hidden] { display: none; }</style>
                    <script>
                        (function () {
                            var demo = document.getElementById('tnt-demo'), multi = document.getElementById('tnt-multi'), salin = document.getElementById('tnt-demo-salin'), awal = multi.checked;
                            function atur() {
                                document.getElementById('tnt-demo-isi').hidden = !demo.checked;
                                if (demo.checked) { multi.checked = true; }
                                multi.closest('label').querySelector('[data-arti]').textContent = demo.checked ? 'Selalu menyala selama akun demo dipakai.' : 'Satu akun bisa dipakai bersamaan di beberapa perangkat.';
                            }
                            demo.addEventListener('change', function () { if (demo.checked) { awal = multi.checked; } else { multi.checked = awal; } atur(); });
                            multi.addEventListener('change', atur);
                            if (salin) { salin.addEventListener('click', function () { var a = document.getElementById('tnt-demo-alamat'); a.select(); (navigator.clipboard ? navigator.clipboard.writeText(a.value) : Promise.reject()).catch(function () { document.execCommand('copy'); }).then(function () { notif('Alamat disalin.', 'success'); }); }); }
                            atur();
                        })();
                    </script>
                </section>
                @endunless

                <section class="tnt-bagian" data-bagian="izin">
                    <h2><i class="fa {{ $ikon['izin'][0] }}" style="color:{{ $ikon['izin'][1] }}" aria-hidden="true"></i>Kapasitas & izin</h2>
                    <div class="tnt-kolom">
                        <label for="tnt-disk">Batas penyimpanan (MB)</label>
                        <input id="tnt-disk" class="tnt-isian" name="disk_space" type="number" min="0" value="{{ old('disk_space', $tenant->disk_space ?? '') }}" style="max-width:220px">
                        <p class="tnt-redup">Kosongkan atau isi 0 untuk tanpa batas.</p>
                    </div>
                    @unless($utama)
                        @php
                            $unggahUmum = (int) (DB::table('options')->whereNull('tenant_id')->where('name', 'max_upload_mb')->value('value') ?: \Leazycms\Web\Support\MediaQuota::BAWAAN_MB);
                            $tinjauUnggah = $tenant ? \Leazycms\Web\Support\TenantReview::untuk($tenant->id) : null;
                        @endphp
                        <div class="tnt-kolom">
                            <label for="tnt-unggah">Ukuran berkas maksimal (MB)</label>
                            <input id="tnt-unggah" class="tnt-isian" name="options[max_upload_mb]" type="number" min="1" max="2048" inputmode="numeric" placeholder="{{ $unggahUmum }}" value="{{ old('options.max_upload_mb', $options['max_upload_mb'] ?? '') }}" style="max-width:220px">
                            <p class="tnt-redup">Batas satu berkas yang diunggah tenant ini. Kosongkan untuk mengikuti Setting website utama ({{ $unggahUmum }} MB). Server ini menerima paling besar {{ size_as_kb((int) \Illuminate\Http\UploadedFile::getMaxFilesize()) }}.</p>
                            @if($tinjauUnggah && array_key_exists('unggah_semula', $tinjauUnggah))<p class="tnt-redup" data-tinjau-unggah>Website ini masih ditinjau, jadi batasnya {{ \Leazycms\Web\Support\MediaQuota::TINJAU_MB }} MB. Setelah disetujui kembali ke {{ $tinjauUnggah['unggah_semula'] ?: $unggahUmum }} MB, kecuali Anda mengubahnya di sini.</p>@endif
                        </div>
                    @endunless
                    <div class="tnt-izin">
                        @foreach($izin as [$nama, $judul, $arti, $bawaan, $tampil])
                            @continue(!$tampil)
                            <label class="tnt-pilih"><input type="hidden" name="options[{{ $nama }}]" value="0"><input name="options[{{ $nama }}]" type="checkbox" value="1" @checked($menyala($nama, $bawaan))><span><b>{{ $judul }}</b><span class="tnt-redup">{{ $arti }}</span></span></label>
                        @endforeach
                    </div>
                </section>

                <section class="tnt-bagian" data-bagian="fitur">
                    <h2><i class="fa {{ $ikon['fitur'][0] }}" style="color:{{ $ikon['fitur'][1] }}" aria-hidden="true"></i>Modul & plugin</h2>
                    <div class="tnt-kolom">
                        <span class="tnt-label">Sembunyikan modul</span>
                        <p class="tnt-redup mb-2">Yang dicentang tidak tampil di panel tenant.</p>
                        <div class="tnt-pilihan">
                            @foreach($daftarModul as $kunci => $nama)
                                <label class="tnt-pilih"><input type="checkbox" name="modules[]" value="{{ $kunci }}" @checked(in_array($kunci, $modulMati))><span>{{ $nama }}</span></label>
                            @endforeach
                        </div>
                    </div>
                    @if(!empty($availablePlugins) && count($availablePlugins))
                        <h3>Plugin yang boleh dipakai</h3>
                        <div class="tnt-pilihan">
                            @foreach($availablePlugins as $pluginName)
                                <label class="tnt-pilih"><input type="checkbox" name="plugins[]" value="{{ $pluginName }}" @checked(in_array($pluginName, old('plugins', $tenant->plugins ?? []) ?: []))><span>{{ Str::headline($pluginName) }}</span></label>
                            @endforeach
                        </div>
                    @endif
                </section>

                @unless($utama)
                <section class="tnt-bagian" data-bagian="seo">
                    <h2><i class="fa {{ $ikon['seo'][0] }}" style="color:{{ $ikon['seo'][1] }}" aria-hidden="true"></i>SEO</h2>
                    @foreach([
                        ['Alamat website', 'site_url', 'text', ''],
                        ['Judul website', 'site_title', 'text', ''],
                        ['Deskripsi website', 'site_description', 'text', ''],
                        ['Kata kunci', 'site_meta_keyword', 'text', 'Pisahkan dengan koma.'],
                        ['Deskripsi di hasil pencarian', 'site_meta_description', 'text', ''],
                        ['Kode Google Analytics', 'google_analytics_code', 'text', ''],
                        ['Kode verifikasi Google', 'google_verification_code', 'text', 'Tempel kodenya saja atau seluruh tag meta dari Google.'],
                        ['Jumlah postingan per halaman', 'post_perpage', 'number', ''],
                    ] as [$judul, $nama, $jenis, $bantu])
                        <div class="tnt-kolom">
                            <label for="tnt-{{ $nama }}">{{ $judul }}</label>
                            <input id="tnt-{{ $nama }}" class="tnt-isian" name="options[{{ $nama }}]" type="{{ $jenis }}" value="{{ old("options.$nama", $options[$nama] ?? '') }}" @if($nama === 'google_verification_code') oninput="var m=this.value.match(/content=['&quot;]([^'&quot;]+)['&quot;]/i);if(m)this.value=m[1]" @endif>
                            @if($bantu)<p class="tnt-redup">{{ $bantu }}</p>@endif
                        </div>
                    @endforeach
                </section>
                @endunless

                <div class="tnt-simpan">
                    <span class="tnt-redup" id="tnt-belum" hidden>Ada perubahan yang belum disimpan</span>
                    <button type="submit" id="btn-save-tenant" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-save" aria-hidden="true"></i> <span class="text-save">{{ $tenant ? 'Simpan' : 'Buat tenant' }}</span></button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('form-tenant');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = '1';
    var belum = document.getElementById('tnt-belum');

    form.bukaBagian = function (nama) {
        form.querySelectorAll('.tnt-nav button').forEach(function (b) {
            var kini = b.dataset.ke === nama;
            b.classList.toggle('kini', kini);
            if (kini) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current');
        });
        form.querySelectorAll('.tnt-bagian').forEach(function (b) { b.classList.toggle('kini', b.dataset.bagian === nama); });
    };
    // Tandai bagian yang bermasalah, lalu buka yang pertama
    form.tunjukkanSalah = function (isian) {
        isian.forEach(function (el, i) {
            var bagian = el.closest('.tnt-bagian');
            if (!bagian) return;
            form.querySelector('.tnt-nav [data-ke="' + bagian.dataset.bagian + '"]').classList.add('salah');
            if (i === 0) form.bukaBagian(bagian.dataset.bagian);
        });
    };
    form.querySelectorAll('.tnt-nav button').forEach(function (b) { b.addEventListener('click', function () { form.bukaBagian(b.dataset.ke); }); });
    if (/^#\w+$/.test(location.hash) && form.querySelector('.tnt-nav [data-ke="' + location.hash.slice(1) + '"]')) form.bukaBagian(location.hash.slice(1));

    var salah = [];
    form.addEventListener('invalid', function (e) {
        salah.push(e.target);
        if (salah.length === 1) {
            form.bukaBagian(e.target.closest('.tnt-bagian').dataset.bagian);
            setTimeout(function () { form.tunjukkanSalah(salah); salah = []; }, 0);
        }
    }, true);
    form.addEventListener('input', function (e) {
        belum.hidden = false;
        var bagian = e.target.closest('.tnt-bagian');
        if (bagian) form.querySelector('.tnt-nav [data-ke="' + bagian.dataset.bagian + '"]').classList.remove('salah');
    });
});
/* Masa tinjau langsung berlaku. Batas unggahan di formulir ikut diganti supaya Simpan tidak menulis angka lama. */
document.addEventListener('DOMContentLoaded', function () {
    var akun = document.getElementById('tnt-akun-blokir');
    if (akun && !akun.dataset.siap) {
        akun.dataset.siap = '1';
        akun.addEventListener('blokir:selesai', function (e) {
            var r = e.detail, cap = akun.querySelector('[data-cap]'), b = akun.querySelector('[data-blokir]');
            cap.textContent = r.diblokir ? 'Diblokir' : 'Bisa masuk';
            cap.className = 'tnt-cap tnt-cap--' + (r.diblokir ? 'inactive' : 'active');
            akun.querySelector('[data-alasan]').textContent = r.alasan || '';
            b.dataset.blokir = r.diblokir ? '0' : '1';
            b.textContent = r.diblokir ? 'Buka blokir' : 'Blokir akun';
        });
    }
    var tinjau = document.getElementById('tnt-tinjau');
    if (!tinjau || tinjau.dataset.siap) return;
    tinjau.dataset.siap = '1';
    tinjau.addEventListener('input', function (e) { e.stopPropagation(); });
    tinjau.addEventListener('change', function (e) {
        e.stopPropagation();
        var nyala = tinjau.checked;
        konfirmasi({
            title: nyala ? 'Tinjau website ini?' : 'Setujui website ini?',
            text: nyala ? 'Pengunjung tidak bisa membukanya dan panelnya dibatasi sampai Anda menyetujuinya.' : 'Pengunjung bisa membukanya dan panelnya terbuka kembali.',
            type: 'warning', showCancelButton: true, confirmButtonText: nyala ? 'Mulai tinjau' : 'Setujui', cancelButtonText: 'Batal'
        }, function (ya) {
            if (!ya) { tinjau.checked = !nyala; return; }
            tinjau.disabled = true;
            $.ajax({ url: tinjau.dataset.url, type: 'POST', headers: { Accept: 'application/json' }, data: { _token: '{{ csrf_token() }}', _method: 'PATCH', ditinjau: nyala ? 1 : 0 } }).done(function (r) {
                var unggah = document.getElementById('tnt-unggah');
                if (unggah) unggah.value = r.unggah;
                document.querySelectorAll('[data-tinjau-unggah], [data-ditolak]').forEach(function (p) { p.remove(); });
                notif($('<i>').text(r.message).html(), 'success');
            }).fail(function (x) {
                tinjau.checked = !nyala;
                notif((x.responseJSON && x.responseJSON.message) || 'Belum berubah. Coba lagi.', 'danger');
            }).always(function () { tinjau.disabled = false; });
        });
    });
});
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const themeSelect = document.getElementById('theme-select');
        const themeSelectWrapper = document.getElementById('theme-select-wrapper');
        const themeManualInput = document.getElementById('theme-manual-input');
        const themeManualWrapper = document.getElementById('theme-manual-wrapper');
        const toggleThemeBtn = document.getElementById('toggle-theme-input');
        const toggleThemeText = document.getElementById('toggle-theme-text');
        const toggleThemeIcon = document.getElementById('toggle-theme-icon');
        const btnSwitchSelect = document.getElementById('btn-switch-theme-select');
        const customThemeCheck = document.getElementById('custom-theme-check');

        let isManualMode = false;

        function updateThemeRequired() {
            const isCustomTheme = customThemeCheck && customThemeCheck.checked;
            if (isManualMode) {
                themeSelect.removeAttribute('required');
                if (isCustomTheme) {
                    themeManualInput.removeAttribute('required');
                } else {
                    themeManualInput.setAttribute('required', 'required');
                }
            } else {
                themeManualInput.removeAttribute('required');
                if (isCustomTheme) {
                    themeSelect.removeAttribute('required');
                } else {
                    themeSelect.setAttribute('required', 'required');
                }
            }
        }

        function setMode(manual) {
            isManualMode = manual;
            if (isManualMode) {
                themeSelectWrapper.style.display = 'none';
                themeManualWrapper.style.display = 'block';

                themeSelect.disabled = true;
                themeSelect.removeAttribute('name');

                themeManualInput.disabled = false;
                themeManualInput.setAttribute('name', 'theme');

                if (!themeManualInput.value && themeSelect.value && themeSelect.value !== '__manual__') {
                    themeManualInput.value = themeSelect.value;
                }

                if (toggleThemeText) toggleThemeText.textContent = 'Pilih dari daftar';
                if (toggleThemeIcon) toggleThemeIcon.className = 'fa fa-list';
                themeManualInput.focus();
            } else {
                themeManualWrapper.style.display = 'none';
                themeSelectWrapper.style.display = 'block';

                themeManualInput.disabled = true;
                themeManualInput.removeAttribute('name');

                themeSelect.disabled = false;
                themeSelect.setAttribute('name', 'theme');

                if (themeSelect.value === '__manual__') {
                    themeSelect.value = '';
                }

                if (themeManualInput.value) {
                    const matchedOption = Array.from(themeSelect.options).find(opt => opt.value === themeManualInput.value);
                    if (matchedOption) {
                        themeSelect.value = themeManualInput.value;
                    }
                }

                if (toggleThemeText) toggleThemeText.textContent = 'Tulis nama folder';
                if (toggleThemeIcon) toggleThemeIcon.className = 'fa fa-pencil';
            }
            updateThemeRequired();
        }

        if (toggleThemeBtn) {
            toggleThemeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                setMode(!isManualMode);
            });
        }

        if (btnSwitchSelect) {
            btnSwitchSelect.addEventListener('click', function () {
                setMode(false);
            });
        }

        if (themeSelect) {
            themeSelect.addEventListener('change', function () {
                if (this.value === '__manual__') {
                    setMode(true);
                }
            });
        }

        if (customThemeCheck) {
            customThemeCheck.addEventListener('change', updateThemeRequired);
        }

        updateThemeRequired();
    });
</script>

    <script>
        function generatePassword() {
            const length = 12;
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789$@!%*?&";
            let retVal = "";

            // Pastikan memenuhi syarat regex (Min 1 Kapital, 1 kecil, 1 angka, 1 simbol)
            retVal += "ABCDEFGHIJKLMNOPQRSTUVWXYZ".charAt(Math.floor(Math.random() * 26));
            retVal += "abcdefghijklmnopqrstuvwxyz".charAt(Math.floor(Math.random() * 26));
            retVal += "0123456789".charAt(Math.floor(Math.random() * 10));
            retVal += "$@!%*?&".charAt(Math.floor(Math.random() * 7));

            for (let i = 4; i < length; ++i) {
                retVal += charset.charAt(Math.floor(Math.random() * charset.length));
            }

            // Acak urutan
            retVal = retVal.split('').sort(function () { return 0.5 - Math.random() }).join('');

            document.getElementById("admin_password").value = retVal;
            document.getElementById("admin_password").type = "text";
        }

        function togglePassword() {
            const x = document.getElementById("admin_password");
            if (x.type === "password") {
                x.type = "text";
            } else {
                x.type = "password";
            }
        }

        function generateUsername() {
            const length = 6;
            const charset = "abcdefghijklmnopqrstuvwxyz";
            let retVal = "";
            for (let i = 0; i < length; ++i) {
                retVal += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            document.getElementById("admin_username").value = retVal;
        }
    </script>
    @push('scripts')
        <script>
            $(document).ready(function () {
                // AJAX Save Tenant Form
                $('#form-tenant').on('submit', function (e) {
                    e.preventDefault();

                    let form = this;
                    let actionUrl = $(form).attr('action');
                    let formData = new FormData(form);
                    let btnSave = $('#btn-save-tenant');
                    let textSave = btnSave.find('.text-save');
                    let iconSave = btnSave.find('i');
                    let originalText = textSave.text();

                    // Reset alert dan validasi
                    $('#ajax-alert-container').empty();
                    $('.is-invalid').removeClass('is-invalid');
                    $(form).find('.salah').removeClass('salah');
                    $('.invalid-feedback-ajax').remove();

                    // Loading state
                    btnSave.prop('disabled', true);
                    iconSave.attr('class', 'fa fa-spinner fa-spin');
                    textSave.text('Menyimpan...');

                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'Accept': 'application/json'
                        }
                    });

                    $.ajax({
                        url: actionUrl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function (response) {
                            btnSave.prop('disabled', false);
                            iconSave.attr('class', 'fa fa-save');
                            textSave.text(originalText);

                            let msg = response.message || 'Tenant dan akun admin berhasil disimpan!';
                            if (typeof notif === 'function') {
                                notif(msg, 'success');
                            }

                            // Jika baru saja menambah tenant baru (Create mode)
                            if (response.edit_url) {
                                // Update URL di address bar browser tanpa reload
                                window.history.replaceState(null, '', response.edit_url);

                                // Update action form ke route update
                                if (response.action_url) {
                                    $(form).attr('action', response.action_url);
                                }

                                // Tambahkan method spoofing PUT untuk update berikutnya
                                if ($(form).find('input[name="_method"]').length === 0) {
                                    $(form).prepend('<input type="hidden" name="_method" value="PUT">');
                                }

                                // Update judul halaman
                                $('#page-title-text').text($('#tnt-name').val());
                                document.title = 'Kelola Tenant › Admin Panel';
                                textSave.text('Simpan');

                                // Password admin menjadi opsional untuk update selanjutnya
                                $('#admin_password').removeAttr('required');
                                let passLabel = $('#label-admin-password');
                                if (passLabel.length) {
                                    passLabel.text('Password baru (kosongkan jika tidak diganti)');
                                }
                            }

                            // Kosongkan kolom input password setelah berhasil disimpan demi keamanan
                            $('#admin_password').val('').attr('type', 'password');
                            $('#tnt-belum').prop('hidden', true);
                        },
                        error: function (xhr) {
                            btnSave.prop('disabled', false);
                            iconSave.attr('class', 'fa fa-save');
                            textSave.text(originalText);

                            if (xhr.status === 422) {
                                let res = xhr.responseJSON;
                                let errors = res && res.errors ? res.errors : {};
                                let errorListHtml = '<ul class="p-0 m-0 pl-2">';
                                let firstErrorMsg = res.message || 'Harap periksa kembali input formulir.';

                                $.each(errors, function (field, messages) {
                                    let namaIsian = field.split('.').map((b, i) => i ? '[' + b + ']' : b).join('');
                                    let inputEl = $(form).find('[name="' + field + '"], [name="' + namaIsian + '"]').not('[type=hidden]');

                                    if (inputEl.length) {
                                        inputEl.addClass('is-invalid');
                                        let pesan = $('<div class="invalid-feedback invalid-feedback-ajax d-block"></div>').text(messages[0]);
                                        let gabung = inputEl.first().closest('.tnt-gabung');
                                        (gabung.length ? gabung : inputEl.first()).after(pesan);
                                    }

                                    $.each(messages, function (idx, err) {
                                        errorListHtml += '<li>' + $('<i>').text(err).html() + '</li>';
                                        if (idx === 0 && firstErrorMsg === res.message) {
                                            firstErrorMsg = err;
                                        }
                                    });
                                });
                                errorListHtml += '</ul>';
                                form.tunjukkanSalah($(form).find('.is-invalid').get());

                                $('#ajax-alert-container').html(
                                    '<div class="alert alert-dismissible alert-danger mb-3">' +
                                    '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                                    errorListHtml +
                                    '</div>'
                                );

                                $('html, body').animate({
                                    scrollTop: $('#ajax-alert-container').offset().top - 70
                                }, 300);

                                if (typeof notif === 'function') {
                                    notif(firstErrorMsg, 'danger');
                                }
                            } else {
                                let errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan sistem (' + xhr.status + ')';
                                $('#ajax-alert-container').html(
                                    '<div class="alert alert-dismissible alert-danger mb-3">' +
                                    '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                                    '<strong>Error:</strong> ' + errMsg +
                                    '</div>'
                                );
                                if (typeof notif === 'function') {
                                    notif(errMsg, 'danger');
                                }
                            }
                        }
                    });
                });
            });
        </script>

        @include('cms::backend.layout.js')
    @endpush
@if($tenant && !$utama)
    @include('cms::backend.tenants.blokir')
@endif
@endsection