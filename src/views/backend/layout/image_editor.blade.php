{{--
    Editor gambar bersama untuk modal pemilih media dan Media Manager.
    Pasang di dalam .modal-content, setelah jQuery dimuat, lalu panggil saat modalnya sudah tampil:
    GambarEditor.buka({ id, file_name, url?, can_delete }, { terpasang: function (res, media) {}, tutup: function () {} });
--}}
<style>
    #gm-edit .gm-kepala { display: flex; align-items: center; gap: 14px; padding: 14px 20px; border-bottom: 1px solid #e8edf3; background: #fff; flex-shrink: 0; }
    #gm-edit .modal-title { font-size: 16px; font-weight: 700; color: #0f172a; line-height: 1.3; }
    #gm-edit .gm-ket { font-size: 11px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    #gm-edit .gm-tutup { width: 34px; height: 34px; border: 0; border-radius: 9px; background: #f1f5f9; color: #475569; transition: all .15s; }
    #gm-edit .gm-kaki { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 14px; padding: 12px 20px; border-top: 1px solid #e8edf3; background: #fff; font-size: 13px; flex-shrink: 0; }
    #gm-edit .gm-kaki .btn { border-radius: 9px; font-size: 13px; font-weight: 600; padding: 7px 16px; }
    #gm-edit { display: flex; flex-direction: column; min-height: 0; flex: 1 1 auto; }
    #gm-edit .gm-kepala { flex-wrap: nowrap; }
    #gm-edit .gm-tutup { margin: 0; flex-shrink: 0; }
    #gm-edit .ge-kembali:hover { background: #dbeafe; color: #2563eb; }
    .ge-badan { display: flex; flex: 0 1 560px; min-height: 0; }
    .ge-kanvas { position: relative; flex: 1 1 0; min-width: 0; padding: 14px; background: #0f172a; overflow: hidden; }
    .ge-gambar { height: 100%; }
    .ge-gambar > img { display: block; max-width: 100%; opacity: 0; }
    .ge-gambar .cropper-canvas img, .ge-gambar .cropper-view-box img { filter: var(--ge-saring, none); }
    .ge-muat { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #fff; }
    .ge-alat { flex: 0 0 290px; overflow-y: auto; border-left: 1px solid #e8edf3; background: #fff; }
    .ge-kelompok { padding: 14px 16px; }
    .ge-kelompok + .ge-kelompok { border-top: 1px solid #eef2f7; }
    .ge-kelompok > b { display: block; margin-bottom: 8px; font-size: 12px; color: #0f172a; }
    .ge-rasio { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
    .ge-putar { display: grid; grid-template-columns: repeat(6, 1fr); gap: 6px; }
    .ge-rasio button, .ge-putar button { height: 32px; padding: 0; border: 1px solid #dbe2ea; border-radius: 8px; background: #fff; color: #475569; font-size: 12px; font-weight: 600; transition: all .15s; }
    .ge-rasio button:hover, .ge-putar button:hover { border-color: #93c5fd; color: #2563eb; background: #f0f7ff; }
    .ge-rasio button[aria-pressed="true"] { background: #2563eb; border-color: #2563eb; color: #fff; }
    .ge-geser { display: grid; grid-template-columns: 1fr auto; margin: 0 0 8px; font-size: 12px; color: #475569; }
    .ge-putar + .ge-geser { margin-top: 12px; }
    .ge-geser:last-child { margin-bottom: 0; }
    .ge-geser .fa { width: 16px; color: #64748b; }
    .ge-geser output { font-weight: 600; color: #0f172a; }
    .ge-geser input { grid-column: 1 / -1; width: 100%; margin: 4px 0 0; accent-color: #2563eb; }
    .ge-ukuran { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; font-size: 13px; color: #475569; }
    .ge-ukuran input { width: 96px; border-radius: 8px; }

    @media (max-width: 767px) {
        #gm-edit .gm-kepala { padding: 12px 14px; gap: 10px; }
        #gm-edit .gm-kaki { padding: 10px 14px; }
        #gm-edit { height: calc(100vh - 16px); }
        .ge-badan { flex-direction: column; flex: 1 1 0; }
        .ge-kanvas { flex: 0 0 42%; padding: 10px; }
        .ge-alat { flex: 1 1 0; min-height: 0; border-left: 0; }
        .ge-kelompok { padding: 12px 14px; }
        #gm-edit .gm-kaki small { display: none; }
        .ge-simpan { display: flex; gap: 8px; width: 100%; }
        .ge-simpan .btn { flex: 1; padding: 8px 6px; white-space: nowrap; }
    }
</style>
<div id="gm-edit" role="region" aria-label="Edit gambar">
    <div class="gm-kepala">
        <button type="button" class="gm-tutup ge-kembali" title="Kembali" aria-label="Kembali"><i class="fa fa-arrow-left"></i></button>
        <div style="min-width:0; flex:1">
            <h5 class="modal-title">Edit Gambar</h5>
            <div class="gm-ket" id="ge-nama"></div>
        </div>
        <button type="button" class="btn btn-sm btn-light border" id="ge-reset" style="border-radius:9px"><i class="fa fa-refresh"></i> Ulangi</button>
    </div>
    <div class="ge-badan">
        <div class="ge-kanvas">
            <div class="ge-muat"><i class="fa fa-spinner fa-spin fa-2x"></i></div>
            <div class="ge-gambar"></div>
        </div>
        <div class="ge-alat">
            <div class="ge-kelompok">
                <b>Rasio potongan</b>
                <div class="ge-rasio" role="group" aria-label="Rasio potongan"><button type="button" data-rasio="bebas" aria-pressed="true">Bebas</button><button type="button" data-rasio="asli" aria-pressed="false">Asli</button><button type="button" data-rasio="1" aria-pressed="false">1:1</button><button type="button" data-rasio="1.3333333" aria-pressed="false">4:3</button><button type="button" data-rasio="1.5" aria-pressed="false">3:2</button><button type="button" data-rasio="1.7777778" aria-pressed="false">16:9</button><button type="button" data-rasio="0.75" aria-pressed="false">3:4</button><button type="button" data-rasio="0.5625" aria-pressed="false">9:16</button></div>
            </div>
            <div class="ge-kelompok">
                <b>Putar &amp; balik</b>
                <div class="ge-putar">
                    <button type="button" data-aksi="kiri" title="Putar 90° ke kiri" aria-label="Putar 90 derajat ke kiri"><i class="fa fa-undo"></i></button>
                    <button type="button" data-aksi="kanan" title="Putar 90° ke kanan" aria-label="Putar 90 derajat ke kanan"><i class="fa fa-repeat"></i></button>
                    <button type="button" data-aksi="balik-x" title="Balik kiri-kanan" aria-label="Balik kiri-kanan"><i class="fa fa-arrows-h"></i></button>
                    <button type="button" data-aksi="balik-y" title="Balik atas-bawah" aria-label="Balik atas-bawah"><i class="fa fa-arrows-v"></i></button>
                    <button type="button" data-aksi="besar" title="Perbesar" aria-label="Perbesar"><i class="fa fa-search-plus"></i></button>
                    <button type="button" data-aksi="kecil" title="Perkecil" aria-label="Perkecil"><i class="fa fa-search-minus"></i></button>
                </div>
                <label class="ge-geser"><span><i class="fa fa-sliders"></i> Luruskan</span><output id="ge-miring-nilai">0°</output>
                    <input type="range" id="ge-miring" min="-45" max="45" step="1" value="0" data-satuan="°"></label>
            </div>
            <div class="ge-kelompok">
                <b>Warna</b>
                <label class="ge-geser"><span><i class="fa fa-sun-o"></i> Kecerahan</span><output id="ge-terang-nilai">0</output>
                    <input type="range" id="ge-terang" min="-50" max="50" step="1" value="0" data-satuan=""></label>
                <label class="ge-geser"><span><i class="fa fa-adjust"></i> Kontras</span><output id="ge-kontras-nilai">0</output>
                    <input type="range" id="ge-kontras" min="-50" max="50" step="1" value="0" data-satuan=""></label>
                <label class="ge-geser"><span><i class="fa fa-tint"></i> Kepekatan warna</span><output id="ge-warna-nilai">0</output>
                    <input type="range" id="ge-warna" min="-100" max="100" step="1" value="0" data-satuan=""></label>
            </div>
            <div class="ge-kelompok">
                <b>Ukuran hasil</b>
                <div class="ge-ukuran">
                    <input type="number" id="ge-lebar" class="form-control form-control-sm" min="1" max="2560" inputmode="numeric" aria-label="Lebar hasil dalam piksel">
                    <span>× <span id="ge-tinggi">-</span> px</span>
                </div>
                <small class="text-muted">Isi lebarnya, tinggi mengikuti. Maksimal 2560 px.</small>
            </div>
        </div>
    </div>
    <div class="gm-kaki">
        <small class="text-muted" id="ge-catatan" style="flex:1 1 220px"></small>
        <div class="ml-auto ge-simpan">
            <button type="button" class="btn btn-light border" data-simpan="overwrite" disabled><i class="fa fa-save mr-1"></i> Timpa asli</button>
            <button type="button" class="btn btn-primary" data-simpan="new" disabled><i class="fa fa-check mr-1"></i> Simpan salinan</button>
        </div>
    </div>
</div>
<script>
    window.GambarEditor = (function ($) {
    /* ===== Editor gambar ===== */
    let ge = null; /* gambar yang sedang diedit */

    function geMuatAlat() {
        if (!document.getElementById('ge-gaya')) $('<link rel="stylesheet" id="ge-gaya">').attr('href', '{{ url("backend/css/cropper.min.css") }}').appendTo('head');
        if (window.Cropper) return Promise.resolve();
        return new Promise(function (jadi, gagal) {
            let s = document.createElement('script');
            s.src = '{{ url("backend/js/plugins/cropper.min.js") }}';
            s.onload = function () { window.Cropper ? jadi() : gagal(); };
            s.onerror = gagal;
            document.head.appendChild(s);
        });
    }

    function geBuka(media, opsi) {
        if (!media || ge) return;
        let sesi = ge = { media: media, opsi: opsi, dasar: 0, x: 1, y: 1, rasio: NaN, asli: false, ubah: false, simpan: false, crop: null };
        $('#ge-nama').text(media.file_name).attr('title', media.file_name);
        $('#gm-edit [data-simpan="overwrite"]').toggle(media.can_delete !== false);
        $('#ge-catatan').text(media.can_delete === false ? 'Gambar ini diunggah pengguna lain, jadi hasilnya disimpan sebagai salinan.'
            : 'Timpa asli mengubah gambar ini di semua halaman yang memakainya.');
        geNilaiAwal();
        geTerubah(false);
        $('.ge-muat').show().html('<i class="fa fa-spinner fa-spin fa-2x"></i>');
        $('#gm-edit .ge-kembali').trigger('focus');

        let gagal = function () {
            if (ge === sesi) $('.ge-muat').show().html('<span class="px-3 text-center">Gambar tidak bisa dimuat untuk diedit.</span>');
        };
        let img = new Image();
        img.onerror = gagal;
        img.onload = function () {
            geMuatAlat().then(function () {
                if (ge !== sesi) return;
                $('.ge-gambar').empty().append(img);
                sesi.crop = new Cropper(img, {
                    viewMode: 1, dragMode: 'move', autoCropArea: 1, restore: false, checkCrossOrigin: false, toggleDragModeOnDblclick: false,
                    ready: function () { if (ge !== sesi) return; $('.ge-muat').hide(); gePas(); },
                    crop: function () { geUkuran(); },
                    cropend: function () { geTerubah(true); },
                    zoom: function () { geTerubah(true); }
                });
            }).catch(gagal);
        };
        let alamat = new URL(media.url ? media.url.split('?')[0] : '{{ url("media") }}/' + encodeURIComponent(media.file_name), location.href);
        if (alamat.origin !== location.origin) img.crossOrigin = 'anonymous'; /* berkas milik domain tenant */
        alamat.searchParams.set('t', Date.now());
        img.src = alamat.href;
    }

    function geNilaiAwal() {
        $('#gm-edit input[type="range"]').val(0).each(function () { $('#' + this.id + '-nilai').text('0' + this.dataset.satuan); });
        $('.ge-rasio button').each(function () { this.setAttribute('aria-pressed', this.dataset.rasio === 'bebas'); });
        $('#ge-lebar').val('').removeData('isi');
        $('#ge-tinggi').text('-');
        $('.ge-gambar').css('--ge-saring', 'none');
    }

    function geTerubah(ya) {
        ge.ubah = ya;
        $('#gm-edit [data-simpan], #ge-reset').prop('disabled', !ya);
    }

    /* Tampilkan gambar utuh, lalu pasang kotak potong terbesar yang tidak memuat sudut kosong */
    function gePas() {
        let c = ge.crop, miring = Number($('#ge-miring').val()), sudut = Math.abs(miring) * Math.PI / 180, tegak = ge.dasar % 180 !== 0;
        c.clear();
        c.rotateTo(ge.dasar + miring);
        let wadah = c.getContainerData(), kanvas = c.getCanvasData();
        let skala = Math.min(wadah.width / kanvas.naturalWidth, wadah.height / kanvas.naturalHeight);
        let lebar = kanvas.naturalWidth * skala, tinggi = kanvas.naturalHeight * skala;
        c.setCanvasData({ width: lebar, left: (wadah.width - lebar) / 2, top: (wadah.height - tinggi) / 2 });

        let g = c.getImageData(), gl = (tegak ? g.naturalHeight : g.naturalWidth) * skala, gt = (tegak ? g.naturalWidth : g.naturalHeight) * skala;
        let r = ge.asli ? gl / gt : (ge.rasio || gl / gt), cos = Math.cos(sudut), sin = Math.sin(sudut);
        let t = Math.min(gl / (r * cos + sin), gt / (r * sin + cos));
        c.crop();
        c.setAspectRatio(ge.asli ? r : ge.rasio);
        c.setCropBoxData({ left: (wadah.width - r * t) / 2, top: (wadah.height - t) / 2, width: r * t, height: t });
        geUkuran();
    }

    /* Lebar mengikuti potongan, kecuali sudah diisi sendiri */
    function geUkuran() {
        if (!ge || !ge.crop) return;
        let d = ge.crop.getData(), kolom = $('#ge-lebar');
        if (!d.width || !d.height) return;
        let batas = Math.min(2560, Math.floor(2560 * d.width / d.height));
        if (!kolom.data('isi')) kolom.val(Math.max(1, Math.min(batas, Math.round(d.width))));
        let lebar = Math.max(1, Math.min(batas, parseInt(kolom.val(), 10) || Math.round(d.width)));
        ge.lebar = lebar;
        $('#ge-tinggi').text(Math.max(1, Math.floor(lebar * d.height / d.width)));
    }

    function geWarna() {
        return { terang: 1 + $('#ge-terang').val() / 100, kontras: 1 + $('#ge-kontras').val() / 100, warna: 1 + $('#ge-warna').val() / 100 };
    }

    /* Hitungan sama dengan filter CSS di pratinjau; dihitung sendiri karena Safari tidak mendukung ctx.filter */
    function geWarnai(kanvas) {
        let w = geWarna();
        if (w.terang === 1 && w.kontras === 1 && w.warna === 1) return;
        let ctx = kanvas.getContext('2d'), data = ctx.getImageData(0, 0, kanvas.width, kanvas.height), p = data.data, s = w.warna;
        let peta = new Float32Array(256);
        for (let i = 0; i < 256; i++) peta[i] = Math.max(0, Math.min(255, (Math.min(255, i * w.terang) - 127.5) * w.kontras + 127.5));
        for (let i = 0; i < p.length; i += 4) {
            let r = peta[p[i]], g = peta[p[i + 1]], b = peta[p[i + 2]], abu = (0.213 * r + 0.715 * g + 0.072 * b) * (1 - s);
            p[i] = abu + s * r;
            p[i + 1] = abu + s * g;
            p[i + 2] = abu + s * b;
        }
        ctx.putImageData(data, 0, 0);
    }

    function geTutup() {
        if (!ge) return;
        let opsi = ge.opsi;
        if (ge.crop) ge.crop.destroy();
        ge = null;
        $('.ge-gambar').empty();
        opsi.tutup();
    }

    function geMintaTutup() {
        if (!ge || ge.simpan) return;
        if (!ge.ubah) return geTutup();
        konfirmasi({ title: 'Buang perubahan gambar?', text: 'Hasil edit belum disimpan.', confirmButtonText: 'Ya, buang', cancelButtonText: 'Lanjut edit', bahaya: true }, function (ya) { if (ya) geTutup(); });
    }

    function geSimpan(cara, tombol) {
        if (!ge || !ge.crop || ge.simpan) return;
        let sesi = ge, media = sesi.media, isiTombol = tombol.html(), jpg = /\.jpe?g$/i.test(media.file_name);
        let selesai = function (pesan) {
            sesi.simpan = false;
            tombol.html(isiTombol);
            if (ge === sesi) $('#gm-edit [data-simpan], #ge-reset').prop('disabled', false);
            if (pesan) kabari(pesan, 'danger');
        };
        sesi.simpan = true;
        $('#gm-edit [data-simpan], #ge-reset').prop('disabled', true);
        tombol.html('<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan');

        let kanvas = null;
        try {
            kanvas = sesi.crop.getCroppedCanvas({ width: sesi.lebar, imageSmoothingQuality: 'high', fillColor: jpg ? '#fff' : 'transparent' });
            if (kanvas) geWarnai(kanvas);
        } catch (e) { kanvas = null; }
        if (!kanvas) return selesai('Gambar tidak bisa diolah di browser ini.');

        kanvas.toBlob(function (hasil) {
            if (!hasil) return selesai('Gambar tidak bisa diolah di browser ini.');
            let data = new FormData();
            data.append('_token', $('meta[name="csrf-token"]').attr('content'));
            data.append('action', cara);
            data.append('image_file', hasil, media.file_name);
            $.ajax({
                url: '{{ route("media-manager.edit-image", "NOMOR") }}'.replace('NOMOR', media.id),
                type: 'POST', data: data, contentType: false, processData: false, dataType: 'json'
            }).done(function (res) {
                if (res.status !== 'success' || !res.file) return selesai(res.message || 'Gambar gagal disimpan.');
                sesi.opsi.terpasang(res, media);
                selesai();
                geTutup();
                kabari(res.mode === 'new' ? 'Salinan hasil edit disimpan.' : 'Gambar diperbarui.', 'success');
            }).fail(function (xhr) {
                selesai(xhr.status === 413 ? 'Ukuran hasil melebihi batas server. Kecilkan lebarnya.' : ((xhr.responseJSON && xhr.responseJSON.message) || 'Gambar gagal disimpan. Coba lagi.'));
            });
        }, jpg ? 'image/jpeg' : (/\.png$/i.test(media.file_name) ? 'image/png' : 'image/webp'), 0.92);
    }

    $('#gm-edit').on('click', '.ge-kembali', geMintaTutup)
        .on('click', '[data-simpan]', function () { geSimpan(this.dataset.simpan, $(this)); })
        .on('click', '#ge-reset', function () {
            if (!ge || !ge.crop) return;
            $.extend(ge, { dasar: 0, x: 1, y: 1, rasio: NaN, asli: false });
            geNilaiAwal();
            ge.crop.scale(1, 1);
            gePas();
            geTerubah(false);
        })
        .on('click', '.ge-rasio button', function () {
            if (!ge || !ge.crop) return;
            $('.ge-rasio button').attr('aria-pressed', 'false');
            this.setAttribute('aria-pressed', 'true');
            ge.asli = this.dataset.rasio === 'asli';
            ge.rasio = parseFloat(this.dataset.rasio); /* bebas dan asli menjadi NaN */
            gePas();
            geTerubah(true);
        })
        .on('click', '.ge-putar button', function () {
            if (!ge || !ge.crop) return;
            let aksi = this.dataset.aksi, tegak = ge.dasar % 180 !== 0;
            if (aksi === 'kiri' || aksi === 'kanan') { ge.dasar = (ge.dasar + (aksi === 'kiri' ? 270 : 90)) % 360; gePas(); }
            else if (aksi === 'besar' || aksi === 'kecil') ge.crop.zoom(aksi === 'besar' ? 0.1 : -0.1);
            else {
                /* Setelah diputar 90 derajat, sumbu gambar tertukar dengan sumbu layar */
                if ((aksi === 'balik-x') !== tegak) ge.x = -ge.x; else ge.y = -ge.y;
                ge.crop.scale(ge.x, ge.y);
            }
            geTerubah(true);
        })
        .on('input', 'input[type="range"]', function () {
            $('#' + this.id + '-nilai').text((this.value > 0 ? '+' : '') + this.value + this.dataset.satuan);
            if (!ge || !ge.crop) return;
            if (this.id === 'ge-miring') gePas();
            else { let w = geWarna(); $('.ge-gambar').css('--ge-saring', 'brightness(' + w.terang + ') contrast(' + w.kontras + ') saturate(' + w.warna + ')'); }
            geTerubah(true);
        })
        .on('input', '#ge-lebar', function () { if (!ge || !ge.crop) return; $(this).data('isi', this.value !== ''); if (this.value !== '') geUkuran(); geTerubah(true); })
        .on('change', '#ge-lebar', function () { if (!ge || !ge.crop) return; geUkuran(); this.value = ge.lebar; })
        .on('keydown', 'input', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    /* Esc atau klik di luar modal: tanya dulu, supaya hasil edit tidak hilang */
    $('#gm-edit').closest('.modal').on('hide.bs.modal', function (e) { if (ge) { e.preventDefault(); geMintaTutup(); } });

        return { buka: geBuka };
    })(jQuery);
</script>
