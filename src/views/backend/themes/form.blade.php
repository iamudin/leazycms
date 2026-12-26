@extends('cms::backend.layout.app', ['title' => $theme ? 'Ubah Tema' : 'Tambah Tema'])
@section('content')
@include('cms::backend.users.bersama')
@php
    $kategoriTema = \Leazycms\Web\Support\SiteCategory::current($theme->category ?? '') ?: 'Universal';
    $manual = $theme && \Leazycms\Web\Support\TemplateInstaller::isManual($theme->path);
    $berkas = $theme ? \Leazycms\Web\Support\TemplateInstaller::image($theme->path) : null;
    $bawaan = $berkas ? route('appearance.preview_image', ['folder' => $theme->path, 'v' => filemtime($berkas)]) : '';
@endphp
@push('styles')
<style>
    .tnt-kepala--tema > i { background: #f1ebfe; color: #7c3aed; }
    .tma-form textarea { min-height: 96px; resize: vertical; }
    .tma-lihat { display: flex; align-items: center; justify-content: center; max-width: 420px; aspect-ratio: 16 / 10; margin-bottom: 14px; overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #f1ebfe; color: #7c3aed; font-size: 34px; }
    .tma-lihat img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
    .tma-form [hidden] { display: none !important; }
</style>
@endpush
<div class="tnt usr">
    <div class="tnt-atas">
        <div class="tnt-kepala tnt-kepala--tema"><i class="fa fa-paint-brush" aria-hidden="true"></i><div><h1>{{ $theme ? $theme->name : 'Tambah tema' }}</h1><div class="tnt-redup">{{ $theme ? ($pakai ? 'Dipakai ' . count($pakai) . ' website' : 'Belum dipakai website mana pun') : 'Supaya bisa dipilih untuk website tenant' }}</div></div></div>
        <a wire:navigate href="{{ route('theme.index') }}" class="tnt-tombol"><i class="fa fa-arrow-left" aria-hidden="true"></i> Daftar tema</a>
    </div>
    @include('cms::backend.layout.error')
    <form id="tma-form" class="tma-form" action="{{ $theme ? route('theme.update', $theme->id) : route('theme.store') }}" method="post" autocomplete="off" data-kirim novalidate>
        @csrf
        @if($theme) @method('PUT') @endif
        <div class="usr-kolom"><div>
            <section class="tnt-kotak usr-bagian">
                <h2><i class="fa fa-folder-open" style="color:#0f766e" aria-hidden="true"></i>Asal berkas</h2>
                @if($theme)
                    <div class="tnt-kolom"><label for="tma-path">Folder di server</label><input id="tma-path" class="tnt-isian" value="{{ $theme->path }}" readonly><p class="tnt-redup">Tidak bisa diganti karena tenant memakai nama ini.</p></div>
                    <div class="tnt-kolom mb-0"><label for="tma-git">Alamat GitHub <span class="tnt-redup">(boleh kosong)</span></label><input id="tma-git" class="tnt-isian" name="git" type="url" maxlength="255" placeholder="https://github.com/nama/repo" value="{{ $theme->git }}"><p class="tnt-redup">{{ $manual ? 'Folder ini dikelola lewat Git di server, jadi tidak diperbarui dari halaman Tema.' : 'Dipakai saat menekan Perbarui di daftar tema. Menyimpan di sini tidak mengunduh ulang.' }}</p></div>
                @else
                    <div class="tnt-kolom"><div class="tnt-pilihan tnt-pilihan--dua" role="radiogroup" aria-label="Asal berkas">
                        <label class="tnt-pilih"><input type="radio" name="sumber" value="git" checked><span><b>Unduh dari GitHub</b><span class="tnt-redup">Berkasnya diambil dari repository.</span></span></label>
                        <label class="tnt-pilih"><input type="radio" name="sumber" value="folder" @disabled(!$folder)><span><b>Sudah ada di server</b><span class="tnt-redup">{{ $folder ? count($folder) . ' folder template belum terdaftar.' : 'Semua folder sudah terdaftar.' }}</span></span></label>
                    </div></div>
                    <div data-sumber="git">
                        <div class="tnt-kolom"><label for="tma-git">Alamat GitHub</label><input id="tma-git" class="tnt-isian" name="git" type="url" maxlength="255" placeholder="https://github.com/nama/repo"><p class="tnt-redup">Repository harus terbuka untuk umum dan memakai cabang <code>main</code> atau <code>master</code>. Template bisa menjalankan kode di server, jadi ambil hanya dari sumber yang Anda percaya.</p></div>
                        <div class="tnt-kolom mb-0"><label for="tma-path">Nama folder</label><input id="tma-path" class="tnt-isian" name="path" maxlength="100" placeholder="tema-sekolah" autocapitalize="none" spellcheck="false"></div>
                    </div>
                    <div data-sumber="folder" hidden>
                        <div class="tnt-kolom mb-0"><label for="tma-folder">Folder template</label><select id="tma-folder" class="tnt-isian" name="path" disabled><option value="">Pilih folder</option>@foreach($folder as $f => $i)<option value="{{ $f }}" data-nama="{{ $i['nama'] }}" data-keterangan="{{ $i['keterangan'] }}" data-kategori="{{ $i['kategori'] }}">{{ $f }}</option>@endforeach</select><p class="tnt-redup">Isi foldernya tidak diubah.</p></div>
                    </div>
                @endif
            </section>
            <section class="tnt-kotak usr-bagian">
                <h2><i class="fa fa-paint-brush" style="color:#7c3aed" aria-hidden="true"></i>Keterangan tema</h2>
                <div class="tnt-dua">
                    <div class="tnt-kolom"><label for="tma-nama">Nama</label><input id="tma-nama" class="tnt-isian" name="name" maxlength="100" value="{{ $theme->name ?? '' }}"></div>
                    <div class="tnt-kolom"><label for="tma-kategori">Kategori</label><select id="tma-kategori" class="tnt-isian" name="category"><option value="Universal" @selected($kategoriTema === 'Universal')>Universal (semua jenis website)</option>@foreach(\Leazycms\Web\Support\SiteCategory::options($kategoriTema === 'Universal' ? [] : [$kategoriTema]) as $cat => $contoh)<option value="{{ $cat }}" @selected($kategoriTema === $cat)>{{ $cat }}{{ $contoh ? ' (' . $contoh . ')' : '' }}</option>@endforeach</select></div>
                </div>
                <div class="tnt-kolom mb-0"><label for="tma-ket">Keterangan <span class="tnt-redup">(boleh kosong)</span></label><textarea id="tma-ket" class="tnt-isian" name="description" maxlength="1000">{{ $theme->description ?? '' }}</textarea></div>
            </section>
        </div><div>
            <section class="tnt-kotak usr-bagian">
                <h2><i class="fa fa-picture-o" style="color:#2563eb" aria-hidden="true"></i>Gambar dan demo</h2>
                <div class="tma-lihat" id="tma-lihat" data-bawaan="{{ $bawaan }}"><i class="fa fa-picture-o" aria-hidden="true"></i></div>
                <div class="tnt-kolom"><label for="tma-gambar">Gambar tampilan <span class="tnt-redup">(boleh kosong)</span></label>
                    <div class="tnt-gabung"><input id="tma-gambar" class="tnt-isian" name="preview" maxlength="255" placeholder="https://…" value="{{ $theme->preview ?? '' }}"><button type="button" class="tnt-tombol btn-text-gmedia" data-target="#tma-gambar"><i class="fa fa-folder-open" style="color:#b45309" aria-hidden="true"></i> Media</button></div>
                    <p class="tnt-redup">Bila kosong, dipakai berkas <code>preview.png</code>, <code>.jpg</code>, atau <code>.webp</code> dari folder tema.</p></div>
                <div class="tnt-kolom mb-0"><label for="tma-demo">Alamat demo <span class="tnt-redup">(boleh kosong)</span></label><input id="tma-demo" class="tnt-isian" name="demo_url" type="url" maxlength="255" placeholder="https://demo.contoh.com" value="{{ $theme->demo_url ?? '' }}"></div>
            </section>
            <section class="tnt-kotak usr-bagian">
                <h2><i class="fa fa-toggle-on" style="color:#15803d" aria-hidden="true"></i>Status</h2>
                <div class="tnt-kolom mb-0"><div class="tnt-pilihan tnt-pilihan--dua" role="radiogroup" aria-label="Status">
                    <label class="tnt-pilih"><input type="radio" name="status" value="active" @checked(($theme->status ?? 'active') === 'active')><span><b>Aktif</b><span class="tnt-redup">Bisa dipilih untuk tenant.</span></span></label>
                    <label class="tnt-pilih"><input type="radio" name="status" value="inactive" @checked(($theme->status ?? 'active') !== 'active')><span><b>Nonaktif</b><span class="tnt-redup">Tidak ditawarkan. Yang sudah memakai tetap jalan.</span></span></label>
                </div></div>
            </section>
        </div></div>
        <div class="usr-kanan"><a wire:navigate href="{{ route('theme.index') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-save" aria-hidden="true"></i> <span>{{ $theme ? 'Simpan perubahan' : 'Tambah tema' }}</span></button></div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('tma-form');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = '1';
    var ambil = function (id) { return document.getElementById(id); };
    var gambar = ambil('tma-gambar'), lihat = ambil('tma-lihat'), kosong = lihat.innerHTML;
    var tampil = function () {
        var url = gambar.value.trim();
        url = /^(https?:\/\/|\/(?!\/))/i.test(url) ? url : lihat.dataset.bawaan;
        lihat.innerHTML = kosong;
        if (!url) return;
        var i = new Image();
        i.alt = 'Gambar tampilan tema';
        i.onload = function () { lihat.replaceChildren(i); };
        i.src = url;
    };
    $(gambar).on('input change', tampil);
    tampil();

    var git = ambil('tma-git'), folder = ambil('tma-folder');
    if (!folder) return;
    var path = ambil('tma-path'), nama = ambil('tma-nama'), sendiri = { path: false, nama: false, ket: false };
    path.addEventListener('input', function () { sendiri.path = path.value !== ''; });
    nama.addEventListener('input', function () { sendiri.nama = nama.value !== ''; });
    ambil('tma-ket').addEventListener('input', function () { sendiri.ket = this.value !== ''; });
    // Nama folder dan nama tema diusulkan dari alamat atau folder yang dipilih, sampai diubah sendiri
    git.addEventListener('input', function () {
        var m = git.value.trim().match(/^https?:\/\/[^\/]+\/[^\/]+\/([^\/?#]+)/i), repo = m ? m[1].replace(/\.git$/i, '') : '';
        if (!sendiri.path) path.value = repo;
        if (!sendiri.nama) nama.value = repo.replace(/[-_.]+/g, ' ').replace(/(^| )\S/g, function (h) { return h.toUpperCase(); });
    });
    folder.addEventListener('change', function () {
        var o = folder.selectedOptions[0];
        if (!sendiri.nama) nama.value = o.dataset.nama || '';
        if (!sendiri.ket) ambil('tma-ket').value = o.dataset.keterangan || '';
        if (o.dataset.kategori) ambil('tma-kategori').value = o.dataset.kategori;
    });
    form.querySelectorAll('[name=sumber]').forEach(function (r) {
        r.addEventListener('change', function () {
            form.querySelectorAll('[data-sumber]').forEach(function (b) {
                var ya = b.dataset.sumber === r.value;
                b.hidden = !ya;
                b.querySelectorAll('input, select').forEach(function (i) { i.disabled = !ya; });
            });
        });
    });
    var teks = form.querySelector('[type=submit] span'), asli = teks.textContent;
    form.addEventListener('submit', function () {
        if (form.elements.sumber.value !== 'git') return;
        teks.textContent = 'Mengunduh…';
        $(document).one('ajaxComplete', function () { teks.textContent = asli; });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
