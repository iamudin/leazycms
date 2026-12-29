@extends('cms::backend.layout.app', ['title' => 'Akses API'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $judul = $modul->pluck('judul', 'nama');
    $contoh = ($modul->firstWhere('buka', true) ?? $modul->first())?->nama ?? 'berita';
    $perintah = 'curl -H "Authorization: Bearer KUNCI_ANDA" ' . url($contoh . '/api');
@endphp
@push('styles')
<style>
    .dft-kepala--api { --dft-latar: #ece9fe; --dft-warna: #6d28d9; }
    .api-kotak { margin-bottom: 16px; }
    #api-kunci { margin-bottom: 0; border-bottom: 0; border-radius: 12px 12px 0 0; }
    #api-daftar-kunci { border-top-color: #eef2f6; border-radius: 0 0 12px 12px; }
    .api-kepala { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; padding: 16px; }
    .api-kepala h2, .api-lain h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .api { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto; gap: 8px 20px; align-items: center; padding: 14px 16px; border-top: 1px solid #eef2f6; }
    .api--modul { grid-template-columns: auto minmax(0, 1fr) auto; }
    .api > div { min-width: 0; } .api b { font-size: 15px; overflow-wrap: anywhere; }
    .api code, .api-kode { color: #475569; font: 13px ui-monospace, Menlo, Consolas, monospace; overflow-wrap: anywhere; background: none; padding: 0; }
    .api small { display: block; color: var(--tnt-redup); font-size: 13px; }
    .api-ikon { display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; background: #eef2f6; color: #475569; }
    .api-ikon--buka { background: #e7f6ec; color: #15803d; }
    .api .tnt-aksi { flex-wrap: nowrap; justify-content: flex-end; gap: 10px; }
    .api .pos-saklar { min-height: 38px; } .api .pos-saklar b { min-width: 46px; font-size: 13px; }
    .api-form { padding: 20px 16px; border-top: 1px solid var(--tnt-garis); background: #f8fafc; }
    .usr [hidden] { display: none !important; }
    .api-form h3 { margin: 0 0 16px; font-size: 16px; font-weight: 700; }
    .api-form .tnt-pilih { background: #fff; }
    .api-baru { margin: 0 16px 16px; padding: 16px; border: 1px solid #b7dfc4; border-radius: 10px; background: #f0faf3; }
    .api-baru .tnt-gabung { margin-top: 10px; }
    .api-baru input { font-family: ui-monospace, Menlo, Consolas, monospace; }
    .api-lain { padding: 20px 16px; } .api-lain summary { font-size: 17px; font-weight: 700; cursor: pointer; }
    .api-lain[open] summary { margin-bottom: 14px; }
    .api-kode { display: block; margin: 0 0 10px; padding: 12px 14px; border-radius: 8px; background: #0f172a; color: #e2e8f0; }
    .api-lain dl { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px 18px; margin: 18px 0 0; } .api-lain dt { font: 600 13px/1.6 ui-monospace, Menlo, Consolas, monospace; } .api-lain dd { margin: 0; color: #475569; }
    @media (max-width: 767px) { .api { grid-template-columns: minmax(0, 1fr); } .api--modul { grid-template-columns: auto minmax(0, 1fr); } .api--modul .tnt-aksi { grid-column: 1 / -1; } .api .tnt-aksi { justify-content: space-between; } .api-lain dl { grid-template-columns: minmax(0, 1fr); gap: 2px; } .api-lain dd { margin-bottom: 10px; } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('api-akses.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--api"><i class="fa fa-code" aria-hidden="true"></i><div><h1>Akses API</h1><div class="tnt-redup">Izinkan aplikasi atau website lain mengambil isi website ini</div></div></div>
    </div>

    <section class="tnt-kotak api-kotak" id="api-kunci">
        <div class="api-kepala">
            <div><h2>Kunci akses</h2><span class="tnt-redup">Buat satu kunci untuk tiap aplikasi, supaya bisa dimatikan sendiri-sendiri</span></div>
            <button type="button" class="tnt-tombol tnt-tombol--utama" data-form aria-expanded="false"><i class="fa fa-plus" aria-hidden="true"></i> Buat kunci</button>
        </div>
        <div class="api-baru" role="status" tabindex="-1" hidden>
            <b>Salin kunci ini sekarang.</b> Demi keamanan, kunci utuh hanya tampil sekali.
            <div class="tnt-gabung"><input type="text" class="tnt-isian" readonly aria-label="Kunci baru"><button type="button" class="tnt-tombol" data-salin=""><i class="fa fa-copy" style="color:#2563eb" aria-hidden="true"></i> Salin</button></div>
        </div>
        <form class="api-form" action="{{ route('api-akses.kunci') }}" method="post" data-kirim novalidate hidden>
            @csrf
            <h3>Buat kunci</h3>
            <input type="hidden" name="id">
            <div class="tnt-dua">
                <div class="tnt-kolom"><label for="api-nama">Dipakai untuk</label><input type="text" class="tnt-isian" id="api-nama" name="nama" maxlength="60" placeholder="Contoh: Aplikasi Android" autocomplete="off"></div>
                <div class="tnt-kolom"><label for="api-ip">Hanya dari alamat IP <span class="tnt-redup">(boleh kosong)</span></label><input type="text" class="tnt-isian" id="api-ip" name="ip" maxlength="500" placeholder="203.0.113.10" autocomplete="off" spellcheck="false"><p class="tnt-redup">Isi bila dipakai dari server beralamat tetap. Pisahkan dengan koma.</p></div>
            </div>
            <div class="tnt-kolom"><span class="tnt-label">Boleh mengambil</span>
                <div class="tnt-pilihan tnt-pilihan--dua">
                    <label class="tnt-pilih"><input type="radio" name="cakupan" value="semua" checked><span><b>Semua data yang dibuka</b><span class="tnt-redup">Sesuai daftar di bawah</span></span></label>
                    <label class="tnt-pilih"><input type="radio" name="cakupan" value="pilihan"><span><b>Data tertentu saja</b><span class="tnt-redup">Pilih sendiri</span></span></label>
                </div>
            </div>
            <div class="tnt-kolom" data-modul hidden><div class="tnt-pilihan">
                @foreach($modul as $m)<label class="tnt-pilih"><input type="checkbox" name="modul[]" value="{{ $m->nama }}"><span><b>{{ $m->judul }}</b>@if(!$m->buka)<span class="tnt-redup">Sedang ditutup</span>@endif</span></label>@endforeach
            </div></div>
            <div class="tnt-aksi"><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> <span>Buat kunci</span></button><button type="button" class="tnt-tombol" data-tutup>Batal</button></div>
        </form>
    </section>

    <div id="daftar">
        <section class="tnt-kotak api-kotak" id="api-daftar-kunci">
            @forelse($kunci as $k)
                @php $terakhir = isset($pakai[$k['id']]) ? \Illuminate\Support\Carbon::parse($pakai[$k['id']])->locale('id')->diffForHumans() : null; @endphp
                <article class="api" @if($loop->first) style="border-top:0" @endif>
                    <div><b>{{ $k['nama'] }}</b><small><code>{{ $k['awal'] }}••••••</code> · {{ $terakhir ? 'terakhir dipakai ' . $terakhir : 'belum pernah dipakai' }}</small></div>
                    <div><small>{{ $k['modul'] ? 'Hanya ' . collect($k['modul'])->map(fn ($n) => $judul[$n] ?? $n)->join(', ', ' dan ') : 'Semua data yang dibuka' }}</small>@if($k['ip'])<small>Dari IP {{ implode(', ', $k['ip']) }}</small>@endif</div>
                    <div class="tnt-aksi">
                        <label class="pos-saklar"><input type="checkbox" data-id="k:{{ $k['id'] }}" @checked(!empty($k['aktif'])) aria-label="Kunci {{ $k['nama'] }} aktif"><span aria-hidden="true"></span><b>{{ !empty($k['aktif']) ? 'Aktif' : 'Mati' }}</b></label>
                        <span>
                            <button type="button" class="tnt-tombol tnt-tombol--ikon" data-ubah="{{ json_encode(\Illuminate\Support\Arr::only($k, ['id', 'nama', 'modul', 'ip'])) }}" title="Ubah" aria-label="Ubah kunci {{ $k['nama'] }}"><i class="fa fa-pencil" style="color:#2563eb" aria-hidden="true"></i></button>
                            <button type="button" class="tnt-tombol tnt-tombol--ikon" data-aksi="hapus" data-id="k:{{ $k['id'] }}" data-tanya="Hapus kunci ini?" data-teks="Aplikasi yang memakainya langsung tidak bisa mengambil data lagi." title="Hapus" aria-label="Hapus kunci {{ $k['nama'] }}"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i></button>
                        </span>
                    </div>
                </article>
            @empty
                <div class="tnt-kosong" style="padding:28px 16px"><p class="m-0">{{ $ipBebas !== '' ? $utama ? 'Belum ada kunci. Saat ini API hanya bisa dibuka dari alamat IP yang diizinkan.' : 'Belum ada kunci. Saat ini hanya pengelola platform yang bisa mengambil data lewat API.' : 'Belum ada kunci, jadi API website ini tertutup.' }}</p></div>
            @endforelse
        </section>

        <section class="tnt-kotak api-kotak">
            <div class="api-kepala"><div><h2>Data yang dibuka</h2><span class="tnt-redup">Hanya isi yang sudah terbit yang dikirim</span></div></div>
            @forelse($modul as $m)
                <article class="api api--modul">
                    <span class="api-ikon {{ $m->buka ? 'api-ikon--buka' : '' }}"><i class="fa {{ $m->ikon }}" aria-hidden="true"></i></span>
                    <div><b>{{ $m->judul }}</b><small><code>{{ url($m->nama . '/api') }}</code></small><small>{{ count($m->kolom) }} data di daftar, {{ count($m->detail) }} di detail, {{ $m->jumlah }} data per halaman{{ $m->diatur ? '' : ' (bawaan)' }}</small></div>
                    <div class="tnt-aksi">
                        <label class="pos-saklar"><input type="checkbox" data-id="m:{{ $m->nama }}" @checked($m->buka) aria-label="Buka {{ $m->judul }} lewat API"><span aria-hidden="true"></span><b>{{ $m->buka ? 'Dibuka' : 'Ditutup' }}</b></label>
                        <a wire:navigate href="{{ route('api-akses.modul', $m->nama) }}" class="tnt-tombol"><i class="fa fa-sliders" style="color:#6d28d9" aria-hidden="true"></i> Atur data</a>
                    </div>
                </article>
            @empty
                <div class="tnt-kosong"><p class="m-0">Website ini belum punya menu isi yang bisa dibuka.</p></div>
            @endforelse
        </section>
    </div>

    @if($utama)
        <section class="tnt-kotak api-kotak api-lain">
            <h2>Alamat IP tanpa kunci</h2>
            <form action="{{ route('api-akses.ip') }}" method="post" data-kirim data-ip novalidate class="m-0">
                @csrf
                <div class="tnt-kolom mt-2 mb-0"><label for="api-bebas" class="sr-only">Alamat IP tanpa kunci</label>
                    <div class="tnt-gabung"><input type="text" class="tnt-isian" id="api-bebas" name="allow_ip" value="{{ $ipBebas }}" maxlength="1000" placeholder="203.0.113.10, 203.0.113.11" autocomplete="off" spellcheck="false"><button type="submit" class="tnt-tombol">Simpan</button></div>
                    <p class="tnt-redup">Cara lama yang masih berlaku: alamat ini bisa mengambil semua data yang dibuka{{ config('modules.multisite_enabled') ? ' di semua website' : '' }} tanpa kunci. Kosongkan bila semua aplikasi sudah memakai kunci.</p></div>
            </form>
        </section>
    @endif

    <details class="tnt-kotak api-kotak api-lain">
        <summary>Cara memakai</summary>
        <p class="tnt-redup">Berikan ini kepada pembuat aplikasinya. Jangan menaruh kunci di kode yang bisa dibaca pengunjung, misalnya JavaScript di halaman website.</p>
        <code class="api-kode">{{ $perintah }}</code>
        <button type="button" class="tnt-tombol" data-salin="{{ $perintah }}"><i class="fa fa-copy" aria-hidden="true"></i> Salin contoh</button>
        <dl>
            <dt>/{{ $contoh }}/api/12</dt><dd>Satu data, memakai nomor ID atau nama di alamatnya</dd>
            <dt>?page=2</dt><dd>Halaman berikutnya</dd>
            <dt>?limit=50</dt><dd>Jumlah per halaman, paling banyak {{ \Leazycms\Web\Support\ApiAccess::MAKS_JUMLAH }}</dd>
            <dt>?category=umum</dt><dd>Hanya satu kategori</dd>
            <dt>?q=kata</dt><dd>Cari di judul</dd>
        </dl>
        <p class="tnt-redup mt-3 mb-0">Batasnya {{ \Leazycms\Web\Support\ApiAccess::BATAS }} permintaan per menit untuk tiap kunci.</p>
    </details>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft'), kotak = document.getElementById('api-kunci');
    if (!akar || !kotak || akar.dataset.siapApi) return;
    akar.dataset.siapApi = '1';
    var form = kotak.querySelector('form'), tombol = kotak.querySelector('[data-form]'), baru = kotak.querySelector('.api-baru'), pilihan = form.querySelector('[data-modul]');
    var cakupan = function () { pilihan.hidden = form.elements.cakupan.value !== 'pilihan'; };
    var buka = function (ya, k) {
        form.hidden = !ya;
        tombol.setAttribute('aria-expanded', ya);
        if (!ya) return;
        form.reset();
        form.querySelectorAll('.usr-salah').forEach(function (p) { p.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
        form.elements.id.value = k ? k.id : '';
        form.elements.nama.value = k ? k.nama : '';
        form.elements.ip.value = k ? k.ip.join(', ') : '';
        form.elements.cakupan.value = k && k.modul.length ? 'pilihan' : 'semua';
        form.querySelectorAll('[name="modul[]"]').forEach(function (c) { c.checked = !!k && k.modul.indexOf(c.value) > -1; });
        form.querySelector('h3').textContent = k ? 'Ubah kunci' : 'Buat kunci';
        form.querySelector('[type=submit] span').textContent = k ? 'Simpan' : 'Buat kunci';
        cakupan();
        baru.hidden = true;
        form.elements.nama.focus();
        form.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };
    tombol.addEventListener('click', function () { buka(form.hidden || !!form.elements.id.value); });
    form.querySelector('[data-tutup]').addEventListener('click', function () { buka(false); });
    form.querySelectorAll('[name=cakupan]').forEach(function (r) { r.addEventListener('change', cakupan); });
    $(akar).on('click', '[data-ubah]', function () { buka(true, JSON.parse(this.dataset.ubah)); });
    form.addEventListener('tersimpan', function (e) {
        buka(false);
        if (e.detail.kunci) {
            baru.querySelector('input').value = e.detail.kunci;
            baru.querySelector('[data-salin]').dataset.salin = e.detail.kunci;
            baru.hidden = false;
            baru.querySelector('input').select();
        }
        akar.muat();
    });
    var ip = akar.querySelector('form[data-ip]');
    if (ip) ip.addEventListener('tersimpan', function () { akar.muat(); });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
