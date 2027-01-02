@extends('cms::backend.layout.app', ['title' => 'Dashboard'])
@include('cms::backend.tenants.style')
@push('styles')
<style>
    .dsb > * + * { margin-top: 20px; }
    .dsb .tnt-atas { margin-bottom: 0; }
    .dsb-kepala { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--tnt-garis); }
    .dsb-kepala h2, .dsb-sub { margin: 0; font-size: 16px; font-weight: 700; }
    .dsb-nama { display: flex; gap: 12px; align-items: center; min-width: 0; }
    .dsb-nama > i { flex: none; display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; background: var(--l); color: var(--w); font-size: 17px; }
    .dsb-saring { display: flex; flex-wrap: wrap; gap: 8px; }
    .dsb-saring .tnt-isian { width: auto; max-width: 100%; }
    .dsb-situs { position: relative; } .dsb-saring .dsb-situs .tnt-isian { width: 280px; padding-right: 36px; text-overflow: ellipsis; } .dsb-situs > i { position: absolute; top: 50%; right: 13px; transform: translateY(-50%); color: #475569; pointer-events: none; }
    .dsb-situs ul { position: absolute; z-index: 20; top: calc(100% + 4px); right: 0; left: 0; max-height: 300px; margin: 0; padding: 6px; overflow-y: auto; list-style: none; border: 1px solid var(--tnt-garis); border-radius: 11px; background: #fff; box-shadow: 0 12px 30px rgba(15, 23, 42, .16); font-size: 14px; }
    .dsb-situs li { padding: 9px 10px; border-radius: 7px; overflow-wrap: anywhere; } .dsb-situs li[role=option] { cursor: pointer; } .dsb-situs li[aria-selected=true] { font-weight: 700; } .dsb-situs li.sorot, .dsb-situs li[role=option]:hover { background: #e8f0fe; }
    /* Garis antar kotak adalah latar petak yang terlihat lewat celah 1px, jadi selalu menyatu */
    .dsb-jam { display: flex; gap: 10px; align-items: center; padding: 5px 14px 5px 11px; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; }
    .dsb-jam > i { color: #2563eb; font-size: 20px; }
    .dsb-jam time { display: block; font-size: 19px; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .dsb-jam time span { color: var(--tnt-redup); font-size: 15px; }
    .dsb-jam small { display: block; color: var(--tnt-redup); font-size: 12px; line-height: 1.3; }
    .dsb .tnt-atas .tnt-aksi { align-items: stretch; }
    .dsb-aksi { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; }
    .dsb-buat { width: 260px; max-height: 60vh; overflow-y: auto; }
    .dsb-buat .dropdown-item { display: flex; gap: 10px; align-items: baseline; white-space: normal; }
    .dsb-buat .dropdown-item i { flex: 0 0 20px; text-align: center; }
    .dsb-isi { --k: var(--k1); --s: var(--s1); display: grid; grid-template-columns: repeat(var(--k), minmax(0, 1fr)); gap: 1px; overflow: hidden; border-radius: 0 0 11px 11px; background: #d5dde8; }
    .dsb-isi > * { min-width: 0; padding: 14px 16px; }
    .dsb-isi > a:last-child { grid-column: span var(--s); }
    .dsb { --w: #64748b; --l: #eef2f6; }
    .dsb-w0 { --w: #2563eb; --l: #eaf1fe; }
    .dsb-isi > a { display: flex; gap: 12px; align-items: center; background: var(--l); color: var(--tnt-teks); text-decoration: none; transition: box-shadow .15s; }
    .dsb-w1 { --w: #15803d; --l: #e7f6ec; }
    .dsb-w2 { --w: #c2410c; --l: #fef0e6; }
    .dsb-w3 { --w: #7c3aed; --l: #f2ecfe; }
    .dsb-w4 { --w: #be185d; --l: #fdebf3; }
    .dsb-w5 { --w: #0f766e; --l: #e3f6f4; }
    .dsb-w6 { --w: #a16207; --l: #fdf5da; }
    .dsb-w7 { --w: #0369a1; --l: #e4f4fd; }
    .dsb-isi > a:hover, .dsb-isi > a:focus-visible { outline: 0; box-shadow: inset 0 0 0 2px var(--w); }
    .dsb-isi > a i { flex: none; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 8px; background: var(--w); color: #fff; font-size: 16px; }
    .dsb-isi .nama { flex: 1; min-width: 0; line-height: 1.3; overflow-wrap: anywhere; }
    .dsb-isi .jumlah { display: flex; flex-wrap: wrap; gap: 2px 8px; align-items: center; }
    .dsb-isi b { font-size: 20px; line-height: 1.25; }
    .dsb-isi .draf { flex: none; padding: 1px 8px; border-radius: 99px; background: rgba(255, 255, 255, .85); color: var(--w); font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .dsb-polling { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 16px; padding: 16px 20px 20px; }
    .dsb-polling article { padding: 16px; border: 1px solid var(--tnt-garis); border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
    .dsb-polling article:hover { border-color: #94a3b8; box-shadow: 0 8px 22px rgba(15, 23, 42, .08); }
    .dsb-polling h3 { margin: 0; font-size: 15px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; }
    .dsb-polling h3 a { color: inherit; } .dsb-polling h3 a:hover { color: var(--tnt-utama); }
    .dsb-polling p { margin: 4px 0 14px; } .dsb-polling p strong { color: var(--tnt-teks); }
    .dsb-baru { list-style: none; margin: 0; padding: 8px; }
    .dsb-baru li { position: relative; display: grid; grid-template-columns: 42px minmax(0, 1fr) minmax(0, 200px) 130px 76px 16px; gap: 4px 16px; align-items: center; padding: 11px 12px; border-radius: 10px; transition: background-color .15s; }
    .dsb-baru li + li::before { content: ""; position: absolute; top: 0; left: 70px; right: 12px; border-top: 1px solid var(--tnt-garis); }
    .dsb-ikon { display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 10px; background: var(--l); color: var(--w); font-size: 17px; transition: background-color .15s, color .15s; }
    .dsb-baru .judul { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: var(--tnt-teks); font-weight: 600; overflow-wrap: anywhere; text-decoration: none; }
    .dsb-baru a.judul::after { content: ""; position: absolute; inset: 0; border-radius: 10px; }
    .dsb-baru a.judul:focus-visible { outline: 0; }
    .dsb-baru a.judul:focus-visible::after { box-shadow: inset 0 0 0 2px var(--w); }
    .dsb-baru .siapa { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dsb-baru .panah { color: var(--w); opacity: 0; transform: translateX(-6px); transition: opacity .15s, transform .15s; }
    .dsb-baru li:hover, .dsb-baru li:focus-within { background: var(--l); }
    .dsb-baru li:hover::before, .dsb-baru li:hover + li::before, .dsb-baru li:focus-within::before, .dsb-baru li:focus-within + li::before { border-color: transparent; }
    .dsb-baru li:hover .dsb-ikon, .dsb-baru li:focus-within .dsb-ikon { background: var(--w); color: #fff; }
    .dsb-baru li:hover .judul, .dsb-baru li:focus-within .judul { color: var(--w); }
    .dsb-baru li:hover .tnt-redup { color: #475569; }
    .dsb-baru li:hover .panah, .dsb-baru li:focus-within .panah { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) { .dsb-baru * , .dsb-baru li { transition: none !important; } }
    @media (max-width: 991px) {
        .dsb-baru li { grid-template-columns: 42px minmax(0, 1fr) auto; gap: 2px 12px; }
        .dsb-baru .dsb-ikon { grid-row: 1 / span 2; align-self: start; }
        .dsb-baru .siapa { grid-column: 2 / -1; grid-row: 2; max-width: 55%; }
        .dsb-baru .kapan { grid-column: 2 / -1; grid-row: 2; justify-self: end; }
        .dsb-baru .cap { grid-column: 3; grid-row: 1; align-self: start; }
        .dsb-baru .panah { display: none; }
    }
    .dsb-angka { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); border-bottom: 1px solid var(--tnt-garis); }
    .dsb-angka > div { padding: 18px 20px; border-left: 1px solid var(--tnt-garis); }
    .dsb-angka > div:first-child { border-left: 0; }
    .dsb-angka b { display: block; margin: 2px 0; font-size: 26px; line-height: 1.25; }
    .dsb-naik { color: #17683a; font-weight: 600; } .dsb-turun { color: #a92019; font-weight: 600; }
    .dsb-titik { display: inline-block; width: 8px; height: 8px; margin-right: 5px; border-radius: 50%; background: #cbd5e1; }
    .dsb-titik.nyala { background: #22946a; }
    .dsb-grafik { border-bottom: 1px solid var(--tnt-garis); }
    .dsb-grafik > div { min-width: 0; padding: 18px 20px; }
    .dsb-grafik > div + div { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 20px 36px; border-top: 1px solid var(--tnt-garis); }
    .dsb-kanvas { position: relative; height: 300px; margin-top: 10px; }
    .dsb-judul { display: flex; flex-wrap: wrap; gap: 6px 18px; align-items: center; justify-content: space-between; }
    .dsb-legenda { display: flex; gap: 16px; font-size: 13px; }
    .dsb-legenda span::before { content: ""; display: inline-block; width: 14px; height: 3px; margin-right: 6px; border-radius: 2px; background: var(--w); vertical-align: middle; }
    .dsb-baris { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 14px; padding: 8px 0; }
    .dsb-baris > :first-child { overflow-wrap: anywhere; }
    .dsb-baris > .n { font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
.dsb-sedang{display:flex;flex-wrap:wrap;gap:10px 36px;padding:14px 0}.dsb-sistem{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.dsb-sistem .judul{margin-right:2px;font-size:13px}.dsb-sistem span{padding:5px 11px;border:1px solid #e3e8ef;border-radius:99px;background:#fff;color:#3b475a;font-size:13px;transition:border-color .15s}.dsb-sistem span:hover{border-color:#2a78d6}.dsb-sistem i{margin-right:6px;color:#526076}
    .dsb-pita { grid-column: 1 / -1; height: 5px; border-radius: 0 4px 4px 0; background: #eef2f6; overflow: hidden; }
    .dsb-pita i { display: block; height: 100%; min-width: 2px; border-radius: 0 4px 4px 0; background: #2a78d6; }
    .plf-angka { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1px; border-bottom: 1px solid var(--tnt-garis); background: var(--tnt-garis); }
    .plf-angka > div { padding: 14px 20px; background: #fff; } .plf-angka b { display: block; font-size: 26px; line-height: 1.25; }
    .plf-dua { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } .plf-kiri { padding: 16px 20px; } .plf-kanan { border-left: 1px solid var(--tnt-garis); }
    .plf-kiri h3 { margin: 0 0 6px; font-size: 15px; font-weight: 700; } .plf-kanan [role=tabpanel] { padding: 4px 20px 12px; }
    .plf-temuan { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 9px 0; }
    .plf-temuan + .plf-temuan, .plf-baris + .plf-baris, .plf-sisa { border-top: 1px solid var(--tnt-garis); }
    .plf-temuan > i { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 9px; } .plf-temuan > div, .plf-baris > :first-child { min-width: 0; overflow-wrap: anywhere; font-size: 14px; }
    .plf-temuan .tnt-tombol { min-height: 34px; padding: 4px 12px; } .plf-temuan details a { display: block; padding: 3px 0; } .plf-dua summary { color: var(--tnt-utama); cursor: pointer; font-size: 13px; } .plf-sisa > summary { padding: 10px 0; }
    .plf-baris { display: flex; gap: 14px; justify-content: space-between; padding: 9px 0; font-size: 14px; } .plf-baris a > b { color: inherit; } .plf-baris a:has(> b) { color: inherit; } .plf-baris a:hover { color: var(--tnt-utama); } .plf-baris time, .plf-hitung { flex: none; text-align: right; font-size: 13px; }
    .plf-kanan .tnt-tab { flex-wrap: wrap; gap: 0 2px; } .plf-kanan .tnt-tab button { padding-inline: 9px; white-space: nowrap; }
    .plf-kanan h4 { margin: 14px 0 2px; font-size: 14px; font-weight: 700; } .plf-pengantar { margin: 10px 0 0; color: #475569; font-size: 13px; } .plf-titik { display: inline-block; width: 8px; height: 8px; margin-left: 6px; border-radius: 50%; background: #b42318; } .plf-baris .tnt-tombol { min-height: 34px; padding: 4px 12px; }
    .plf-kosong { margin: 0; padding: 18px 0; color: #475569; } .plf-kosong i { color: #15803d; }
    @media (max-width: 991px) { .plf-dua { grid-template-columns: minmax(0, 1fr); } .plf-kanan { border-left: 0; border-top: 1px solid var(--tnt-garis); } }
    @media (max-width: 575px) { .plf-angka { grid-template-columns: 1fr 1fr; } .plf-angka > div { padding: 12px 16px; } .plf-angka b { font-size: 21px; } }
    .dsb-dua { columns: 2 340px; column-gap: 40px; }
    .dsb-dua .dsb-baris { break-inside: avoid; }
    .dsb-panel { padding: 8px 20px 16px; }
    .dsb .tnt-tab button { flex: none; padding: 13px 12px 11px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--tnt-redup); font-weight: 600; cursor: pointer; white-space: nowrap; }
    .dsb .tnt-tab button:hover { color: var(--tnt-teks); }
    .dsb .tnt-tab button[aria-selected=true] { color: var(--tnt-teks); border-bottom-color: var(--tnt-utama); }
    .dsb-gulung { overflow-x: auto; margin: 0 -20px -16px; }
    .dsb-gulung .tnt-tabel th:first-child, .dsb-gulung .tnt-tabel td:first-child { padding-left: 20px; }
    .dsb-gulung .tnt-tabel td { overflow-wrap: anywhere; }
    .dsb-muat { min-height: 420px; display: flex; align-items: center; justify-content: center; }
    .dsb-redup { opacity: .5; pointer-events: none; }
    @media (max-width: 1199px) {
        .dsb-isi { --k: var(--k2); --s: var(--s2); }
        .dsb-angka { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 1px; background: var(--tnt-garis); }
        .dsb-angka > div { grid-column: span 2; border: 0; background: #fff; }
    }
    @media (max-width: 767px) { .dsb-isi { --k: var(--k3); --s: var(--s3); } }
    @media (max-width: 575px) {
        .dsb-angka { grid-template-columns: 1fr 1fr; }
        .dsb-angka > div { grid-column: auto; padding: 14px 16px; }
        .dsb-angka b { font-size: 21px; }
        .dsb .tnt-atas .tnt-aksi { flex-wrap: nowrap; width: 100%; }
        .dsb-jam { flex: 1; min-width: 0; }
        .dsb-lihat { display: none; }
        .dsb-web { display: inline-block; text-transform: capitalize; }
        .dsb-petak > .dsb-kepala { gap: 10px; padding: 14px; }
        .dsb-petak > .dsb-kepala .dsb-nama { flex: 1 1 0; gap: 10px; }
        .dsb-aksi { display: contents; }
        .dsb-aksi > .tnt-cap { order: 1; }
        .dsb-aksi .tnt-tombol { padding-left: 12px; padding-right: 12px; }
        .dsb-isi > * { padding: 12px; }
        .dsb-isi > a { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 7px 10px; align-content: start; }
        .dsb-isi > a i { width: 32px; height: 32px; font-size: 14px; }
        .dsb-isi .nama { display: contents; }
        .dsb-isi .judul-modul { grid-column: 1 / -1; }
        .dsb-kanvas { height: 230px; }
        .dsb-saring, .dsb-situs, .dsb-saring .tnt-isian, .dsb-saring .dsb-situs .tnt-isian { width: 100%; }
    }
</style>
@endpush
@section('content')
  @if(is_main_domain() && auth()->user()->isAdmin() && ($cmsBaru = \Leazycms\Web\Support\CmsVersion::available()))
    <div class="alert alert-warning" role="status">
      <strong><i class="fa fa-arrow-circle-up"></i> LeazyCMS {{ $cmsBaru }} sudah tersedia.</strong>
      Situs ini masih memakai {{ current_cms_version() }}. Sebaiknya segera diperbarui agar mendapat perbaikan bug dan keamanan terbaru.
      <div class="mt-2">Cadangkan situs dan database dulu, lalu jalankan di server: <code>php artisan cms:update</code></div>
    </div>
  @endif
  @php
    $saya = auth()->user();
    $jam = (int) now()->format('G');
    $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
    // Tiap modul memakai warna yang sama di kartu dan di daftar konten
    $warna = collect($type)->pluck('name')->values()->flip()->map(fn ($i) => 'dsb-w' . $i % 8);
    $bisaTambah = collect($type)->filter(fn ($m) => in_array('create', (array) $m->route) && Route::has($m->name . '.create') && ($saya->isAdmin() || !$saya->hasRole($m->name, 'create', true)));
  @endphp
  <div class="tnt dsb">
    <div class="tnt-atas">
      <div>
        <h1>{{ $sapa }}, {{ $saya->name }}</h1>
        <span class="tnt-redup"><span data-tanggal>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>@if($saya->last_login_at). Terakhir masuk {{ $saya->last_login_at->locale('id')->diffForHumans() }}{{ $saya->last_login_ip ? ' dari ' . $saya->last_login_ip : '' }}@endif</span>
      </div>
      <div class="tnt-aksi">
        @php
          $zona = config('app.timezone');
          $singkat = ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'][$zona] ?? null;
          $utc = 'UTC' . preg_replace(['/^([+-])0/', '/:00$/'], ['$1', ''], now()->format('P'));
          $kota = str_replace('_', ' ', Str::afterLast($zona, '/'));
        @endphp
        <div class="dsb-jam" data-jam data-zona="{{ $zona }}" data-kini="{{ now()->getTimestampMs() }}" title="Zona waktu website: {{ $zona }}">
          <i class="fa fa-clock-o" aria-hidden="true"></i>
          <div><time><b>{{ now()->format('H:i') }}</b><span>{{ now()->format(':s') }}</span></time><small>{{ implode(' · ', array_filter([$singkat, $kota === 'UTC' ? null : $kota, $utc])) }}</small></div>
        </div>
        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="tnt-tombol" aria-label="Lihat website"><i class="fa fa-external-link" aria-hidden="true"></i><span><span class="dsb-lihat">Lihat </span><span class="dsb-web">website</span></span></a>
      </div>
    </div>

    @if(config('modules.multisite_enabled') && !is_main_domain() && ($tinjau = \Leazycms\Web\Support\TenantReview::untuk((int) tenant()?->id)))
      @php $ditolak = $tinjau['status'] === \Leazycms\Web\Support\TenantReview::DITOLAK; @endphp
      <div class="tnt-kotak dsb-w6" role="status" style="display:flex;gap:14px;align-items:center;padding:16px 20px;border-color:{{ $ditolak ? '#f3b8b3' : '#f5d38a' }};background:{{ $ditolak ? '#fff6f5' : '#fffaf0' }}">
        <i class="fa {{ $ditolak ? 'fa-ban' : 'fa-clock-o' }}" aria-hidden="true" style="font-size:22px;color:{{ $ditolak ? '#b42318' : '#b45309' }}"></i>
        <div><b>{{ $ditolak ? 'Website ini belum disetujui' : 'Website ini sedang ditinjau' }}</b><div class="tnt-redup">{{ $ditolak ? ($tinjau['alasan'] ? 'Alasannya: ' . $tinjau['alasan'] : 'Hubungi pengelola untuk mengetahui alasannya.') : 'Anda sudah bisa mengisi dan melihatnya. ' . (\Leazycms\Web\Support\TenantReview::kunci() === 'terbuka' ? 'Pengunjung baru bisa membukanya setelah disetujui.' : 'Pengaturan dan kunjungan dari pengunjung terbuka setelah disetujui.') . ' Selama ditinjau, ukuran satu berkas paling besar ' . size_as_kb(\Leazycms\Web\Support\MediaQuota::maxBytes()) . '.' }}</div></div>
      </div>
    @endif

    @if(config('modules.multisite_enabled') && is_main_domain() && $saya->isAdmin())
      <section class="tnt-kotak" id="kondisi-platform" data-url="{{ route('platform.kondisi') }}" aria-label="Kondisi platform" aria-live="polite"><div class="dsb-muat tnt-redup">Memuat kondisi platform…</div></section>
    @endif

    @include('cms::backend.dashboard-kebutuhan', ['butuh' => \Leazycms\Web\Support\TemplateNeeds::periksa($saya)])

    @if(count($type))
      @php
        // Kotak terakhir melebar bila perlu, supaya barisnya tidak menyisakan kotak kosong
        $kotak = count($type);
        $susun = function (int $paling) use ($kotak) {
            if ($kotak <= $paling) {
                return [$kotak, 1];
            }
            $sisa = fn ($k) => ($k - $kotak % $k) % $k;
            $k = collect(range($paling, max(2, (int) ceil($paling * .6))))->sortBy($sisa)->first();

            return [$k, 1 + $sisa($k)];
        };
        $gaya = collect([6, 3, 2])->map(function ($n, $i) use ($susun) { [$k, $s] = $susun($n); return '--k' . ($i + 1) . ":{$k};--s" . ($i + 1) . ":{$s}"; })->implode(';');
      @endphp
      <section class="tnt-kotak dsb-petak">
        <div class="dsb-kepala">
          <div class="dsb-nama dsb-w0"><i class="fa fa-th-large" aria-hidden="true"></i><div><h2>{{ $saya->isAdmin() ? 'Isi website' : 'Konten Anda' }}</h2><span class="tnt-redup">{{ $angka(collect($type)->sum(fn ($m) => $posts[$m->name] ?? 0)) }} konten</span></div></div>
          <div class="dsb-aksi">
            @if($komentarTunggu)<a wire:navigate href="{{ route('comments', ['status' => 'draft']) }}" class="tnt-cap tnt-cap--suspended">{{ $angka($komentarTunggu) }} komentar belum ditampilkan</a>@endif
            @if($bisaTambah->isNotEmpty())
              <div class="dropdown">
                <button type="button" class="tnt-tombol tnt-tombol--utama" data-toggle="dropdown" data-flip="false" aria-haspopup="true" aria-expanded="false"><i class="fa fa-plus" aria-hidden="true"></i> Buat baru</button>
                <div class="dropdown-menu dropdown-menu-right dsb-buat">
                  @foreach($bisaTambah as $m)<a wire:navigate class="dropdown-item" href="{{ route($m->name . '.create') }}"><i class="fa {{ $m->icon }}" aria-hidden="true"></i> {{ $m->title }}</a>@endforeach
                </div>
              </div>
            @endif
          </div>
        </div>
        <div class="dsb-isi" style="{{ $gaya }}">
          @foreach($type as $m)
            <a wire:navigate class="{{ $warna[$m->name] }}" href="{{ Route::has($m->name) ? route($m->name) : route('panel.dashboard') }}">
              <i class="fa {{ $m->icon }}" aria-hidden="true"></i>
              <span class="nama"><span class="jumlah"><b>{{ $angka($posts[$m->name] ?? 0) }}</b>@if($draf[$m->name] ?? 0)<span class="draf">{{ $angka($draf[$m->name]) }} draf</span>@endif</span><span class="judul-modul">{{ $m->title }}</span></span>
            </a>
          @endforeach
        </div>
      </section>
    @endif

    @if(config('modules.view_stats'))
      <div>@includeIf(config('modules.view_stats'))</div>
    @endif

    <section class="tnt-kotak" id="visitor-analytics-container" aria-label="Statistik pengunjung" aria-live="polite">
      <div class="dsb-muat tnt-redup">Memuat statistik pengunjung…</div>
    </section>

    @if($polling->isNotEmpty())
      <section class="tnt-kotak">
        <div class="dsb-kepala"><div class="dsb-nama dsb-w2"><i class="fa fa-bar-chart" aria-hidden="true"></i><h2>Hasil polling</h2></div><a wire:navigate href="{{ route('polling') }}" class="tnt-tombol">Semua polling</a></div>
        <div class="dsb-polling">
          @foreach($polling as $p)
            @php $suara = $p->options->sum('responses_count'); $akhir = $p->options->max('responses_max_created_at'); @endphp
            <article>
              <h3><a wire:navigate href="{{ route('polling.edit', $p->id) }}">{{ $p->title }}</a></h3>
              <p class="tnt-redup">@if($suara)<strong>{{ $angka($suara) }}</strong> suara · terakhir {{ \Carbon\Carbon::parse($akhir)->locale('id')->diffForHumans() }}@else Belum ada suara @endif @if($p->relationLoaded('tenant') && $p->tenant)<br>{{ $p->tenant->domain }}@endif</p>
              @include('cms::backend.polling.hasil')
            </article>
          @endforeach
        </div>
      </section>
    @endif

    <section class="tnt-kotak">
      <div class="dsb-kepala"><div class="dsb-nama dsb-w3"><i class="fa fa-clock-o" aria-hidden="true"></i><h2>{{ $saya->isAdmin() ? 'Konten terbaru' : 'Konten terbaru Anda' }}</h2></div></div>
      @if($latest->isEmpty())
        <div class="tnt-kosong"><p class="mb-0">Belum ada konten.</p></div>
      @else
        <ul class="dsb-baru">
          @foreach($latest as $row)
            @php
              $mod = get_module($row->type);
              $ubah = $mod && Route::has($row->type . '.edit') && ($saya->isAdmin() || !$saya->hasRole($row->type, 'update', true));
              $judul = trim(strip_tags((string) $row->title)) ?: 'Tanpa judul';
              $asal = array_filter([$mod->title ?? Str::headline($row->type), $row->relationLoaded('tenant') ? $row->tenant?->domain : null]);
            @endphp
            <li class="{{ $warna[$row->type] ?? '' }}">
              <span class="dsb-ikon"><i class="fa {{ $mod->icon ?? 'fa-file-text-o' }}" aria-hidden="true"></i></span>
              <div>
                @if($ubah)
                  <a wire:navigate class="judul" href="{{ route($row->type . '.edit', $row->id) }}">{{ $judul }}</a>
                @else
                  <span class="judul">{{ $judul }}</span>
                @endif
                <span class="tnt-redup">{{ implode(' · ', $asal) }}</span>
              </div>
              <span class="siapa tnt-redup"><i class="fa fa-user-o" aria-hidden="true"></i> {{ $row->user?->name ?? 'Tidak diketahui' }}</span>
              <span class="kapan tnt-redup" title="{{ $row->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}">{{ $row->created_at?->locale('id')->diffForHumans() ?? '–' }}</span>
              <span class="cap">
                @if($row->status === 'publish')
                  <span class="tnt-cap tnt-cap--active">Terbit</span>
                @else
                  <span class="tnt-cap {{ $row->status === 'draft' ? 'tnt-cap--suspended' : '' }}">{{ $row->status === 'draft' ? 'Draf' : Str::headline((string) $row->status) }}</span>
                @endif
              </span>
              @if($ubah)<i class="fa fa-chevron-right panah" aria-hidden="true"></i>@endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>

  @if(config('modules.multisite_enabled') && !is_main_domain())
    @include('cms::backend.tenants.notice-popup')
  @endif

  <script>
    /* Jam mengikuti zona waktu website, bukan zona perangkat. Jam perangkat yang meleset dikoreksi dengan jam server. */
    (function () {
      var jam = document.querySelector('[data-jam]'), tanggal = document.querySelector('[data-tanggal]');
      if (!jam) return;
      var selisih = Number(jam.dataset.kini) - Date.now(), zona = jam.dataset.zona, lama = '';
      if (Math.abs(selisih) < 5000) selisih = 0;
      var waktu = new Intl.DateTimeFormat('en-GB', { timeZone: zona, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
      var hari = new Intl.DateTimeFormat('id-ID', { timeZone: zona, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      var detak = function () {
        var kini = new Date(Date.now() + selisih), teks = waktu.format(kini);
        if (teks === lama) return;
        lama = teks;
        jam.querySelector('b').textContent = teks.slice(0, 5);
        jam.querySelector('time span').textContent = teks.slice(5);
        tanggal.textContent = hari.format(kini);
      };
      detak();
      setInterval(detak, 250);
    })();
  </script>
  @if(config('modules.multisite_enabled') && is_main_domain() && auth()->user()->isAdmin())
  <script>
    (function () {
      var w = document.getElementById('kondisi-platform');
      if (!w || w.dataset.siap) return;
      w.dataset.siap = '1';
      var pilih = function (nama) {
        if (!w.querySelector('[data-tab="' + nama + '"]')) return;
        w.querySelectorAll('[role=tab]').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === nama); });
        w.querySelectorAll('[role=tabpanel]').forEach(function (p) { p.hidden = p.dataset.panel !== nama; });
      };
      var muat = function (segar) {
        var kini = w.querySelector('[role=tab][aria-selected=true]');
        w.classList.add('dsb-redup');
        fetch(w.dataset.url + (segar ? '?segar=1' : ''), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) {
          if (!r.ok || r.redirected) throw r;
          return r.text();
        }).then(function (html) { w.innerHTML = html; if (kini) pilih(kini.dataset.tab); }).catch(function () {
          w.innerHTML = '<div class="dsb-muat"><div class="text-center"><p>Kondisi platform gagal dimuat.</p><button type="button" class="tnt-tombol" data-segar>Coba lagi</button></div></div>';
        }).then(function () { w.classList.remove('dsb-redup'); });
      };
      w.addEventListener('click', function (e) {
        if (e.target.closest('[data-segar]')) return muat(true);
        var blokir = e.target.closest('[data-blokir]');
        if (blokir) return konfirmasi({ title: 'Blokir ' + blokir.dataset.blokir + '?', text: blokir.dataset.teks, confirmButtonText: 'Ya, blokir' }, function (ya) {
          if (!ya) return;
          blokir.disabled = true;
          fetch(blokir.dataset.url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ ip: blokir.dataset.blokir, alasan: blokir.dataset.alasan }) }).then(function (r) {
            return r.json().then(function (j) { if (!r.ok) throw j; kabari(j.message); muat(false); });
          }).catch(function (j) { blokir.disabled = false; kabari((j && j.message) || 'IP gagal diblokir. Coba lagi.', 'danger'); });
        });
        var tab = e.target.closest('[role=tab]');
        if (tab) pilih(tab.dataset.tab);
      });
      muat(false);
    })();
  </script>
  @endif
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var wadah = document.getElementById('visitor-analytics-container');
      if (!wadah || wadah.dataset.siap) return;
      wadah.dataset.siap = '1';
      var urutan = 0;
      // Saringan tersimpan di alamat, jadi tetap sama saat halaman dimuat ulang
      var muat = function (saring) {
        var ke = ++urutan;
        wadah.classList.add('dsb-redup');
        $.ajax({ url: '{{ route('visitor.data') }}', data: saring, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).done(function (html) {
          if (ke === urutan) $(wadah).html(html);
        }).fail(function () {
          if (ke !== urutan) return;
          wadah.innerHTML = '<div class="dsb-muat"><div class="text-center"><p>Statistik pengunjung gagal dimuat.</p><button type="button" class="tnt-tombol" data-muat>Coba lagi</button></div></div>';
        }).always(function () { if (ke === urutan) wadah.classList.remove('dsb-redup'); });
      };
      var kini = function () { return location.search.replace(/^\?/, ''); };
      wadah.addEventListener('change', function (e) {
        var form = e.target.closest('#visitor-filter-form');
        if (!form || e.target.matches('[data-cari-situs]')) return;
        var saring = $(form).serialize();
        history.replaceState(history.state, '', location.pathname + '?' + saring);
        muat(saring);
      });
      wadah.addEventListener('submit', function (e) { e.preventDefault(); });

      // Pencarian website: ketik sebagian domainnya, lalu pilih dengan klik atau Enter
      var situs = function (e) { return e.target.matches && e.target.matches('[data-cari-situs]') ? e.target : null; };
      var daftarSitus = function (i) { return i.parentElement.querySelector('ul'); };
      var sorot = function (i, li) {
        daftarSitus(i).querySelectorAll('.sorot').forEach(function (x) { x.classList.remove('sorot'); });
        if (!li) return i.removeAttribute('aria-activedescendant');
        li.classList.add('sorot');
        li.scrollIntoView({ block: 'nearest' });
        i.setAttribute('aria-activedescendant', li.id);
      };
      var saringSitus = function (i, kata) {
        var ul = daftarSitus(i), ada = [];
        kata = kata.trim().toLowerCase().replace(/^https?:\/\//, '').replace(/\/.*$/, '');
        ul.querySelectorAll('[role=option]').forEach(function (li) {
          li.hidden = kata !== '' && (!li.dataset.nilai || li.dataset.nilai.toLowerCase().indexOf(kata) < 0);
          if (!li.hidden) ada.push(li);
        });
        ul.querySelector('[data-kosong]').hidden = ada.length > 0;
        ul.hidden = false;
        i.setAttribute('aria-expanded', 'true');
        sorot(i, kata === '' ? ul.querySelector('[aria-selected=true]') : ada[0]);
      };
      var tutupSitus = function (i) {
        daftarSitus(i).hidden = true;
        i.setAttribute('aria-expanded', 'false');
        i.removeAttribute('aria-activedescendant');
        i.value = i.dataset.semula;
      };
      var pilihSitus = function (i, li) {
        var isi = i.parentElement.querySelector('[name=domain]'), beda = isi.value !== li.dataset.nilai;
        i.dataset.semula = isi.value = li.dataset.nilai;
        tutupSitus(i);
        i.blur();
        if (beda) isi.dispatchEvent(new Event('change', { bubbles: true }));
      };
      wadah.addEventListener('focusin', function (e) { var i = situs(e); if (i && daftarSitus(i).hidden) { saringSitus(i, ''); i.select(); } });
      wadah.addEventListener('focusout', function (e) { var i = situs(e); if (i) tutupSitus(i); });
      wadah.addEventListener('input', function (e) { var i = situs(e); if (i) saringSitus(i, i.value); });
      wadah.addEventListener('mousedown', function (e) {
        var ul = e.target.closest('.dsb-situs ul');
        if (ul) return e.preventDefault(); // kotak pencarian tetap terpilih selagi daftarnya ditekan atau digulir
        var i = situs(e);
        if (i && document.activeElement === i && daftarSitus(i).hidden) saringSitus(i, '');
      });
      wadah.addEventListener('keydown', function (e) {
        var i = situs(e);
        if (!i || e.isComposing) return;
        var ul = daftarSitus(i), li = ul.querySelector('.sorot');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          if (ul.hidden) return saringSitus(i, '');
          var ada = Array.prototype.filter.call(ul.querySelectorAll('[role=option]'), function (x) { return !x.hidden; }), ke = ada.indexOf(li) + (e.key === 'ArrowDown' ? 1 : -1);
          if (ada.length) sorot(i, ada[(ke + ada.length) % ada.length]);
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (!ul.hidden && li && !li.hidden) pilihSitus(i, li);
        } else if (e.key === 'Escape' && !ul.hidden) {
          tutupSitus(i);
        }
      });
      wadah.addEventListener('click', function (e) {
        if (e.target.closest('[data-muat]')) return muat(kini());
        var li = e.target.closest('.dsb-situs li[role=option]');
        if (li) return pilihSitus(li.closest('.dsb-situs').querySelector('[data-cari-situs]'), li);
        var tab = e.target.closest('[role=tab], [data-buka]');
        if (!tab) return;
        var nama = tab.dataset.tab || tab.dataset.buka;
        wadah.querySelectorAll('[role=tab]').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === nama); });
        wadah.querySelectorAll('[role=tabpanel]').forEach(function (p) { p.hidden = p.dataset.panel !== nama; });
      });
      muat(kini());
    });
  </script>
@endsection
