{{-- Jendela tambah dan ubah menu, beserta skrip susunan menu (list-menu). --}}
@php
    $situs = config('modules.multisite_enabled') ? ($post->tenant_id ?: tenant()->id) : null;
    $modulAktif = collect(get_module())->whereNotIn('name', (array) disallow_modules());
    $namaModul = $modulAktif->pluck('title', 'name')->map(fn($n) => (string) str($n)->title());
    $terbit = fn() => query()->published()->when($situs, fn($q) => $q->where('tenant_id', $situs));
    $alamatMenu = collect(json_decode(json_encode($looping_data ?: []), true))->pluck('menu_link')->filter()->map(fn($a) => ltrim((string) $a, '/'))->unique()->values();
    $jadiPilihan = fn($p) => ['n' => $p->title ?: 'Tanpa judul', 'u' => '/' . ltrim((string) $p->url, '/'), 'j' => $namaModul[$p->type] ?? $p->type];
    $pilihan = collect([['n' => 'Beranda', 'u' => '/', 'j' => 'Halaman depan']])
        ->concat($modulAktif->filter(fn($m) => !empty($m->web->index))->map(fn($m) => ['n' => (string) str($m->title)->title(), 'u' => '/' . $m->name, 'j' => 'Daftar lengkap']))
        ->concat($terbit()->where('type', 'page')->orderBy('title')->get(['title', 'url', 'type'])->map($jadiPilihan))->values();
    // Tulisan yang sudah dipakai di menu ini, supaya judulnya yang terbaca dan bukan alamatnya
    $dikenal = $alamatMenu->isEmpty() ? collect() : $terbit()->where('type', '!=', 'page')->whereIn('url', $alamatMenu)->get(['title', 'url', 'type'])->map($jadiPilihan)->values();
@endphp
<div class="modal tnt" id="susun-modal" tabindex="-1" role="dialog" aria-labelledby="susun-judul-form" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <form class="modal-content" id="susun-form" novalidate autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title" id="susun-judul-form">Tambah menu</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <fieldset class="susun-kolom">
                    <legend>Menu ini membuka apa?</legend>
                    <div class="susun-jenis">
                        <label><input type="radio" name="susun_jenis" value="halaman"><span><i class="fa fa-file-text-o" aria-hidden="true"></i><b>Isi website</b><small>Halaman, berita, dll.</small></span></label>
                        <label><input type="radio" name="susun_jenis" value="lain"><span><i class="fa fa-link" aria-hidden="true"></i><b>Tautan lain</b><small>Situs lain, WhatsApp</small></span></label>
                        <label><input type="radio" name="susun_jenis" value="kosong"><span><i class="fa fa-folder-open-o" aria-hidden="true"></i><b>Judul saja</b><small>Untuk memuat submenu</small></span></label>
                    </div>
                </fieldset>

                <div class="susun-kolom" data-untuk="halaman">
                    <div class="susun-terpilih" id="susun-terpilih" hidden>
                        <i class="fa fa-check-circle" aria-hidden="true"></i>
                        <span class="susun-teks"><b class="susun-nama"></b><small class="susun-tujuan"></small></span>
                        <button type="button" class="tnt-tombol" id="susun-ganti">Ganti</button>
                    </div>
                    <div id="susun-pencari">
                        <label for="susun-cari">Pilih halaman atau tulisan</label>
                        <input type="search" class="tnt-isian" id="susun-cari" placeholder="Ketik judulnya, misalnya visi misi">
                        <div class="susun-hasil" id="susun-hasil"></div>
                    </div>
                    <p class="susun-salah" data-salah="halaman" role="alert" hidden></p>
                </div>

                <div class="susun-kolom" data-untuk="lain">
                    <label for="susun-tautan">Alamat tautan</label>
                    <input type="text" class="tnt-isian" id="susun-tautan" inputmode="url" maxlength="2000" placeholder="https://… atau nomor WhatsApp">
                    <p class="tnt-redup susun-bantu" id="susun-arti">Bisa alamat situs, nomor WhatsApp, atau email.</p>
                    <p class="susun-salah" data-salah="lain" role="alert" hidden></p>
                </div>

                <div class="susun-kolom">
                    <label for="susun-nama">Nama yang tampil di menu</label>
                    <input type="text" class="tnt-isian" id="susun-nama" maxlength="150" placeholder="Contoh: Profil">
                    <p class="susun-salah" data-salah="nama" role="alert" hidden></p>
                </div>

                <div class="susun-kolom">
                    <label for="susun-induk">Letaknya</label>
                    <select class="tnt-isian" id="susun-induk"></select>
                </div>

                <details class="susun-lanjut" id="susun-lanjut">
                    <summary>Ikon dan keterangan <span class="tnt-redup">(boleh dikosongkan)</span></summary>
                    <p class="tnt-redup">Hanya tampil di website bila template Anda mendukungnya.</p>
                    <div class="susun-kolom">
                        <span class="susun-label">Ikon</span>
                        <input type="hidden" id="susun-ikon-nilai" accept="image/png,image/webp,image/gif,image/jpeg">
                        <div class="tnt-aksi">
                            <span class="susun-gambar" id="susun-gambar"></span>
                            <button type="button" class="tnt-tombol" id="susun-pilih-ikon" aria-expanded="false" aria-controls="susun-ikon-kotak">Pilih ikon</button>
                            <button type="button" class="tnt-tombol btn-text-gmedia" data-target="#susun-ikon-nilai">Pakai gambar</button>
                            <button type="button" class="tnt-tautan" id="susun-tanpa-ikon">Hapus ikon</button>
                        </div>
                        <div class="susun-ikon-kotak" id="susun-ikon-kotak" hidden>
                            <input type="search" class="tnt-isian" id="susun-cari-ikon" aria-label="Cari ikon" placeholder="Cari ikon, misalnya sekolah atau telepon">
                            <div class="susun-ikon-daftar" id="susun-ikon-daftar"></div>
                        </div>
                    </div>
                    <div class="susun-kolom">
                        <label for="susun-ket">Keterangan singkat</label>
                        <input type="text" class="tnt-isian" id="susun-ket" maxlength="250">
                    </div>
                </details>
            </div>
            <div class="modal-footer">
                <button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button>
                <button type="submit" class="tnt-tombol tnt-tombol--utama" id="susun-simpan">Tambahkan</button>
            </div>
        </form>
    </div>
</div>
<template id="susun-cetakan">@include('cms::backend.posts.menu-baris', ['m' => (object) ['menu_id' => ''], 'semua' => []])</template>

@push('styles')
<style>
    #susun-modal .modal-content { border: 0; border-radius: 14px; }
    #susun-modal .modal-title { font-size: 18px; font-weight: 700; }
    #susun-modal .modal-header, #susun-modal .modal-footer { padding: 14px 20px; border-color: #e2e8f0; }
    #susun-modal .modal-body { padding: 18px 20px 6px; }
    .susun-kolom { min-width: 0; margin: 0 0 18px; padding: 0; border: 0; }
    .susun-kolom legend, .susun-kolom label, .susun-label { display: block; float: none; width: auto; margin: 0 0 6px; font-size: 14px; font-weight: 600; }
    .susun-jenis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .susun-jenis label { position: relative; margin: 0; cursor: pointer; }
    .susun-jenis input { position: absolute; opacity: 0; }
    .susun-jenis span { display: flex; flex-direction: column; gap: 2px; height: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px; }
    .susun-jenis span:hover { background: #f8fafc; }
    .susun-jenis i { margin-bottom: 4px; color: #64748b; font-size: 17px; }
    .susun-jenis small { color: #526076; font-size: 12px; font-weight: 400; line-height: 1.35; }
    .susun-jenis input:checked + span { border-color: var(--tnt-utama); background: #eff5ff; box-shadow: inset 0 0 0 1px var(--tnt-utama); }
    .susun-jenis input:checked + span i { color: var(--tnt-utama); }
    .susun-jenis input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .susun-hasil { max-height: 216px; margin-top: 8px; padding: 4px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
    .susun-hasil button { display: flex; gap: 12px; align-items: baseline; justify-content: space-between; width: 100%; padding: 9px 10px; border: 0; border-radius: 7px; background: none; color: #0f172a; text-align: left; cursor: pointer; }
    .susun-hasil button:hover, .susun-hasil button:focus { background: #eff5ff; }
    .susun-hasil button span { min-width: 0; font-weight: 600; overflow-wrap: anywhere; }
    .susun-hasil button small { flex: none; color: #526076; font-size: 12px; }
    .susun-hasil p { margin: 0; padding: 10px; color: #526076; font-size: 13px; }
    .susun-terpilih { display: flex; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid #bbe5c8; border-radius: 10px; background: #f0faf3; }
    .susun-terpilih > i { color: #15803d; font-size: 18px; }
    .susun-terpilih .susun-teks { flex: 1; }
    .susun-bantu { margin: 6px 0 0; overflow-wrap: anywhere; }
    .susun-salah { margin: 6px 0 0; color: #b42318; font-size: 13px; font-weight: 600; }
    .susun-lanjut { margin-bottom: 14px; padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 10px; }
    .susun-lanjut summary { font-weight: 600; cursor: pointer; }
    .susun-lanjut > p { margin: 8px 0 14px; }
    .susun-lanjut .susun-kolom:last-child { margin-bottom: 4px; }
    .susun-gambar { display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; color: #2563eb; font-size: 17px; }
    .susun-gambar:empty::before { content: "–"; color: #64748b; }
    .susun-ikon-kotak { margin-top: 10px; }
    .susun-ikon-daftar { display: grid; grid-template-columns: repeat(auto-fill, minmax(42px, 1fr)); gap: 4px; max-height: 190px; margin-top: 8px; overflow-y: auto; }
    .susun-ikon-daftar button { min-height: 42px; border: 1px solid transparent; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: 17px; cursor: pointer; }
    .susun-ikon-daftar button:hover { border-color: #93b4f5; background: #eff5ff; }
    .susun-ikon-daftar .pakai { grid-column: 1 / -1; font-size: 14px; }
    .susun-ikon-daftar p { grid-column: 1 / -1; margin: 6px 0; color: #526076; font-size: 13px; }
    @media (max-width: 480px) { .susun-jenis span { padding: 10px 8px; } .susun-jenis small { display: none; } }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var DALAM = 5; // tingkat terdalam, sama dengan maxDepth di jquery.nestable
    var AKAR = @json(rtrim(url('/'), '/')), CARI = @json(route('menu-target')), SITUS = @json($situs), ADMIN = @json(url(admin_path())), MODUL = @json($namaModul->keys());
    var pilihan = @json($pilihan), dikenal = {};
    pilihan.concat(@json($dikenal)).forEach(function (p) { dikenal[p.u] = dikenal[p.u] || p; });
    // Nama ikon yang ada di Font Awesome 5 dan 6, dengan kata cari berbahasa Indonesia
    var IKON = { 'home': 'rumah beranda depan', 'info-circle': 'informasi tentang', 'user': 'orang profil akun', 'users': 'tim pengurus warga anggota', 'user-tie': 'pimpinan kepala pejabat', 'id-card': 'identitas kartu', 'sitemap': 'struktur organisasi bagan', 'bullseye': 'visi misi tujuan sasaran', 'history': 'sejarah riwayat', 'landmark': 'pemerintah kantor dinas', 'building': 'gedung perusahaan', 'school': 'sekolah', 'graduation-cap': 'pendidikan lulusan wisuda siswa', 'chalkboard-teacher': 'guru pengajar kelas', 'book': 'buku perpustakaan', 'book-open': 'pelajaran kurikulum baca', 'mosque': 'masjid islam', 'church': 'gereja', 'pray': 'doa ibadah', 'hand-holding-heart': 'donasi sosial bantuan', 'heart': 'suka cinta kesehatan', 'heartbeat': 'kesehatan jantung', 'hospital': 'rumah sakit puskesmas klinik', 'user-md': 'dokter', 'stethoscope': 'periksa dokter', 'baby': 'bayi posyandu anak', 'ambulance': 'darurat ambulans', 'newspaper': 'berita koran', 'bullhorn': 'pengumuman', 'calendar-alt': 'agenda jadwal kalender acara', 'clock': 'jam waktu', 'images': 'galeri foto gambar', 'camera': 'kamera foto', 'video': 'video film', 'play-circle': 'putar video', 'file-alt': 'dokumen halaman surat', 'file-pdf': 'pdf dokumen', 'folder-open': 'arsip map', 'download': 'unduh unduhan', 'upload': 'unggah', 'gavel': 'hukum peraturan', 'balance-scale': 'hukum timbangan', 'clipboard-list': 'daftar formulir layanan', 'tasks': 'tugas program kegiatan', 'check-circle': 'centang selesai', 'question-circle': 'tanya bantuan faq', 'comments': 'komentar pengaduan diskusi', 'envelope': 'email surat pesan', 'phone': 'telepon kontak', 'whatsapp': 'wa chat', 'map-marker-alt': 'lokasi alamat peta', 'map': 'peta wilayah', 'globe': 'website internet dunia', 'link': 'tautan', 'facebook': 'media sosial', 'instagram': 'media sosial', 'youtube': 'media sosial video', 'tiktok': 'media sosial', 'store': 'toko umkm usaha', 'shopping-cart': 'belanja keranjang', 'shopping-bag': 'belanja produk', 'tags': 'harga promo label', 'box': 'produk paket barang', 'truck': 'kirim pengiriman', 'credit-card': 'bayar pembayaran', 'money-bill-wave': 'uang anggaran dana', 'chart-line': 'statistik grafik', 'chart-bar': 'data statistik', 'chart-pie': 'data statistik anggaran', 'utensils': 'makan menu restoran', 'coffee': 'kopi kafe', 'hotel': 'penginapan', 'umbrella-beach': 'wisata pantai', 'mountain': 'gunung wisata alam', 'tree': 'pohon alam lingkungan', 'leaf': 'daun lingkungan', 'seedling': 'tani pertanian tanaman', 'tractor': 'tani pertanian', 'fish': 'ikan perikanan', 'futbol': 'olahraga bola', 'trophy': 'prestasi juara lomba', 'award': 'penghargaan', 'star': 'unggulan bintang testimoni', 'briefcase': 'lowongan kerja karir', 'handshake': 'kerja sama mitra', 'tools': 'layanan perbaikan alat', 'cogs': 'pengaturan', 'laptop': 'komputer teknologi', 'code': 'kode aplikasi', 'wifi': 'internet', 'lock': 'kunci keamanan masuk', 'sign-in-alt': 'masuk login', 'user-plus': 'daftar pendaftaran ppdb', 'bell': 'pemberitahuan', 'search': 'cari' };
    var MEREK = ['whatsapp', 'facebook', 'instagram', 'youtube', 'tiktok'];

    var $ = window.jQuery, el = function (id) { return document.getElementById(id); };
    var dd = el('nestable3'), modal = el('susun-modal');
    if (!dd || !modal || modal.dataset.siap) return;
    modal.dataset.siap = '1';
    var form = document.querySelector('.editorForm'), daftar = dd.querySelector('.main-list'), kabar = el('susun-kabar');
    var diubah = null, asal = '', terpilih = null, namaOtomatis = '', jedaCari = null, nomorCari = 0, sibuk = false;

    /* ── Baris ── */
    function nilai(li, k, isi) {
        var i = li.querySelector(':scope > input[name="menu_' + k + '[]"]');
        if (isi !== undefined) i.setAttribute('value', isi);
        return i.getAttribute('value') || '';
    }
    function tingkat(li) { var n = 0; while ((li = li.parentNode.closest('ol.dd-list'))) { n++; } return n; }
    function tinggi(li) { return 1 + Math.max.apply(null, [0].concat(anak(li).map(tinggi))); }
    function anak(li) { var ol = li.querySelector(':scope > ol.dd-list'); return ol ? Array.prototype.slice.call(ol.children).filter(function (x) { return x.matches('li.dd-item'); }) : []; }
    function utama() { return Array.prototype.slice.call(daftar.children).filter(function (x) { return x.matches('li.dd-item'); }); }
    function tanpaTujuan(a) { return !a || a === '#' || /^javascript:/i.test(a); }
    function rapikan(a) {
        a = (a || '').trim();
        if (tanpaTujuan(a)) return a;
        if (a === AKAR) return '/';
        if (a.indexOf(AKAR + '/') === 0) a = a.slice(AKAR.length);
        return /^([a-z][a-z0-9+.-]*:|\/|#)/i.test(a) ? a : '/' + a;
    }
    function lengkap(a) { a = rapikan(a); return a.charAt(0) === '/' && a.charAt(1) !== '/' ? AKAR + a : a; }
    function isiIkon(wadah, ikon) {
        wadah.textContent = '';
        ikon = (ikon || '').trim();
        if (!ikon || ikon === '-') return;
        var x;
        if (/(^|\/)media\//.test(ikon)) { x = document.createElement('img'); x.alt = ''; x.src = /^https?:/.test(ikon) ? ikon : AKAR + '/' + ikon.replace(/^\//, ''); }
        else if (ikon.indexOf('fa-') >= 0) { x = document.createElement('i'); x.className = ikon; }
        if (x) wadah.appendChild(x);
    }
    function gambarBaris(li) {
        var baris = li.querySelector(':scope > .susun-baris'), a = rapikan(nilai(li, 'link')), kenal = dikenal[a], ket = baris.querySelector('.susun-tujuan'), kosong = tanpaTujuan(a);
        baris.querySelector('.susun-nama').textContent = nilai(li, 'name');
        isiIkon(baris.querySelector('.susun-ikon'), nilai(li, 'icon'));
        ket.textContent = kosong ? (anak(li).length ? 'Judul untuk ' + anak(li).length + ' submenu' : 'Belum membuka halaman apa pun') : (kenal ? kenal.j + (kenal.n !== nilai(li, 'name') ? ': ' + kenal.n : ' · ' + kenal.u) : a.replace(/^https?:\/\//, ''));
        ket.classList.toggle('kurang', kosong && !anak(li).length);
        baris.querySelector('[data-mnu=sub]').hidden = tingkat(li) >= DALAM;

        var buka = baris.querySelector('[data-mnu=buka]'), konten = baris.querySelector('[data-mnu=konten]'), alamat = kosong ? '' : lengkap(a);
        buka.hidden = !/^https?:/i.test(alamat);
        if (!buka.hidden) buka.href = alamat; else buka.removeAttribute('href');
        // Isi halaman bisa dibuka dari alamatnya: /slug untuk halaman, /modul/slug untuk yang lain
        var bagian = a.charAt(0) === '/' ? a.slice(1).split('/') : [], jenis = bagian.length === 1 ? 'page' : bagian[0], slug = bagian[bagian.length - 1] || '';
        var ada = slug.length >= 5 && bagian.length <= 2 && MODUL.indexOf(jenis) >= 0 && !(bagian.length === 1 && MODUL.indexOf(slug) >= 0);
        konten.hidden = !ada;
        if (ada) konten.href = ADMIN + '/' + jenis + '/create?slug=' + encodeURIComponent(slug); else konten.removeAttribute('href');
    }
    function segarkan() {
        dd.querySelectorAll('li.dd-item').forEach(function (li) {
            var punya = anak(li).length, ol = li.querySelector(':scope > ol.dd-list');
            if (!punya && ol) ol.remove();
            var tombol = li.querySelectorAll(':scope > button[data-action]');
            if (!punya) { tombol.forEach(function (t) { t.remove(); }); li.classList.remove('dd-collapsed'); }
            else if (!tombol.length) $(li).prepend('<button data-action="collapse" type="button">Tutup submenu</button><button data-action="expand" type="button" style="display:none">Buka submenu</button>');
            gambarBaris(li);
        });
        el('susun-kosong').hidden = utama().length > 0;
        el('susun-lipat').hidden = !dd.querySelector('ol ol');
        labelLipat();
    }
    function labelLipat() {
        el('susun-lipat').textContent = dd.querySelector('li.dd-item:not(.dd-collapsed) > button[data-action]') ? 'Tutup semua submenu' : 'Buka semua submenu';
    }

    /* ── Simpan: satu per satu, dan kembali ke susunan terakhir yang tersimpan bila gagal ── */
    var rantai = Promise.resolve(), aman = '', susunan = '';
    function bacaSusunan() { return JSON.stringify($(dd).nestable('serialize')); }
    function kirim() {
        el('nestable3-output').value = susunan = bacaSusunan();
        var potret = daftar.innerHTML;
        kabar.textContent = 'Menyimpan…';
        return new Promise(function (jadi, gagal) {
            $.ajax({
                url: form.action, type: 'POST', data: new FormData(form), processData: false, contentType: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' }
            }).done(function (balasan) {
                // Balasan yang benar adalah halaman ini lagi; selain itu berarti dialihkan, misalnya ke halaman masuk
                if (typeof balasan !== 'string' || balasan.indexOf('id="nestable3"') < 0) return batal({ status: 401 });
                aman = potret;
                var halaman = new DOMParser().parseFromString(balasan, 'text/html');
                kunciNama(halaman);
                if (window.gambarPosisi) gambarPosisi(halaman);
                kabar.textContent = 'Tersimpan';
                setTimeout(function () { if (kabar.textContent === 'Tersimpan') kabar.textContent = ''; }, 2500);
                jadi();
            }).fail(batal);
            function batal(x) {
                daftar.innerHTML = aman; segarkan();
                el('nestable3-output').value = susunan = bacaSusunan();
                kabar.textContent = '';
                var salah = x.responseJSON && x.responseJSON.errors;
                gagal(salah ? [].concat(Object.values(salah)[0])[0] : { 0: 'Tidak ada sambungan. Perubahan belum tersimpan.', 401: 'Sesi Anda berakhir. Masuk lagi di tab lain, lalu coba lagi.', 403: 'Anda tidak punya izin mengubah menu ini.', 419: 'Sesi Anda berakhir. Muat ulang halaman ini.' }[x.status] || 'Menu gagal disimpan. Coba lagi.');
            }
        });
    }
    // Nama menu terkunci begitu ada tautan yang tersimpan, dan terbuka lagi bila semua tautannya dihapus
    function kunciNama(baru) {
        var kini = el('title-box-container'), isi = baru.getElementById('title-box-container');
        if (kini && isi && !!kini.querySelector('#nama-terkunci') !== !!isi.querySelector('#nama-terkunci')) kini.innerHTML = isi.innerHTML;
    }
    function simpan() { return rantai = rantai.catch(function () { }).then(kirim); }
    function kabarkan(pesan) { kabari(pesan, 'danger'); }

    /* ── Isian ── */
    function salah(nama, pesan) {
        modal.querySelectorAll('.susun-salah').forEach(function (p) { p.hidden = true; });
        modal.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
        if (!nama) return;
        var p = modal.querySelector('[data-salah=' + nama + ']'), i = el({ halaman: 'susun-cari', lain: 'susun-tautan', nama: 'susun-nama' }[nama]);
        p.textContent = pesan; p.hidden = false; i.classList.add('is-invalid'); i.focus();
    }
    function jenis(isi) {
        if (isi) modal.querySelector('[name=susun_jenis][value=' + isi + ']').checked = true;
        return modal.querySelector('[name=susun_jenis]:checked').value;
    }
    function aturJenis() {
        salah();
        modal.querySelectorAll('[data-untuk]').forEach(function (d) { d.hidden = d.dataset.untuk !== jenis(); });
    }
    function pilih(p) {
        terpilih = p;
        el('susun-terpilih').hidden = !p; el('susun-pencari').hidden = !!p;
        if (!p) return tampilkanHasil();
        el('susun-terpilih').querySelector('.susun-nama').textContent = p.n;
        el('susun-terpilih').querySelector('.susun-tujuan').textContent = p.j + ' · ' + p.u;
    }
    function tombolHasil(p) {
        var b = document.createElement('button'), n = document.createElement('span'), j = document.createElement('small');
        b.type = 'button'; n.textContent = p.n; j.textContent = p.j; b.append(n, j);
        b.addEventListener('click', function () {
            dikenal[p.u] = dikenal[p.u] || p;
            pilih(p); salah();
            var nama = el('susun-nama');
            if (!nama.value.trim() || nama.value === namaOtomatis) nama.value = namaOtomatis = p.n;
            nama.focus(); nama.select();
        });
        return b;
    }
    function tampilkanHasil() {
        var kata = el('susun-cari').value.trim(), kecil = kata.toLowerCase(), hasil = el('susun-hasil'), nomor = ++nomorCari;
        var cocok = pilihan.filter(function (p) { return !kecil || (p.n + ' ' + p.u).toLowerCase().indexOf(kecil) >= 0; });
        clearTimeout(jedaCari);
        hasil.textContent = '';
        cocok.forEach(function (p) { hasil.appendChild(tombolHasil(p)); });
        if (kata.length < 2) return;
        var p = document.createElement('p'); p.textContent = 'Mencari tulisan…'; hasil.appendChild(p);
        jedaCari = setTimeout(function () {
            fetch(CARI + '?q=' + encodeURIComponent(kata) + (SITUS ? '&situs=' + SITUS : ''), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw 0; return r.json(); })
                .then(function (data) {
                    if (nomor !== nomorCari) return;
                    var ada = cocok.map(function (c) { return c.u; });
                    data = data.filter(function (d) { return ada.indexOf(d.u) < 0; });
                    data.forEach(function (d) { hasil.insertBefore(tombolHasil(d), p); });
                    if (cocok.length + data.length) p.remove(); else p.textContent = 'Tidak ditemukan. Pastikan tulisannya sudah terbit, atau pakai Tautan lain.';
                })
                .catch(function () { if (nomor === nomorCari) p.textContent = 'Pencarian gagal. Periksa sambungan lalu ketik lagi.'; });
        }, 250);
    }
    /** Yang diketik orang dijadikan tautan yang benar; null bila tidak bisa dibuka. */
    function bacaTautan(t) {
        t = t.trim();
        var angka = t.replace(/[\s().-]/g, '');
        if (/^(\+?62|0)8\d{7,12}$/.test(angka)) return 'https://wa.me/62' + angka.replace(/^(\+?62|0)/, '');
        if (/^[^\s@\/:]+@[^\s@\/]+\.[a-z]{2,}$/i.test(t)) return 'mailto:' + t;
        if (!t || /\s/.test(t) || /^(javascript|data|vbscript):/i.test(t)) return null;
        if (/^(https?:\/\/.|mailto:.|tel:.|sms:.|\/|#)/i.test(t)) return t;
        if (/^[a-z][a-z0-9+.-]*:/i.test(t) && !/^[\w.-]+:\d/.test(t)) return null;
        return /^([\w-]+\.)+[a-z]{2,}(:\d+)?([\/?#]|$)/i.test(t) ? 'https://' + t : '/' + t;
    }
    function artikan() {
        var t = el('susun-tautan').value, a = t.trim() ? bacaTautan(t) : '';
        el('susun-arti').textContent = a ? 'Akan membuka ' + lengkap(a) : 'Bisa alamat situs, nomor WhatsApp, atau email.';
    }
    function isiInduk(li, indukKini) {
        var s = el('susun-induk'), butuh = li ? tinggi(li) : 1;
        s.textContent = '';
        s.add(new Option('Menu utama', '0'));
        (function telusuri(barisan, dalam) {
            barisan.forEach(function (x) {
                if (x === li) return;
                if (dalam + butuh <= DALAM) s.add(new Option('\u00a0\u00a0\u00a0'.repeat(dalam - 1) + 'Di dalam ' + nilai(x, 'name'), x.dataset.id));
                telusuri(anak(x), dalam + 1);
            });
        })(utama(), 1);
        s.value = indukKini || '0';
    }
    function aturIkon(isi) { el('susun-ikon-nilai').value = isi || ''; isiIkon(el('susun-gambar'), isi); el('susun-tanpa-ikon').hidden = !el('susun-gambar').children.length; }
    function daftarIkon() {
        var kata = el('susun-cari-ikon').value.trim().toLowerCase(), wadah = el('susun-ikon-daftar');
        wadah.textContent = '';
        function tombol(kelas, ket, teks) {
            var b = document.createElement('button'), i = document.createElement('i');
            b.type = 'button'; b.title = ket; b.setAttribute('aria-label', 'Ikon ' + ket); i.className = kelas; b.append(i);
            if (teks) { b.className = 'pakai'; b.append(teks); }
            b.addEventListener('click', function () { aturIkon(kelas); bukaIkon(false); el('susun-pilih-ikon').focus(); });
            wadah.appendChild(b);
        }
        if (/^(fa|fas|far|fab|fa-solid|fa-regular|fa-brands) fa-[a-z0-9-]+$/.test(kata)) tombol(kata, kata, ' Pakai ' + kata);
        Object.keys(IKON).forEach(function (n) {
            if (!kata || (n + ' ' + IKON[n]).indexOf(kata) >= 0) tombol((MEREK.indexOf(n) >= 0 ? 'fab' : 'fas') + ' fa-' + n, IKON[n].split(' ')[0]);
        });
        if (!wadah.children.length) { var p = document.createElement('p'); p.textContent = 'Ikon tidak ditemukan. Coba kata lain, atau tulis nama Font Awesome lengkap, misalnya fas fa-bus.'; wadah.appendChild(p); }
    }
    function bukaIkon(ya) {
        el('susun-ikon-kotak').hidden = !ya; el('susun-pilih-ikon').setAttribute('aria-expanded', ya ? 'true' : 'false');
        if (ya) { el('susun-cari-ikon').value = ''; daftarIkon(); el('susun-cari-ikon').focus(); }
    }

    function bukaIsian(li, induk) {
        diubah = li || null;
        asal = li ? nilai(li, 'link') : '';
        var a = rapikan(asal), kenal = dikenal[a], j = li ? (tanpaTujuan(a) ? 'kosong' : kenal ? 'halaman' : 'lain') : 'halaman';
        el('susun-judul-form').textContent = li ? 'Ubah menu' : (induk !== '0' ? 'Tambah submenu' : 'Tambah menu');
        el('susun-simpan').textContent = li ? 'Simpan' : 'Tambahkan';
        el('susun-nama').value = li ? nilai(li, 'name') : '';
        namaOtomatis = kenal ? kenal.n : '';
        el('susun-tautan').value = j === 'lain' ? asal : '';
        el('susun-cari').value = '';
        el('susun-ket').value = li ? nilai(li, 'description') : '';
        aturIkon(li ? nilai(li, 'icon') : '');
        bukaIkon(false);
        el('susun-lanjut').open = !!(el('susun-ket').value || el('susun-gambar').children.length);
        isiInduk(li, li ? (li.parentNode === daftar ? '0' : li.parentNode.closest('li.dd-item').dataset.id) : induk);
        jenis(j); aturJenis(); pilih(j === 'halaman' && kenal ? kenal : null); artikan();
        $(modal).modal('show');
    }
    function nomorBaru() {
        var n;
        do { n = Date.now().toString().slice(-6) + Math.floor(Math.random() * 900 + 100); } while (dd.querySelector('li.dd-item[data-id="' + n + '"]'));
        return n;
    }
    function taruh(li, induk) {
        var wadah = daftar, p = induk !== '0' && dd.querySelector('li.dd-item[data-id="' + CSS.escape(induk) + '"]');
        if (p) {
            wadah = p.querySelector(':scope > ol.dd-list');
            if (!wadah) { wadah = document.createElement('ol'); wadah.className = 'dd-list'; p.appendChild(wadah); }
            $(dd).data('nestable').expandItem($(p));
        }
        if (li.parentNode !== wadah) wadah.appendChild(li);
        nilai(li, 'parent', p ? induk : '0');
    }

    el('susun-form').addEventListener('submit', function (e) {
        e.preventDefault();
        if (sibuk) return;
        var j = jenis(), tautan;
        if (j === 'halaman') { if (!terpilih) return salah('halaman', 'Pilih dulu halaman yang dibuka.'); tautan = terpilih.u; }
        else if (j === 'lain') { tautan = bacaTautan(el('susun-tautan').value); if (!tautan) return salah('lain', 'Alamat ini tidak bisa dibuka. Contoh yang benar: https://contoh.com'); }
        else tautan = diubah && tanpaTujuan(asal) ? asal : '#';
        var nama = el('susun-nama').value.replace(/<[^>]*>/g, '').trim(); // server juga membuang tag
        if (!nama) return salah('nama', 'Isi nama menunya.');
        // Alamat yang tidak diubah disimpan persis seperti semula
        if (diubah && rapikan(asal) === rapikan(tautan)) tautan = asal;
        salah();

        var li = diubah || el('susun-cetakan').content.firstElementChild.cloneNode(true), id = diubah ? li.dataset.id : nomorBaru();
        if (!diubah) { li.dataset.id = id; nilai(li, 'id', id); }
        nilai(li, 'name', nama); nilai(li, 'link', tautan); nilai(li, 'description', el('susun-ket').value.trim()); nilai(li, 'icon', el('susun-ikon-nilai').value.trim());
        taruh(li, el('susun-induk').value);
        segarkan();

        var tombol = el('susun-simpan'), teks = tombol.textContent, baru = !diubah;
        sibuk = tombol.disabled = true; tombol.textContent = 'Menyimpan…';
        simpan().then(function () {
            $(modal).modal('hide');
            var x = dd.querySelector('li.dd-item[data-id="' + CSS.escape(id) + '"]');
            if (x) { x.classList.add('baru'); x.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); setTimeout(function () { x.classList.remove('baru'); }, 2000); }
            kabari(baru ? 'Menu ditambahkan.' : 'Menu diperbarui.', 'success');
        }, function (pesan) {
            // Susunannya sudah dikembalikan, jadi baris yang diubah dicari lagi; isiannya tetap ada untuk dicoba lagi
            if (diubah) diubah = dd.querySelector('li.dd-item[data-id="' + CSS.escape(id) + '"]');
            kabarkan(pesan);
        }).then(function () { sibuk = tombol.disabled = false; tombol.textContent = teks; });
    });

    /* ── Peristiwa ── */
    form.addEventListener('click', function (e) { if (e.target.closest('[data-susun-tambah]') && siapkanNama()) bukaIsian(null, '0'); });
    // Tautan pertama ikut menyimpan menunya, jadi menu baru perlu nama lebih dulu. Bila kosong, dipakai nama posisinya.
    function siapkanNama() {
        var judul = el('judul-menu'), posisi = form.querySelector('[name=posisi_menu]:checked'), huruf = function (t) { return t.replace(/\s+/g, '').length; };
        if (!judul || huruf(judul.value) >= 5) return true;
        if (!judul.value.trim() && posisi && posisi.value !== '__lain' && huruf(posisi.value) >= 5) {
            judul.value = (posisi.value.charAt(0).toUpperCase() + posisi.value.slice(1)).replace(/[-_]/g, ' ');
            return true;
        }
        judul.focus();
        kabari('Isi nama menunya dulu, minimal 5 huruf.', 'warning');
        return false;
    }
    dd.addEventListener('click', function (e) {
        var t = e.target.closest('[data-mnu]'), li = t && t.closest('li.dd-item');
        if (!li || !t.matches('button')) { if (e.target.closest('button[data-action]')) setTimeout(labelLipat); return; }
        if (t.dataset.mnu === 'ubah') return bukaIsian(li);
        if (t.dataset.mnu === 'sub') return bukaIsian(null, li.dataset.id);
        var n = li.querySelectorAll('li.dd-item').length;
        konfirmasi({ title: 'Hapus menu "' + nilai(li, 'name') + '"?', text: (n ? n + ' submenu di dalamnya ikut terhapus. ' : '') + 'Isi halamannya tetap ada.', confirmButtonText: 'Ya, hapus' }, function (ya) {
            if (!ya || !li.isConnected) return;
            li.remove(); segarkan();
            simpan().then(function () { kabari('Menu dihapus.', 'success'); }, kabarkan);
        });
    });
    el('susun-lipat').addEventListener('click', function () {
        $(dd).nestable(dd.querySelector('li.dd-item:not(.dd-collapsed) > button[data-action]') ? 'collapseAll' : 'expandAll');
        labelLipat();
    });
    modal.querySelectorAll('[name=susun_jenis]').forEach(function (r) { r.addEventListener('change', aturJenis); });
    ['susun-cari', 'susun-tautan', 'susun-nama'].forEach(function (n) { el(n).addEventListener('input', function () { if (this.classList.contains('is-invalid')) salah(); }); });
    el('susun-cari').addEventListener('input', tampilkanHasil);
    el('susun-cari').addEventListener('keydown', function (e) {
        var b = el('susun-hasil').querySelector('button');
        if (e.key === 'Enter') { e.preventDefault(); if (b && this.value.trim()) b.click(); }
        if (e.key === 'ArrowDown' && b) { e.preventDefault(); b.focus(); }
    });
    el('susun-hasil').addEventListener('keydown', function (e) {
        var b = document.activeElement, ke = e.key === 'ArrowDown' ? b.nextElementSibling : e.key === 'ArrowUp' ? b.previousElementSibling || el('susun-cari') : null;
        if (ke) { e.preventDefault(); ke.focus(); }
    });
    el('susun-ganti').addEventListener('click', function () { pilih(null); el('susun-cari').focus(); });
    el('susun-tautan').addEventListener('input', artikan);
    el('susun-pilih-ikon').addEventListener('click', function () { bukaIkon(el('susun-ikon-kotak').hidden); });
    el('susun-cari-ikon').addEventListener('input', daftarIkon);
    el('susun-cari-ikon').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    el('susun-tanpa-ikon').addEventListener('click', function () { aturIkon(''); el('susun-pilih-ikon').focus(); });
    // Media Manager mengisi nilainya lewat jQuery
    $('#susun-ikon-nilai').on('input change', function () { aturIkon(this.value); });
    $(modal).on('shown.bs.modal', function (e) { if (e.target === modal) (jenis() === 'halaman' && !terpilih ? el('susun-cari') : el('susun-nama')).focus(); });

    $(dd).nestable({ group: 1, maxDepth: DALAM }).on('change', function (e) {
        e.stopPropagation(); // disimpan di sini, jadi formulirnya tidak ikut ditandai belum disimpan
        if (bacaSusunan() === susunan) return;
        segarkan();
        simpan().catch(kabarkan);
    });
    segarkan();
    aman = daftar.innerHTML;
    el('nestable3-output').value = susunan = bacaSusunan();
})();
</script>
@endpush
