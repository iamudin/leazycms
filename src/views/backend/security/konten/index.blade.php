@extends('cms::backend.layout.app', ['title' => 'Pemeriksaan Konten'])
@section('content')
@include('cms::backend.layout.daftar')
@if(!$siap)
<div class="tnt pos usr dft"><div class="tnt-kotak"><div class="tnt-kosong"><i class="fa fa-database dft-kosong-ikon" aria-hidden="true"></i><p><b>Pemeriksaan Konten belum aktif</b></p><p class="m-0">Pembaruan database CMS belum dijalankan. Setelah itu halaman ini langsung bisa dipakai.</p></div></div></div>
@else
@php
    $status = $saring['status'];
    $alamat = fn (string $s) => route('konten', array_filter(['status' => $s, 'cari' => $saring['cari']], fn ($v) => $v !== ''));
    $tab = [
        '' => ['Menunggu', 'fa-hourglass-half', '#b45309', 'Ditahan sebagai draf sampai Anda memutuskan. Belum tampil di website', 'Tidak ada konten yang menunggu.'],
        'temuan' => ['Temuan', 'fa-search', '#7c3aed', 'Sudah tampil di website dan ditemukan saat pemindaian', 'Tidak ada temuan. Klik "Pindai konten lama" untuk memeriksa yang sudah terbit.'],
        'dicegah' => ['Dicegah', 'fa-ban', '#b42318', 'Perubahan yang ditolak karena jelas mengarah ke situs judi. Izinkan hanya bila keliru', 'Belum ada yang dicegah.'],
        'riwayat' => ['Riwayat', 'fa-history', '#475569', 'Yang sudah Anda putuskan', 'Belum ada keputusan.'],
    ];
    // [aksi setuju, aksi tolak]: tulisan tombol, pertanyaan, penjelasan
    $tombol = [
        'menunggu' => [['Terbitkan', 'fa-check', 'Terbitkan :n konten?', 'Langsung tampil di website.', 'Ya, terbitkan'], ['Tolak', 'fa-times', 'Tolak :n konten?', 'Tetap menjadi draf, dan penulisnya diberi tahu.', 'Ya, tolak']],
        'temuan' => [['Biarkan tampil', 'fa-check', 'Biarkan :n konten tetap tampil?', 'Tidak akan muncul lagi di temuan selama ciri yang ditemukan tidak bertambah.', 'Ya, biarkan'], ['Sembunyikan', 'fa-eye-slash', 'Sembunyikan :n konten?', 'Dijadikan draf dan hilang dari website. Halaman lain tidak terpengaruh.', 'Ya, sembunyikan']],
        'dicegah' => [['Izinkan', 'fa-check', 'Izinkan :n konten?', 'Penulisnya bisa menyimpan ulang perubahan itu.', 'Ya, izinkan'], ['Tetap larang', 'fa-times', 'Tetap larang :n konten?', 'Dipindahkan ke riwayat.', 'Ya, larang']],
        'disetujui' => [null, ['Sembunyikan', 'fa-eye-slash', 'Cabut izin :n konten?', 'Dijadikan draf dan hilang dari website.', 'Ya, sembunyikan']],
        'ditolak' => [['Terbitkan', 'fa-check', 'Terbitkan :n konten?', 'Langsung tampil di website.', 'Ya, terbitkan'], null],
    ];
    $capKeadaan = ['disetujui' => ['Disetujui', 'active'], 'ditolak' => ['Ditolak', 'inactive']];
    $massal = $tombol[$status ?: 'menunggu'] ?? null;
@endphp
@push('styles')
<style>
    .dft-kepala--konten { --dft-latar: #fdf0d5; --dft-warna: #b45309; }
    .kon-info { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; padding: 14px 18px; margin-bottom: 16px; }
    .kon-info > i { font-size: 20px; } .kon-info > div { flex: 1 1 260px; }
    .kon-aturan { padding: 20px; margin-bottom: 16px; } .kon-aturan[hidden], .kon-pindai[hidden] { display: none; } .kon-aturan h2 { margin: 0 0 6px; font-size: 17px; font-weight: 700; }
    .kon-aturan form { margin: 0; } .kon-aturan .pos-saklar { padding: 14px 0; border-top: 1px solid #eef2f6; }
    .kon-aturan .set-saklar { display: flex; gap: 18px; align-items: center; justify-content: space-between; white-space: normal; } .kon-aturan .set-saklar .set-teks { flex: 1; min-width: 0; width: auto; height: auto; border-radius: 0; background: none; } .kon-aturan .set-saklar .set-teks::after { content: none; }
    .kon-aturan .set-teks b, .kon-aturan .set-teks small { display: block; } .kon-aturan .set-teks b { font-size: 14px; }
    .kon-aturan .kon-dua { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding-top: 16px; border-top: 1px solid #eef2f6; }
    .kon-pindai { padding: 14px 18px; margin-bottom: 16px; } .kon-pindai progress { display: block; width: 100%; height: 8px; margin-top: 8px; accent-color: var(--tnt-utama); }
    .kon { display: grid; grid-template-columns: auto auto minmax(0, 1fr) auto; gap: 6px 14px; align-items: start; padding: 16px; border-top: 1px solid #eef2f6; }
    .kon > .dft-pilih { margin-top: 12px; }
    .kon-ikon { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: #fdf0d5; color: #b45309; font-size: 17px; }
    .kon b.kon-judul { font-size: 15px; overflow-wrap: anywhere; }
    .kon small { display: block; margin-top: 2px; color: var(--tnt-redup); font-size: 13px; }
    .kon-sebab { display: flex; flex-wrap: wrap; gap: 6px; margin: 10px 0 0; padding: 0; list-style: none; }
    .kon-sebab li { padding: 4px 10px; border-radius: 8px; background: #fdf0d5; color: #7a4a00; font-size: 13px; overflow-wrap: anywhere; } .kon-sebab li.tolak { background: #fdebe9; color: #a92019; }
    .kon-isi { margin: 10px 0 0; color: #475569; font-size: 13px; overflow-wrap: anywhere; }
    .kon-isi img { display: block; max-width: 260px; max-height: 110px; margin-bottom: 6px; border-radius: 8px; border: 1px solid #e2e8f0; object-fit: cover; }
    .kon .tnt-aksi { flex-wrap: wrap; justify-content: flex-end; max-width: 330px; }
    @media (max-width: 991px) { .kon { grid-template-columns: auto minmax(0, 1fr); } .kon-ikon { display: none; } .kon > div { grid-column: 2; } .kon .tnt-aksi { justify-content: flex-start; margin-top: 10px; } .kon-aturan .kon-dua { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('konten.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--konten"><i class="fa fa-shield" aria-hidden="true"></i><div><h1>Pemeriksaan Konten</h1><div class="tnt-redup">Tulisan, banner, dan menu yang tampak mempromosikan judi atau barang ilegal{{ $multi ? ', dari semua website' : '' }}</div></div></div>
        <div class="tnt-aksi">
            <button type="button" class="tnt-tombol" id="kon-atur" aria-expanded="false" aria-controls="kon-aturan"><i class="fa fa-sliders" aria-hidden="true"></i> Aturan</button>
            <button type="button" class="tnt-tombol tnt-tombol--utama" id="kon-pindai-mulai" data-url="{{ route('konten.pindai') }}"><i class="fa fa-search" aria-hidden="true"></i> Pindai konten lama</button>
        </div>
    </div>
    @include('cms::backend.layout.error')
    @unless($opsi['periksa'])
        <div class="tnt-kotak kon-info"><i class="fa fa-exclamation-triangle" style="color:#b45309" aria-hidden="true"></i><div><b>Pemeriksaan sedang mati</b><div class="tnt-redup">Konten apa pun bisa langsung terbit. Nyalakan lagi lewat tombol Aturan.</div></div></div>
    @endunless
    <section class="tnt-kotak kon-aturan" id="kon-aturan" hidden>
        <h2>Aturan pemeriksaan</h2>
        <form action="{{ route('konten.aturan') }}" method="post" data-kirim novalidate>
            @csrf
            <label class="set-saklar pos-saklar"><span class="set-teks"><b>Periksa konten sebelum terbit</b><small class="tnt-redup">Yang mencurigakan ditahan sebagai draf. Tautan yang jelas ke situs judi langsung ditolak.</small></span><input type="checkbox" name="konten_periksa" value="1" @checked($opsi['periksa'])><span class="set-geser" aria-hidden="true"></span></label>
            <label class="set-saklar pos-saklar"><span class="set-teks"><b>Banner dan pengalihan ke situs luar yang baru harus disetujui dulu</b><small class="tnt-redup">Berguna untuk situs judi yang memakai nama biasa atau hanya menulisnya di dalam gambar. Situs yang sudah pernah dipakai tidak ditanyakan lagi.</small></span><input type="checkbox" name="konten_tautan_baru" value="1" @checked($opsi['tautan_baru'])><span class="set-geser" aria-hidden="true"></span></label>
            <div class="kon-dua">
                <div class="tnt-kolom"><label for="kon-situs">Situs yang selalu diizinkan</label><textarea class="tnt-isian" id="kon-situs" name="konten_situs_aman" rows="4" placeholder="contoh.com" spellcheck="false">{{ implode("\n", $opsi['situs']) }}</textarea><p class="tnt-redup">Satu alamat per baris.</p></div>
                <div class="tnt-kolom"><label for="kon-kata">Kata yang selalu ditahan</label><textarea class="tnt-isian" id="kon-kata" name="konten_kata" rows="4" placeholder="kosmetik merkuri">{{ implode("\n", $opsi['kata']) }}</textarea><p class="tnt-redup">Satu kata atau kalimat per baris. Kata promosi judi dan barang ilegal sudah dikenali dari bawaan.</p></div>
            </div>
            <button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> Simpan aturan</button>
        </form>
    </section>
    <div class="tnt-kotak kon-pindai" id="kon-pindai" role="status" aria-live="polite" hidden><span></span><progress max="100" value="0"></progress></div>
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('konten') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari judul{{ $multi ? ', website,' : '' }} atau situs tujuan" aria-label="Cari konten" autocomplete="off"></div>
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut keadaan">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud])<a data-muat href="{{ $alamat($kunci) }}" class="{{ $status === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $jumlah[$kunci] }}</b></a>@endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$status][3] }}.</p>
            @if($daftar->isEmpty())
                <div class="tnt-kosong"><i class="fa fa-check-circle dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '')<p>Tidak ada konten yang cocok.</p><a data-muat data-bersihkan href="{{ $status === '' ? route('konten') : route('konten', ['status' => $status]) }}" class="tnt-tombol">Hapus pencarian</a>
                    @else<p class="m-0">{{ $tab[$status][4] }}</p>@endif
                </div>
            @else
                @if($massal)
                    <label class="dft-semua" style="padding-top:12px"><input type="checkbox" class="dft-pilih" data-pilih-semua> Pilih semua di halaman ini</label>
                    <div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih"><b></b>
                        @foreach(['setujui', 'tolak'] as $i => $aksi)<button type="button" class="tnt-tombol" data-aksi="{{ $aksi }}" data-tanya="{{ $massal[$i][2] }}" data-teks="{{ $massal[$i][3] }}" data-ya="{{ $massal[$i][4] }}"><i class="fa {{ $massal[$i][1] }}" style="color:{{ $i ? '#b42318' : '#15803d' }}" aria-hidden="true"></i> {{ $massal[$i][0] }}</button>@endforeach
                    </div>
                @endif
                @foreach($daftar as $r)
                    @php $p = $r->post; $judul = trim(strip_tags((string) $p->title)) ?: 'Tanpa judul'; $waktu = \Illuminate\Support\Carbon::parse($status === 'riwayat' && $r->diputus_at ? $r->diputus_at : $r->updated_at); @endphp
                    <article class="kon dft-baris" data-baris>
                        @if($massal)<input type="checkbox" class="dft-pilih" value="{{ $r->nilai }}" aria-label="Pilih {{ $judul }}">@else<span></span>@endif
                        <span class="kon-ikon"><i class="fa {{ $r->ikon }}" aria-hidden="true"></i></span>
                        <div style="min-width:0">
                            <b class="kon-judul">{{ $judul }}</b> @isset($capKeadaan[$r->keadaan])<span class="tnt-cap tnt-cap--{{ $capKeadaan[$r->keadaan][1] }}">{{ $capKeadaan[$r->keadaan][0] }}</span>@endisset
                            <small title="{{ $waktu->translatedFormat('j F Y, H:i') }}">{{ $r->modul }}@if($multi && $r->domain) · {{ $r->domain }}@endif @if($orang->get($r->user_id) && $r->keadaan !== 'temuan') · oleh {{ $orang->get($r->user_id) }}@endif · {{ $waktu->locale('id')->diffForHumans() }}@if($status === 'riwayat' && $orang->get($r->diputus_oleh)) oleh {{ $orang->get($r->diputus_oleh) }}@endif</small>
                            <ul class="kon-sebab">@foreach($r->alasan_isi as $a)<li class="{{ ($a['tingkat'] ?? '') === 'tolak' ? 'tolak' : '' }}">{{ $a['teks'] ?? '' }}</li>@endforeach</ul>
                            @if($r->keadaan !== 'dicegah' && ($p->type === 'banner' || $r->ringkasan !== '' || $p->redirect_to))
                                <div class="kon-isi">@if($p->type === 'banner' && $p->media)<img src="{{ $p->thumbnail }}" alt="Gambar banner" loading="lazy">@endif
                                    @if($p->redirect_to)<div>Mengarah ke: {{ \Illuminate\Support\Str::limit($p->redirect_to, 160) }}</div>@endif {{ $r->ringkasan }}</div>
                            @endif
                        </div>
                        <div class="tnt-aksi">
                            @if($r->edit)<a class="tnt-tombol" href="{{ $r->edit }}" target="_blank" rel="noopener"><i class="fa fa-eye" aria-hidden="true"></i> Lihat isinya</a>@endif
                            @foreach(['setujui', 'tolak'] as $i => $aksi)@if($t = $tombol[$r->keadaan][$i] ?? null)<button type="button" class="tnt-tombol" data-aksi="{{ $aksi }}" data-id="{{ $r->nilai }}" data-tanya="{{ str_replace(':n konten', 'konten ini', $t[2]) }}" data-teks="{{ $t[3] }}" data-ya="{{ $t[4] }}"><i class="fa {{ $t[1] }}" style="color:{{ $i ? '#b42318' : '#15803d' }}" aria-hidden="true"></i> {{ $t[0] }}</button>@endif @endforeach
                        </div>
                    </article>
                @endforeach
                @if($daftar->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }}</span>{{ $daftar->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft'), atur = document.getElementById('kon-atur'), panel = document.getElementById('kon-aturan'), tombol = document.getElementById('kon-pindai-mulai'), kotak = document.getElementById('kon-pindai');
    if (!akar || !atur || akar.dataset.siapKonten) return;
    akar.dataset.siapKonten = '1';
    atur.addEventListener('click', function () { panel.hidden = !panel.hidden; atur.setAttribute('aria-expanded', !panel.hidden); });

    tombol.addEventListener('click', function () {
        var total = 0, sudah = 0, temu = 0, teks = kotak.querySelector('span'), batang = kotak.querySelector('progress');
        tombol.disabled = true; kotak.hidden = false; batang.value = 0; teks.textContent = 'Memeriksa konten yang sudah terbit…';
        var selesai = function (pesan) { teks.textContent = pesan; tombol.disabled = false; };
        (function lanjut(sesudah, ulang) {
            akar.kirim(tombol.dataset.url, { sesudah: sesudah }).done(function (r) {
                if (!document.contains(akar)) return;
                total = r.jumlah || total; sudah += r.diperiksa; temu += r.ditemukan;
                batang.value = r.selesai ? 100 : Math.min(99, sudah / Math.max(1, total) * 100);
                if (!r.selesai) { teks.textContent = sudah + ' dari ' + total + ' konten diperiksa…'; return lanjut(r.terakhir, 0); }
                selesai(sudah + ' konten diperiksa. ' + (temu ? temu + ' perlu Anda lihat.' : 'Tidak ada yang mencurigakan.'));
                akar.muat(temu ? '{{ route('konten', ['status' => 'temuan']) }}' : undefined);
            }).fail(function (x) {
                if (ulang < 2 && (!x.status || x.status >= 500)) return setTimeout(function () { lanjut(sesudah, ulang + 1); }, 1500);
                selesai('Pemindaian berhenti setelah ' + sudah + ' konten. Klik "Pindai konten lama" untuk mengulang.');
            });
        })(0, 0);
    });
});
</script>
@endif
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
