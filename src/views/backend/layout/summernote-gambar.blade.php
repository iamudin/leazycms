{{-- Edit gambar di editor: ganti dari pustaka media, keterangan, dan teks pengganti. Gayanya memakai .ai-dlg dari summernote-ai. --}}
<style>
    .gbr-atas { display: flex; gap: 16px; align-items: center; margin-bottom: 18px; }
    .gbr-lihat { flex: 0 0 200px; display: flex; align-items: center; justify-content: center; height: 130px; border: 1px solid #dbe2ea; border-radius: 10px; background: #f1f5f9; overflow: hidden; color: #556274; font-size: 13.5px; text-align: center; }
    .gbr-lihat img { max-width: 100%; max-height: 100%; object-fit: contain; }
    .gbr-aksi { min-width: 0; } .gbr-aksi p { overflow-wrap: anywhere; }
    @media (max-width: 575px) { .gbr-atas { flex-direction: column; align-items: stretch; } .gbr-lihat { flex-basis: auto; height: 170px; } .gbr-aksi .ai-btn { width: 100%; } }
</style>
<div class="modal fade ai-dlg" id="editImageModal" tabindex="-1" role="dialog" aria-labelledby="editImageLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" style="max-width:620px" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editImageLabel"><i class="fa fa-picture-o" style="color:#2563eb" aria-hidden="true"></i>Edit gambar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="ai-pesan" id="gbr-pesan" role="alert" hidden></p>
                <div class="gbr-atas">
                    <div class="gbr-lihat"><img id="gbr-img" alt=""><span id="gbr-gagal" hidden>Gambar tidak bisa dimuat</span></div>
                    <div class="gbr-aksi">
                        <button type="button" class="ai-btn" id="gbr-ganti"><i class="fa fa-exchange" style="color:#2563eb" aria-hidden="true"></i> Ganti gambar</button>
                        <p class="ai-ket" id="gbr-nama"></p>
                    </div>
                </div>
                <div class="ai-isi"><label for="edit-image-caption">Keterangan di bawah gambar</label><input type="text" id="edit-image-caption" maxlength="300" placeholder="Contoh: Murid kelas 1 di hari pertama sekolah">
                    <p class="ai-ket">Kosongkan bila tidak perlu keterangan.</p></div>
                <div class="ai-isi"><label for="edit-image-alt">Penjelasan isi gambar</label><input type="text" id="edit-image-alt" maxlength="250" placeholder="Contoh: Empat murid duduk membaca buku">
                    <p class="ai-ket">Tidak tampil di halaman. Dipakai Google dan pembaca tunanetra untuk mengenali gambarnya.</p></div>
                <details id="gbr-luar" style="margin-bottom:0"><summary>Pakai gambar dari alamat lain</summary>
                    <div class="ai-isi" style="margin-bottom:0"><label for="edit-image-url">Alamat gambar</label><input type="text" id="edit-image-url" inputmode="url" placeholder="https://" autocomplete="off"></div></details>
            </div>
            <div class="modal-footer">
                <button type="button" class="ai-btn ai-kanan" data-dismiss="modal">Batal</button>
                <button type="button" class="ai-btn ai-btn--utama" id="btnSaveImageEdit">Simpan</button>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
(function () {
    var id = function (x) { return document.getElementById(x); }, dlg = id('editImageModal'), gambar = null, alamat = '', kembali = false;
    var BAWAAN = 'Keterangan gambar', JENIS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    var ctx = function () { return $('#editor').data('summernote'); };
    var sah = function (u) { return /^(https?:\/\/|\/)[^\s"'<>]+$/i.test(u); };

    function pesan(t) { id('gbr-pesan').textContent = t; id('gbr-pesan').hidden = !t; }
    function tampil(src) {
        alamat = src;
        id('gbr-gagal').hidden = true; id('gbr-img').hidden = false;
        id('gbr-img').src = src;
        var nama = src.split('?')[0].split('/').pop();
        try { nama = decodeURIComponent(nama); } catch (e) { }
        id('gbr-nama').textContent = /^data:/.test(src) ? '' : nama;
        id('edit-image-url').value = /^data:/.test(src) ? '' : src;
    }
    id('gbr-img').addEventListener('error', function () { this.hidden = true; id('gbr-gagal').hidden = false; });

    function terapkan(img, src, alt, ket) {
        var c = ctx(), isi = c.layoutInfo.editable[0], riwayat = c.modules.editor.history;
        var catat = function () { var r = riwayat.stack[riwayat.stackOffset]; if (!r || r.contents !== isi.innerHTML) riwayat.recordUndo(); };
        catat();
        if (src !== img.getAttribute('src')) {
            img.setAttribute('src', src);
            /* Ukuran tinggi milik gambar lama membuat gambar baru gepeng */
            ['srcset', 'sizes', 'height', 'data-filename'].forEach(function (a) { img.removeAttribute(a); });
            img.style.height = 'auto';
            if (!img.style.maxWidth) img.style.maxWidth = '100%';
        }
        if (alt !== null) img.setAttribute('alt', alt);
        if (ket !== null) {
            var fig = img.closest('figure'), cap = fig && fig.querySelector('figcaption');
            if (!ket) { if (cap) cap.remove(); }
            else if (!cap || cap.textContent.trim() !== ket) {
                if (!fig) {
                    var bungkus = img.parentNode.tagName === 'A' && img.parentNode.children.length === 1 && !img.parentNode.textContent.trim() ? img.parentNode : img;
                    var blok = bungkus;
                    while (blok.parentNode !== isi && !/^(TD|TH|LI|BLOCKQUOTE|DIV)$/.test(blok.parentNode.tagName)) blok = blok.parentNode;
                    fig = document.createElement('figure');
                    fig.setAttribute('style', 'text-align: center; margin: 10px 0;');
                    blok.parentNode.insertBefore(fig, blok.nextSibling);
                    fig.appendChild(bungkus);
                    if (blok !== bungkus && !blok.textContent.trim() && !blok.querySelector('img,iframe,video,table')) blok.remove();
                    if (!fig.nextElementSibling) { var p = document.createElement('p'); p.innerHTML = '<br>'; fig.parentNode.insertBefore(p, fig.nextSibling); }
                }
                if (!cap) { cap = document.createElement('figcaption'); cap.setAttribute('style', 'font-style: italic; color: #666;'); fig.appendChild(cap); }
                var kecil = document.createElement('small');
                kecil.textContent = ket;
                cap.replaceChildren(kecil);
            }
        }
        catat();
        c.invoke('imagePopover.hide'); c.invoke('handle.hide');
        c.triggerEvent('change', isi.innerHTML, c.layoutInfo.editable);
    }

    function pilihan(img) {
        if (img && img.isConnected && img.closest('.note-editable')) return img;
        kabari('Klik gambarnya dulu', 'warning');
        return null;
    }
    window.editGambar = function (img) {
        if (!(gambar = pilihan(img))) return;
        var fig = gambar.closest('figure'), cap = fig && fig.querySelector('figcaption'), ket = cap ? cap.textContent.trim() : '';
        pesan('');
        id('gbr-luar').open = false;
        tampil(gambar.getAttribute('src') || '');
        id('edit-image-alt').value = gambar.getAttribute('alt') || '';
        id('edit-image-caption').value = ket === BAWAAN ? '' : ket;
        $(dlg).modal('show');
    };
    /* Langsung dari tombol di gambarnya, keterangan yang ada tidak berubah */
    window.gantiGambar = function (img) {
        if (!(img = pilihan(img))) return;
        window.pilihMedia({ jenis: JENIS, terpilih: function (url) { if (img.isConnected) terapkan(img, url, null, null); } });
    };

    id('gbr-ganti').addEventListener('click', function () {
        /* Kedua dialog tidak ditumpuk: yang ini ditutup dulu, lalu dibuka lagi setelah gambarnya dipilih atau dibatalkan */
        kembali = true;
        $(dlg).modal('hide');
    });
    $(dlg).on('hidden.bs.modal', function () {
        if (!kembali) return;
        kembali = false;
        window.pilihMedia({ jenis: JENIS, terpilih: function (url) { pesan(''); tampil(url); }, tutup: function () { $(dlg).modal('show'); } });
    });
    id('edit-image-url').addEventListener('change', function () { var u = this.value.trim(); if (sah(u)) { pesan(''); tampil(u); } });
    id('btnSaveImageEdit').addEventListener('click', function () {
        var u = id('edit-image-url').value.trim();
        if (u && u !== alamat) {
            if (!sah(u)) { id('gbr-luar').open = true; pesan('Alamat gambarnya belum benar. Awali dengan https://'); return; }
            alamat = u;
        }
        if (gambar && gambar.isConnected) terapkan(gambar, alamat, id('edit-image-alt').value.trim(), id('edit-image-caption').value.trim());
        $(dlg).modal('hide');
    });
    dlg.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); if (e.target.id === 'edit-image-url') e.target.dispatchEvent(new Event('change')); id('btnSaveImageEdit').click(); } });
})();
</script>
