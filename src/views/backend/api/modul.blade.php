@extends('cms::backend.layout.app', ['title' => 'API ' . $modul->title])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@php $alamat = url($modul->name . '/api'); @endphp
@push('styles')
<style>
    .apm-kepala > i { background: #ece9fe !important; color: #6d28d9 !important; }
    .apm-atur { display: grid; grid-template-columns: minmax(0, 1fr) clamp(300px, 34vw, 480px); gap: 16px; align-items: start; }
    .apm-atur > * { min-width: 0; }
    .apm-atas { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; margin-bottom: 6px; }
    .usr-bagian .apm-atas h2 { margin: 0; }
    .apm-grup { margin: 20px 0 6px; color: var(--tnt-redup); font-size: 13px; font-weight: 700; }
    .apm-baris { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 14px; align-items: center; padding: 7px 0; border-top: 1px solid #eef2f6; }
    .apm-baris label { display: flex; gap: 10px; align-items: center; min-height: 36px; margin: 0; font-size: 14px; font-weight: 600; cursor: pointer; overflow-wrap: anywhere; }
    .apm-baris input[type=checkbox] { flex: none; width: 17px; height: 17px; accent-color: var(--tnt-utama); }
    .apm-baris .tnt-isian { min-height: 36px; padding: 6px 10px; font: 13px ui-monospace, Menlo, Consolas, monospace; }
    .apm-baris .tnt-isian:disabled { border-color: transparent; background: transparent; color: #94a3b8; }
    .apm-contoh { position: sticky; top: 70px; overflow: hidden; }
    .apm-contoh > div { display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 14px 16px; }
    .apm-contoh h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .apm-contoh code { display: block; padding: 0 16px 14px; background: none; color: #475569; font: 13px ui-monospace, Menlo, Consolas, monospace; overflow-wrap: anywhere; }
    .apm-contoh pre { max-height: calc(100vh - 270px); min-height: 220px; margin: 0; padding: 16px; overflow: auto; background: #0f172a; color: #e2e8f0; font: 13px/1.6 ui-monospace, Menlo, Consolas, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
    .apm .tnt-simpan { border: 1px solid var(--tnt-garis); border-radius: 12px; }
    @media (max-width: 1199px) { .apm-atur { grid-template-columns: minmax(0, 1fr); } .apm-contoh { position: static; } .apm-contoh pre { max-height: 420px; } }
    @media (max-width: 575px) { .apm-baris { gap: 8px; } }
</style>
@endpush
<div class="tnt pos usr apm">
    <div class="tnt-atas">
        <div class="pos-kepala apm-kepala"><a wire:navigate href="{{ route('api-akses') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke Akses API" aria-label="Kembali ke Akses API"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa {{ $modul->icon }}" aria-hidden="true"></i><div><h1>{{ $modul->title }}</h1><div class="tnt-redup">Pilih data yang dikirim lewat API</div></div></div>
    </div>
    @if(!$setelan['buka'])<div class="tnt-kotak" style="padding:14px 16px;margin-bottom:16px"><i class="fa fa-lock" style="color:#b45309" aria-hidden="true"></i> &nbsp;{{ $modul->title }} sedang ditutup dari API. Pengaturan ini berlaku setelah dibuka di halaman Akses API.</div>@endif
    <form method="post" action="{{ route('api-akses.modul.simpan', $modul->name) }}" data-kirim novalidate id="apm-form">
        @csrf
        <div class="apm-atur">
            <section class="tnt-kotak usr-bagian">
                <div class="apm-atas"><h2>Data yang dikirim</h2><div class="tnt-aksi"><button type="button" class="tnt-tautan" data-setel="semua">Pilih semua</button><button type="button" class="tnt-tautan" data-setel="awal">Kembalikan bawaan</button></div></div>
                <p class="tnt-redup">Centang yang boleh keluar. Nama kunci di kanan bisa diganti sesuai kebutuhan aplikasi; titik berarti bertingkat.</p>
                @foreach(collect($katalog)->groupBy('grup', true) as $grup => $isian)
                    <div class="apm-grup">{{ $grup }}</div>
                    @foreach($isian as $id => $i)
                        @php $aktif = isset($setelan['kolom'][$id]); @endphp
                        <div class="apm-baris" data-isian="{{ $id }}" data-awal="{{ $i['awal'] ? 1 : 0 }}" data-kunci="{{ $i['kunci'] }}">
                            <label><input type="checkbox" name="pakai[]" value="{{ $id }}" @checked($aktif)><span>{{ $i['label'] }}@if($i['pribadi']) <span class="tnt-cap tnt-cap--suspended">Data pribadi</span>@endif</span></label>
                            <input type="text" class="tnt-isian" name="nama[{{ $id }}]" value="{{ $setelan['kolom'][$id] ?? $i['kunci'] }}" maxlength="190" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="Nama kunci untuk {{ $i['label'] }}" @disabled(!$aktif)>
                        </div>
                    @endforeach
                @endforeach
                <div class="tnt-kolom mt-4 mb-0" style="max-width:260px"><label for="apm-jumlah">Data per halaman</label><input type="number" class="tnt-isian" id="apm-jumlah" name="jumlah" min="1" max="{{ \Leazycms\Web\Support\ApiAccess::MAKS_JUMLAH }}" value="{{ $setelan['jumlah'] }}"></div>
            </section>
            <aside class="tnt-kotak apm-contoh">
                <div><h2>Contoh hasil</h2><button type="button" class="tnt-tombol" data-salin="{{ $alamat }}"><i class="fa fa-link" style="color:#2563eb" aria-hidden="true"></i> Salin alamat</button></div>
                <code>{{ $alamat }}</code>
                @if(!$contoh)<p class="tnt-redup" style="padding:0 16px 14px;margin:0">Belum ada isi yang terbit, jadi nilainya masih kosong.</p>@endif
                <pre tabindex="0" aria-label="Contoh hasil"></pre>
            </aside>
        </div>
        <div class="tnt-simpan mt-3"><a wire:navigate href="{{ route('api-akses') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('apm-form');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = '1';
    var contoh = @json((object) ($contoh ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), hasil = form.querySelector('pre');
    var baris = [].slice.call(form.querySelectorAll('.apm-baris'));
    // Bentuknya sama dengan yang dikirim server: titik pada nama kunci menjadi tingkat
    var gambar = function () {
        var o = {};
        baris.forEach(function (b) {
            var c = b.querySelector('[type=checkbox]'), n = b.querySelector('[type=text]');
            n.disabled = !c.checked;
            if (!c.checked) return;
            var jalan = (n.value.trim() || b.dataset.kunci).split('.'), kini = o, akhir = jalan.pop();
            jalan.forEach(function (j) { if (!kini[j] || typeof kini[j] !== 'object') kini[j] = {}; kini = kini[j]; });
            var v = contoh[b.dataset.isian];
            kini[akhir] = v === undefined ? null : v;
        });
        hasil.textContent = JSON.stringify(o, null, 2);
    };
    form.addEventListener('input', gambar);
    form.addEventListener('change', gambar);
    form.querySelectorAll('[data-setel]').forEach(function (t) {
        t.addEventListener('click', function () {
            var awal = this.dataset.setel === 'awal';
            baris.forEach(function (b) {
                // "Pilih semua" tidak ikut membuka data pribadi; itu harus dicentang sendiri
                b.querySelector('[type=checkbox]').checked = awal ? b.dataset.awal === '1' : (!b.querySelector('.tnt-cap') || b.querySelector('[type=checkbox]').checked);
                if (awal) b.querySelector('[type=text]').value = b.dataset.kunci;
            });
            gambar();
        });
    });
    form.querySelector('[data-salin]').addEventListener('click', function () {
        var teks = this.dataset.salin, manual = function () { var t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); };
        (navigator.clipboard ? navigator.clipboard.writeText(teks).catch(manual) : Promise.resolve(manual())).then(function () { notif('Sudah disalin.', 'success'); });
    });
    gambar();
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
