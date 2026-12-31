{{-- Menyimpan formulir modul tanpa memuat ulang, dipakai form biasa dan form menu. --}}
@if(\Leazycms\Web\Support\DemoMode::aktif() && !\Leazycms\Web\Support\DemoMode::milikSaya('post', $post->id))
<script>
    window.isianPratinjau = null;
    $(function () { $('.editorForm').on('submit', function (e) { e.preventDefault(); notif(@json(\Leazycms\Web\Support\DemoMode::TERKUNCI), 'warning'); }); });
</script>
@else
<script>
    $(function () {
        var form = document.querySelector('.editorForm');
        if (!form || form.dataset.siap) return;
        form.dataset.siap = '1';

        var kepala = document.getElementById('frm-kepala'), nilaiStatus = document.getElementById('frm-nilai-status');
        var menyimpan = false, disentuh = false, abaikan = false, antre = null, ubah = 0, tersimpan = 0, tunda = null;
        var belumDisimpan = function () { return document.contains(form) && ubah !== tersimpan; };
        var tandai = function () { document.getElementById('frm-belum').hidden = ubah === tersimpan; };
        var berubah = function () { if (disentuh && !abaikan) { ubah++; tandai(); jadwalkan(); } };

        // Kembali ke daftar dengan saringan terakhir
        try {
            var asal = sessionStorage.getItem('daftar:{{ get_post_type() }}'), kembali = document.getElementById('frm-kembali');
            if (asal && new URL(asal, location.origin).pathname === new URL(kembali.href).pathname) kembali.href = asal;
        } catch (e) { }

        // Isian yang diisi skrip saat halaman dibuka tidak dihitung sebagai perubahan
        ['pointerdown', 'keydown'].forEach(function (n) { document.addEventListener(n, function () { disentuh = true; }, true); });
        $(form).on('input change', function (e) { if (!$(e.target).closest('.modal, .note-modal').length) berubah(); });
        $(form).on('summernote.change', berubah);
        $(form).on('click', '.btn-remove-media, .btn-clear-gmedia, [data-hapus-baris]', berubah);
        new MutationObserver(function (m) {
            m.forEach(function (r) { r.addedNodes.forEach(function (n) { if (n.classList && n.classList.contains('gmedia-hidden')) berubah(); }); });
        }).observe(form, { childList: true, subtree: true });

        window.addEventListener('beforeunload', function (e) { if (belumDisimpan()) { e.preventDefault(); e.returnValue = ''; } });
        document.addEventListener('livewire:navigate', function (e) {
            var d = e.detail || {};
            if (d.history || !d.url || !belumDisimpan()) return;
            e.preventDefault();
            konfirmasi({ title: 'Tinggalkan halaman ini?', text: 'Perubahan yang belum disimpan akan hilang.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, tinggalkan', cancelButtonText: 'Tetap di sini' }, function (ya) {
                if (ya) { tersimpan = ubah; hapusCadangan(); Livewire.navigate(String(d.url)); }
            });
        });
        window.addEventListener('scroll', function () { kepala.classList.toggle('lekat', window.scrollY > 24); }, { passive: true });

        function aturStatus(status) {
            nilaiStatus.value = status;
            $('[data-simpan]', form).each(function () { $(this).find('span').text(this.getAttribute(status === 'publish' ? 'data-saat-terbit' : 'data-saat-draf')); });
        }
        function hapusSalah(el) { $(el).removeClass('is-invalid baris-kurang').closest('td, .form-group, [class*=col-], .editor-sidebar-card, .title-box-container, .post-url-card').find('.frm-salah').remove(); }
        $(form).on('input change', '.is-invalid, .baris-kurang', function () { hapusSalah(this); });

        function tampilkanSalah(errors, umum) {
            $('.frm-salah', form).remove(); $('.is-invalid', form).removeClass('is-invalid');
            var pertama = null, sisa = [];
            Object.keys(errors).forEach(function (k) {
                var pesan = [].concat(errors[k])[0];
                var $isian = $(form).find('[name="' + k + '"], [name="' + k + '[]"]').filter(function () { return !$(this).closest('.modal').length; }).first();
                if (!$isian.length || $isian.is('input[type=hidden]') && !$isian.closest('[class*=col-], .form-group, .title-box-container').length) { sisa.push(pesan); return; }
                $isian.addClass('is-invalid').closest('details').prop('open', true);
                var $tempat = $isian.closest('.input-group, .post-url-card'), $wadah = $isian.closest('[class*=col-], .form-group');
                var $p = $('<p class="frm-salah" role="alert"></p>').text(pesan);
                if ($isian.is('[type=radio]') && $isian.closest('fieldset').length) $isian.closest('fieldset').append($p); else if ($tempat.length) $tempat.after($p); else if ($isian.is(':visible')) $isian.after($p); else if ($wadah.length) $wadah.append($p); else $isian.parent().append($p);
                pertama = pertama || $p[0];
            });
            notif(sisa.length ? $('<i>').text(sisa.join(' ')).html() : umum || 'Belum tersimpan. Periksa isian yang ditandai merah.', 'danger');
            if (pertama) pertama.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }

        // Baris data hanya disimpan server bila semua kolomnya terisi, jadi yang belum lengkap ditahan di sini
        function barisKurang(buangKosong) {
            var kurang = null;
            $('.coldata > tr', form).each(function (i) {
                var kosong = [], sel = $(this).children('td').filter(function () { return $(this).find('[name$="[]"]').length; });
                sel.each(function () {
                    var ada = $(this).find('[name$="[]"]').filter(function () {
                        if (this.disabled) return false;
                        return this.type === 'file' ? this.files.length > 0 : ($.trim(this.value) !== '' && this.value !== 'nofile');
                    }).length;
                    if (!ada) kosong.push(this);
                });
                if (kosong.length === sel.length) { if (buangKosong) $(this).remove(); return; }
                if (kosong.length && !kurang) kurang = { sel: kosong, nomor: i + 1 };
            });
            return kurang;
        }
        function periksaBaris() {
            var kurang = barisKurang(true);
            if (!kurang) return true;
            kurang.sel.forEach(function (td) { $(td).find('.form-control, .btn-open-gmedia').addClass('baris-kurang'); });
            notif('Baris ke-' + kurang.nomor + ' belum lengkap. Isi semua kolomnya atau hapus barisnya.', 'danger');
            kurang.sel[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
            return false;
        }

        /*
         * Simpan otomatis.
         * Draf dikirim ke server. Yang sudah terbit tidak, supaya tulisan setengah jadi tidak langsung tampil;
         * isiannya dicadangkan di browser ini dan ditawarkan lagi bila halaman tertutup sebelum disimpan.
         */
        var kunciCadangan = 'cadangan-form:' + form.action, pakaiCadangan = @json($post->type !== 'menu');
        function jadwalkan() { clearTimeout(tunda); tunda = setTimeout(otomatis, 3000); }
        function kabar(teks) {
            var el = document.getElementById('frm-kabar');
            el.textContent = teks; el.classList.add('muncul');
            clearTimeout(el.dataset.jeda); el.dataset.jeda = setTimeout(function () { el.classList.remove('muncul'); }, 2500);
        }
        function jam() { return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':'); }
        function otomatis() {
            if (!belumDisimpan()) return;
            if (menyimpan) return jadwalkan();
            if (nilaiStatus.value === 'publish') return cadangkan();
            var judul = form.querySelector('textarea[name=title], input[type=text][name=title]');
            // Belum layak disimpan: judul kurang, alamat atau nama posisi sedang diketik, ada berkas atau baris yang belum lengkap
            if (judul && judul.value.replace(/\s+/g, '').length < 5 || form.querySelector('[name=custom_slug], [value=__lain]:checked')
                || $('input[type=file]', form).filter(function () { return this.files.length; }).length || barisKurang()) return;
            simpan(null, true);
        }
        function isianCadangan() {
            return Array.prototype.filter.call(form.elements, function (el) {
                return el.name && el.name.slice(-2) !== '[]' && ['_token', '_method', 'status', 'custom_slug'].indexOf(el.name) < 0
                    && el.type !== 'file' && !el.classList.contains('gmedia-hidden') && !$(el).closest('.modal, .note-editor').length;
            });
        }
        function cadangkan() {
            if (!pakaiCadangan) return;
            samakanEditor();
            var isi = isianCadangan().map(function (el) { return [el.name, el.type, el.type === 'checkbox' || el.type === 'radio' ? el.checked : el.value]; });
            try { localStorage.setItem(kunciCadangan, JSON.stringify({ waktu: Date.now(), isi: isi })); } catch (e) { return; }
            kabar('Dicadangkan di browser. Klik Simpan perubahan untuk menampilkannya.');
        }
        function hapusCadangan() { try { localStorage.removeItem(kunciCadangan); } catch (e) { } }
        function tawarkanCadangan() {
            var c = null;
            try { c = JSON.parse(localStorage.getItem(kunciCadangan)); } catch (e) { }
            if (!c || !pakaiCadangan) return;
            if (Date.now() - c.waktu > 7 * 864e5) return hapusCadangan();
            var $bar = $('<div class="frm-cadangan" role="status"></div>').append(
                $('<span></span>').text('Ada perubahan yang belum disimpan dari ' + new Date(c.waktu).toLocaleString('id-ID', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }) + '.'),
                $('<button type="button" class="tnt-tombol">Pulihkan</button>').on('click', function () {
                    disentuh = true;
                    var isian = isianCadangan();
                    c.isi.forEach(function (x) {
                        var i = isian.findIndex(function (el) { return el.name === x[0] && el.type === x[1]; });
                        if (i < 0) return;
                        var el = isian.splice(i, 1)[0];
                        if (x[1] === 'checkbox' || x[1] === 'radio') el.checked = x[2]; else el.value = x[2];
                        if ($(el).data('summernote')) $(el).summernote('code', x[2]);
                        if (el.type !== 'hidden') $(el).trigger('input').trigger('change');
                    });
                    $bar.remove(); berubah();
                }),
                $('<button type="button" class="tnt-tautan">Abaikan</button>').on('click', function () { hapusCadangan(); $bar.remove(); }));
            $(kepala).after($bar);
        }
        function samakanEditor() {
            if (window.editor && typeof window.editor.save === 'function') { try { window.editor.save(); } catch (e) { } }
            $('textarea', form).each(function () { if ($(this).data('summernote')) { try { $(this).val($(this).summernote('code')); } catch (e) { } } });
        }

        function segarkan(baru, auto) {
            $('[data-segar]').each(function () { if (auto && ['post-url-bar', 'susun-posisi'].indexOf(this.id) >= 0) return; var n = baru.getElementById(this.id); if (n) { this.innerHTML = n.innerHTML; if (n.hasAttribute('style')) this.setAttribute('style', n.getAttribute('style')); else this.removeAttribute('style'); } });
            var judul = document.querySelector('#title-box-container input[name=title]'), judulBaru = baru.querySelector('#title-box-container input[name=title]');
            if (judul && judulBaru) judul.value = judulBaru.value;

            if (auto) return;
            var gambar = document.getElementById('thumb'), gambarBaru = baru.getElementById('thumb');
            if (gambar && gambarBaru) {
                gambar.src = gambarBaru.src;
                $(gambar).data('original-src', gambarBaru.src);
                // Kosongkan pemilihnya supaya simpan berikutnya tidak menghapus gambar
                $('.upload-overlay .btn-clear-gmedia').trigger('click');
            }
            // Isian hanya diganti bila ada berkas baru, supaya yang sedang diketik tidak hilang
            ['custom-fields-container', 'looping-data-container'].forEach(function (id) {
                var lama = document.getElementById(id), isi = baru.getElementById(id);
                if (!lama || !isi) return;
                var adaBerkas = $(lama).find('.gmedia-hidden').length || $(lama).find('input[type=file]').filter(function () { return this.files.length; }).length;
                if (!adaBerkas && !(id === 'custom-fields-container' && judul)) return;
                $(lama).html(isi.innerHTML);
                ['initGlobalFilePickers', 'initLoopingDataSortable', 'initCoordinateFields'].forEach(function (f) { if (typeof window[f] === 'function') window[f](); });
                if (typeof window.initDateSelectorForm === 'function') window.initDateSelectorForm('#' + id);
                if ($.fn.bootstrapToggle) $(lama).find('input[data-toggle=toggle]').each(function () { if (!$(this).parent().hasClass('toggle')) { $(this).bootstrapToggle(); $(this).parent().css('width', $(this).data('width') + 'px'); } });
                $(lama).find('[data-toggle=tooltip]').tooltip();
            });
        }

        function simpan(status, auto) {
            // Tombol yang ditekan saat simpan otomatis berjalan tetap dijalankan sesudahnya
            if (menyimpan) { if (!auto) antre = status || nilaiStatus.value; return; }
            clearTimeout(tunda);
            status = status || nilaiStatus.value;
            var judul = form.querySelector('textarea[name=title], input[type=text][name=title]');
            if (!auto && judul && judul.value.replace(/\s+/g, '').length < 5) {
                tampilkanSalah({ title: ['{{ $module->datatable->data_title }} minimal 5 huruf atau angka.'] });
                judul.focus();
                return;
            }
            if (!auto && !periksaBaris()) return;

            samakanEditor();
            var data = new FormData(form), dikirim = ubah, $tombol = $('[data-simpan="' + status + '"]', form), ikon = $tombol.find('i').attr('class');
            data.set('status', status);
            data.set('_method', 'PUT');
            menyimpan = true;
            if (auto) $('#frm-belum').text('Menyimpan otomatis…');
            else {
                $('[data-simpan]', form).prop('disabled', true);
                $tombol.find('i').attr('class', 'fa fa-spinner fa-spin');
                $tombol.find('span').text('Menyimpan…');
            }

            $.ajax({
                url: form.action, method: 'POST', data: data, processData: false, contentType: false,
                headers: $.extend({ 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' }, auto ? { 'X-Simpan-Otomatis': '1' } : {})
            }).done(function (balasan) {
                var baru = typeof balasan === 'string' ? new DOMParser().parseFromString(balasan, 'text/html') : null;
                if (!baru || !baru.querySelector('.editorForm')) { if (!auto) notif('Belum tentu tersimpan. Muat ulang halaman lalu periksa lagi.', 'danger'); return; }
                $('.frm-salah', form).remove(); $('.is-invalid, .baris-kurang', form).removeClass('is-invalid baris-kurang');
                // Server bisa menahan konten sebagai draf untuk diperiksa admin
                var kini = baru.getElementById('frm-nilai-status'), ditahan = status === 'publish' && kini && kini.value === 'draft';
                if (ditahan) status = 'draft';
                var sebelum = nilaiStatus.value;
                nilaiStatus.value = status;
                abaikan = true; segarkan(baru, auto); abaikan = false;
                tersimpan = dikirim;
                tandai();
                hapusCadangan(); $('.frm-cadangan').remove();
                if (auto) { $('#frm-diubah').text('Tersimpan otomatis pukul ' + jam()); kabar('Draf tersimpan otomatis'); return; }
                if (ditahan) {
                    notif('Belum terbit, disimpan sebagai draf untuk diperiksa dulu.', 'warning');
                    document.getElementById('frm-tahan').scrollIntoView({ block: 'center', behavior: 'smooth' });
                    return;
                }
                notif(status === sebelum ? 'Perubahan tersimpan.' : (status === 'publish' ? @json(in_array($post->type, ['menu', 'banner']) ? $module->title . ' ditampilkan di website.' : 'Tersimpan dan sudah terbit.') : @json(in_array($post->type, ['menu', 'banner']) ? 'Tersimpan. ' . $module->title . ' tidak tampil di website.' : 'Tersimpan sebagai draf.')), 'success');
            }).fail(function (x) {
                var r = x.responseJSON || {};
                if (auto) { kabar('Simpan otomatis gagal' + (r.errors ? ': ' + [].concat(Object.values(r.errors)[0])[0] : x.status === 401 || x.status === 419 ? ': sesi Anda berakhir' : '')); return; }
                if (x.status === 422 && r.errors) tampilkanSalah(r.errors);
                else notif({ 0: 'Tidak ada sambungan. Perubahan belum tersimpan.', 401: 'Sesi Anda berakhir. Masuk lagi di tab lain, lalu simpan ulang.', 403: 'Anda tidak punya izin mengubah data ini.', 413: 'Berkas terlalu besar.', 419: 'Sesi Anda berakhir. Salin isian Anda, lalu muat ulang halaman.' }[x.status] || 'Gagal menyimpan perubahan.', 'danger');
            }).always(function () {
                menyimpan = false;
                $('[data-simpan]', form).prop('disabled', false);
                $tombol.find('i').attr('class', ikon);
                aturStatus(nilaiStatus.value);
                $('#frm-belum').text('Ada perubahan yang belum disimpan');
                if (antre) { var s = antre; antre = null; simpan(s); }
            });
        }
        window.simpanForm = simpan;
        // Isian sekarang untuk pratinjau, tanpa berkas yang belum diunggah
        window.isianPratinjau = function () {
            samakanEditor();
            var data = new FormData(), berkas = 0;
            new FormData(form).forEach(function (nilai, nama) {
                if (nilai instanceof File) berkas += nilai.size ? 1 : 0;
                else if (nama !== '_method') data.append(nama, nilai);
            });
            data.set('status', nilaiStatus.value);
            return { data: data, berkas: berkas, salah: tampilkanSalah };
        };
        tawarkanCadangan();

        $(form).on('click', '[data-simpan]', function () { simpan(this.dataset.simpan); });
        $(form).on('submit', function (e) { e.preventDefault(); simpan(); });
        window.addEventListener('keydown', function (e) {
            if (!(e.ctrlKey || e.metaKey) || e.altKey || !(e.code === 'KeyS' || String(e.key).toLowerCase() === 's') || !document.contains(form)) return;
            e.preventDefault(); e.stopImmediatePropagation();
            simpan();
        }, true);
        // Penyimpanan lain ke alamat yang sama (susunan menu) juga menyimpan seluruh form
        $(document).ajaxSuccess(function (e, x, s) { if (!menyimpan && s.url === form.action && String(s.type).toUpperCase() === 'POST') { tersimpan = ubah; tandai(); } });

        $('#frm-hapus').on('click', function () {
            var url = this.dataset.url;
            konfirmasi({ title: 'Pindahkan ke Sampah?', text: 'Data hilang dari website, tetapi masih bisa dipulihkan dari Sampah.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' }, function (ya) {
                if (!ya) return;
                $.post(url, { _token: '{{ csrf_token() }}', _method: 'delete' }).done(function () { tersimpan = ubah; location.href = document.getElementById('frm-kembali').href; })
                    .fail(function (x) { notif(x.status === 403 ? 'Anda tidak punya izin menghapus data ini.' : 'Data gagal dihapus.', 'danger'); });
            });
        });

        // Alamat (slug)
        $(form).on('click', '#frm-ubah-slug', function () {
            $('#post-url-bar').append($('<div class="frm-slug"></div>').append(
                $('<span class="tnt-redup"></span>').text(this.dataset.awal),
                $('<input type="text" class="form-control" name="custom_slug" maxlength="100" aria-label="Alamat halaman">').val(this.dataset.slug),
                $('<button type="button" class="tnt-tautan" data-batal-slug>Batal</button>')));
            $(this).hide(); $('#post-url-bar [name=custom_slug]').trigger('focus');
        });
        $(form).on('click', '[data-batal-slug]', function () { $(this).closest('.frm-slug').remove(); $('#post-url-bar').next('.frm-salah').remove(); $('#frm-ubah-slug').show(); });
        $(form).on('input', '[name=custom_slug]', function () { this.value = this.value.toLowerCase().replace(/[\s_]+/g, '-').replace(/[^a-z0-9-]/g, '').replace(/--+/g, '-').replace(/^-/, ''); });
    });
</script>
@endif
