@extends('cms::backend.layout.app', ['title' => $polling ? 'Ubah Polling' : 'Buat Polling'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@php
    $menit = (int) ($polling->duration ?? 1440) ?: 1440;
    $satuan = $menit % 1440 === 0 ? 1440 : ($menit % 60 === 0 ? 60 : 1);
    $status = $polling->status ?? 'publish';
    $kode = $polling ? '{' . "{ polling_form('{$polling->keyword}') }" . '}' : '';
    $suara = $pilihan->sum('responses_count');
    $letak = \Leazycms\Web\Support\PollingPlacement::class;
    $tampil = $polling ? ($letak::untuk($polling) ?? 'template') : 'beranda';
    $tempat = [
        'beranda' => ['Beranda', 'Di bagian bawah halaman depan'],
        'tulisan' => ['Di bawah tulisan', 'Setelah isi setiap berita atau artikel'],
        'tautan' => ['Hanya lewat tautan', 'Untuk dibagikan di WhatsApp atau dipasang di menu'],
    ] + ($tampil === 'template' ? ['template' => ['Diatur template', 'Muncul di tempat yang disediakan template']] : []);
@endphp
@push('styles')
<style>
    .pol-kepala > i { background: #fff1e0 !important; color: #c2570c !important; }
    .pol-atur { display: grid; grid-template-columns: minmax(0, 1fr) clamp(280px, 26vw, 380px); gap: 16px; align-items: start; }
    .pol-atur .usr-bagian h2 i { margin-right: 6px; }
    .pil { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 10px; padding: 12px; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; transition: border-color .15s; }
    .pil:hover, .pil:focus-within { border-color: #94a3b8; }
    .pil-geser { padding: 9px 4px; color: #94a3b8; cursor: grab; }
    .pil-isi { flex: 1; min-width: 0; }
    .pil-gambar { margin-top: 8px; }
    .pil-gambar .global-file-wrapper { margin: 0 !important; }
    .pil-gambar img { border-radius: 6px; object-fit: cover; }
    .pil-gambar .btn-open-gmedia { padding: 2px 8px; border: 0; background: none; color: #526076; font-size: 13px; }
    .pil-gambar .btn-open-gmedia:hover { color: var(--tnt-utama); }
    .pil-suara { flex: none; padding-top: 10px; }
    .pil.sortable-ghost { opacity: .5; }
    .pol textarea.tnt-isian { min-height: 84px; resize: vertical; }
    .pol-kode { display: block; margin: 0 0 10px; padding: 10px 12px; border-radius: 8px; background: #0f172a; color: #e2e8f0; font-size: 13px; overflow-wrap: anywhere; }
    .pol .tnt-simpan { border: 1px solid var(--tnt-garis); border-radius: 12px; }
    .pol-pembuat summary { font-weight: 700; cursor: pointer; }
    .pol-pembuat[open] summary { margin-bottom: 12px; }
    .pol-pembuat summary i { margin: 0 6px; }
    @media (max-width: 991px) { .pol-atur { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="tnt pos usr pol">
    <div class="tnt-atas">
        <div class="pos-kepala pol-kepala"><a wire:navigate href="{{ route('polling') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke daftar polling" aria-label="Kembali ke daftar polling"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa fa-bar-chart" aria-hidden="true"></i><div><h1>{{ $polling ? 'Ubah Polling' : 'Buat Polling' }}</h1><div class="tnt-redup">{{ $polling ? number_format($suara, 0, ',', '.') . ' suara masuk' : 'Satu pertanyaan dengan beberapa pilihan jawaban' }}</div></div></div>
        @if($polling && $status === 'publish')
            <div class="tnt-aksi">
                <a href="{{ $letak::lihat($polling) }}" target="_blank" rel="noopener" class="tnt-tombol"><i class="fa fa-external-link" style="color:#15803d" aria-hidden="true"></i> Lihat di website</a>
                <button type="button" class="tnt-tombol" data-salin="{{ $letak::alamat($polling) }}"><i class="fa fa-link" style="color:#2563eb" aria-hidden="true"></i> Salin tautan</button>
            </div>
        @endif
    </div>
    <form method="post" data-kirim action="{{ $polling ? route('polling.update', $polling->id) : route('polling.store') }}" id="pol-form">
        @csrf
        @if($polling) @method('PUT') @endif
        <input type="hidden" name="duration" value="{{ $menit }}">
        <div class="pol-atur">
            <div>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-question-circle" style="color:#c2570c" aria-hidden="true"></i> Pertanyaan</h2>
                    <div class="tnt-kolom"><label for="pol-judul">Pertanyaan</label><input class="tnt-isian" id="pol-judul" name="title" maxlength="255" value="{{ $polling->title ?? '' }}" placeholder="Contoh: Bagaimana pelayanan kami?" autocomplete="off"></div>
                    <div class="tnt-kolom mb-0"><label for="pol-ket">Keterangan <span class="tnt-redup">(boleh kosong)</span></label><textarea class="tnt-isian" id="pol-ket" name="description" maxlength="1000" placeholder="Contoh: Jawaban Anda membantu kami memperbaiki pelayanan.">{{ $polling->description ?? '' }}</textarea>
                        <p class="tnt-redup">Tampil di bawah pertanyaan.@if($polling && filled($polling->description) && $letak::keterangan($polling) === '') <strong>Isi ini sebelumnya catatan pribadi dan akan terlihat pengunjung setelah disimpan. Kosongkan bila hanya untuk Anda.</strong>@endif</p></div>
                </section>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-list-ul" style="color:#2563eb" aria-hidden="true"></i> Pilihan jawaban</h2>
                    <div id="pol-pilihan">
                        @foreach($pilihan as $o) @include('cms::backend.polling.pilihan', ['o' => $o, 'kunci' => 'a' . $o->id]) @endforeach
                        @for($i = $pilihan->count(); $i < 2; $i++) @include('cms::backend.polling.pilihan', ['o' => null, 'kunci' => 'n' . $i]) @endfor
                    </div>
                    <template id="pol-baru">@include('cms::backend.polling.pilihan', ['o' => null, 'kunci' => '__KUNCI__'])</template>
                    <div class="tnt-kolom mb-0"><input type="hidden" name="opsi_ada" value="1"><button type="button" class="tnt-tombol" id="pol-tambah"><i class="fa fa-plus" style="color:#2563eb" aria-hidden="true"></i> Tambah pilihan</button><p class="tnt-redup">Tekan Enter untuk pilihan berikutnya, geser untuk mengurutkan. Bila diberi gambar, pilihan tampil sebagai kartu foto.</p></div>
                </section>
            </div>
            <div>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-sliders" style="color:#7c3aed" aria-hidden="true"></i> Pengaturan</h2>
                    <div class="tnt-kolom"><span class="tnt-label">Status</span><div class="tnt-izin">
                        <label class="tnt-pilih"><input type="radio" name="status" value="publish" @checked($status === 'publish')><span><b>Tampil</b><span class="tnt-redup">Pengunjung bisa memilih</span></span></label>
                        <label class="tnt-pilih"><input type="radio" name="status" value="draft" @checked($status !== 'publish')><span><b>Draf</b><span class="tnt-redup">Tidak terlihat di website</span></span></label>
                    </div></div>
                    <div class="tnt-kolom"><span class="tnt-label">Tampilkan di</span><div class="tnt-izin">
                        @foreach($tempat as $kunci => [$nama, $ket])<label class="tnt-pilih"><input type="radio" name="tampil" value="{{ $kunci }}" @checked($tampil === $kunci)><span><b>{{ $nama }}</b><span class="tnt-redup">{{ $ket }}</span></span></label>@endforeach
                    </div></div>
                    <div class="tnt-kolom mb-0"><label for="pol-lama">Boleh memilih lagi setelah</label><div class="tnt-gabung"><input type="number" min="1" class="tnt-isian" id="pol-lama" value="{{ $menit / $satuan }}"><select class="tnt-isian" id="pol-satuan" aria-label="Satuan waktu" style="flex:0 0 110px">@foreach([1 => 'Menit', 60 => 'Jam', 1440 => 'Hari'] as $k => $n)<option value="{{ $k }}" @selected($satuan === $k)>{{ $n }}</option>@endforeach</select></div><p class="tnt-redup">Selama itu, pengunjung yang sudah memilih hanya melihat hasilnya.</p></div>
                </section>
                <details class="tnt-kotak usr-bagian pol-pembuat">
                    <summary><i class="fa fa-code" style="color:#0f766e" aria-hidden="true"></i> Untuk pembuat template</summary>
                    @if($polling)
                        <p class="tnt-redup">Tempel kode ini di berkas template bila ingin menaruh polling di tempat lain.</p>
                        <code class="pol-kode">{{ $kode }}</code>
                        <button type="button" class="tnt-tombol" data-salin="{{ $kode }}"><i class="fa fa-copy" aria-hidden="true"></i> Salin kode</button>
                    @else
                        <div class="tnt-kolom mb-0"><label for="pol-kunci">Kata kunci <span class="tnt-redup">(boleh kosong)</span></label><input class="tnt-isian" id="pol-kunci" name="keyword" maxlength="60" placeholder="Dibuat otomatis dari pertanyaan" autocomplete="off"><p class="tnt-redup">Isi hanya bila template sudah menentukan kata kuncinya. Tidak bisa diubah setelah disimpan.</p></div>
                    @endif
                </details>
            </div>
        </div>
        <div class="tnt-simpan"><a wire:navigate href="{{ route('polling') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> Simpan polling</button></div>
    </form>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        $(function () {
            var form = document.getElementById('pol-form');
            if (!form || form.dataset.siap) return;
            form.dataset.siap = '1';
            var wadah = document.getElementById('pol-pilihan'), nomor = 100;
            var tambah = function () {
                wadah.insertAdjacentHTML('beforeend', document.getElementById('pol-baru').innerHTML.replace(/__KUNCI__/g, 'b' + (++nomor)));
                wadah.lastElementChild.querySelector('input[type=text]').focus();
            };
            document.getElementById('pol-tambah').addEventListener('click', tambah);
            $(wadah).on('keydown', 'input[type=text]', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                var lanjut = $(this).closest('.pil').next('.pil').find('input[type=text]')[0];
                if (lanjut) lanjut.focus(); else if (this.value.trim()) tambah();
            });
            $(wadah).on('click', '[data-buang]', function () {
                var baris = this.closest('.pil'), n = +baris.dataset.suara;
                if (!n) return baris.remove();
                konfirmasi({ title: 'Hapus pilihan ini?', text: n + ' suara untuk pilihan ini ikut terhapus saat polling disimpan.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' }, function (ya) { if (ya) baris.remove(); });
            });
            if (window.Sortable) Sortable.create(wadah, { handle: '.pil-geser', animation: 150 });
            var lama = document.getElementById('pol-lama'), satuan = document.getElementById('pol-satuan');
            var hitung = function () { form.elements.duration.value = lama.value ? Math.round(lama.value * satuan.value) : ''; };
            lama.addEventListener('input', hitung);
            satuan.addEventListener('change', hitung);
            $(form).closest('.pol').on('click', '[data-salin]', function () {
                var teks = this.dataset.salin, manual = function () { var t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); };
                (navigator.clipboard ? navigator.clipboard.writeText(teks).catch(manual) : Promise.resolve(manual())).then(function () { notif('Sudah disalin.', 'success'); });
            });
        });
    </script>
@endpush
@endsection
