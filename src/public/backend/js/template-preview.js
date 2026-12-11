/*
 * Tombol Pratinjau di editor template: membuka halaman dari berkas yang sedang diedit di jendela lain,
 * lalu memuatnya ulang setiap kali berhenti mengetik. Isi editor dikirim sebagai draf, bukan disimpan.
 * Khusus styles.css, hanya gayanya yang diganti sehingga halaman tidak dimuat ulang.
 *
 * Disisipkan inline oleh views/backend/editortemplate.blade.php lalu dipadatkan menjadi satu baris,
 * jadi komentar hanya boleh gaya blok dan setiap pernyataan wajib diakhiri titik koma.
 */
(function (window, document, $) {
    'use strict';

    var root = document.querySelector('[data-lz-editor]');
    var button = root && root.querySelector('[data-lz-live]');
    var cm = window.editor;

    if (!button) {
        return;
    }

    var status = root.querySelector('[data-lz-live-status]');
    var alive = false;
    var errorLine = null;

    /* ---- Keterangan di bilah bawah ---- */

    function show(kind, message, line) {
        if (errorLine) {
            cm.removeLineClass(errorLine, 'background', 'lz-error-line');
            errorLine = null;
        }
        if (cm && line && line <= cm.lineCount()) {
            errorLine = cm.addLineClass(line - 1, 'background', 'lz-error-line');
        }

        status.hidden = !kind;
        status.dataset.kind = kind || '';
        status.dataset.line = line || '';
        status.textContent = (line ? 'Baris ' + line + ': ' : '') + (message || '');
        status.title = line ? 'Ke baris ' + line : status.textContent;
    }

    /* Dipakai juga oleh template-save.js, termasuk saat pratinjau tidak dibuka. */
    window.lzEditorStatus = {
        error: function (message, line) { show('error', message, line); },
        clear: function () {
            if (!alive) {
                show(null);
            }
        }
    };

    if (!cm) {
        button.hidden = true;
        return;
    }
    cm.on('change', window.lzEditorStatus.clear);

    status.addEventListener('click', function () {
        var line = Number(status.dataset.line);

        if (line) {
            cm.setCursor(line - 1, 0);
            cm.scrollIntoView(null, 120);
            cm.focus();
        }
    });

    if (!window.BroadcastChannel) {
        button.hidden = true;
        return;
    }

    /* Saluran lama masih hidup bila berkas lain dibuka tanpa muat ulang halaman (SPA). */
    if (window.lzPreviewEditor) {
        window.lzPreviewEditor.close();
    }

    var channel = window.lzPreviewEditor = new window.BroadcastChannel('lz-template-preview');
    var form = root.querySelector('.editorForm');
    var synced = false;
    var draft = true;
    var unused = false;
    var waiting = false;
    var isStyle = root.dataset.file === '/styles.css';
    var style = null;
    var pageError = null;
    var request = null;
    var typing = null;
    var leaving = null;

    function showLive() {
        if (unused) {
            show('wait', 'Tidak ada halaman yang memakai berkas ini, jadi pratinjau membuka beranda');
        } else if (draft) {
            show('live', 'Pratinjau mengikuti ketikan Anda');
        } else {
            show('live', 'Berkas ini terlihat di pratinjau setelah disimpan');
        }
    }

    /* Keadaan halaman yang sedang tampil di jendela pratinjau. */
    function report() {
        var own = pageError && pageError.file && '/' + pageError.file === root.dataset.file;

        if (pageError) {
            show('error', (own || !pageError.file ? '' : pageError.file + ': ') + pageError.message, own ? pageError.line : null);
        } else if (!waiting) {
            showLive();
        }
    }

    function setAlive(value) {
        alive = value;
        button.classList.toggle('is-live', value);
        if (!value) {
            waiting = false;
            show(null);
        }
    }

    /* ---- Kirim draf ---- */

    function push(done, failed) {
        window.clearTimeout(typing);
        if (request) {
            request.abort();
        }

        request = $.ajax({
            url: form.action,
            method: 'POST',
            data: { _token: form.querySelector('[name=_token]').value, type: 'preview', file_src: cm.getValue() }
        }).done(function (response) {
            if (!response || !response.url) {
                show('error', 'Pratinjau tidak bisa dibuka. Muat ulang halaman editor, lalu coba lagi.');
                if (failed) {
                    failed();
                }
                return;
            }

            draft = response.draft;
            unused = response.unused;
            style = isStyle ? response.style : null;
            waiting = !!response.error;
            if (response.error) {
                show('wait', response.error.message, response.error.line);
            } else if (response.blocked) {
                waiting = true;
                show('error', 'Situs mengosongkan berkas ini karena memuat "' + response.blocked + '"');
            }
            done(response);
        }).fail(function (xhr) {
            if (xhr.statusText === 'abort') {
                return;
            }
            waiting = true;
            show('error', xhr.status === 403
                ? 'Pratinjau ditolak karena kode memuat fungsi yang dilarang pengaman situs'
                : 'Pratinjau gagal diperbarui. Periksa koneksi, lalu ketik atau klik Pratinjau lagi.');
            if (failed) {
                failed();
            }
        });
    }

    function follow(response) {
        channel.postMessage(response.exact ? { type: 'go', url: response.url } : { type: 'reload' });
    }

    function refresh(response) {
        if (response.error) {
            return;
        }
        if (style === null) {
            channel.postMessage({ type: 'reload' });
            return;
        }
        /* Halaman tidak melapor lagi setelah gayanya diganti, jadi keterangannya diperbarui di sini. */
        channel.postMessage({ type: 'style', css: style });
        report();
    }

    cm.on('change', function () {
        window.clearTimeout(typing);
        if (!alive) {
            return;
        }
        typing = window.setTimeout(function () {
            if (document.contains(root) && draft) {
                push(refresh);
            }
        }, isStyle ? 300 : 800);
    });

    /* modules.blade.php dan Controller tidak punya draf, jadi pratinjau menunggu penyimpanan. */
    $(root).on('lz:saved', function () {
        if (alive && !draft) {
            channel.postMessage({ type: 'reload' });
        }
    });

    /* ---- Kabar dari jendela pratinjau ---- */

    channel.onmessage = function (event) {
        if (!document.contains(root)) {
            channel.close();
            return;
        }
        if (event.data.type === 'bye') {
            /* Saat memuat ulang, jendela menghilang sebentar lalu melapor lagi. */
            window.clearTimeout(leaving);
            leaving = window.setTimeout(function () { setAlive(false); }, 6000);
            return;
        }
        if (event.data.type !== 'ready') {
            return;
        }

        window.clearTimeout(leaving);
        setAlive(true);
        pageError = event.data.error;
        if (!synced) {
            /* Jendelanya masih terbuka dari berkas sebelumnya. */
            synced = true;
            push(follow);
            return;
        }
        if (style !== null) {
            /* Halaman ini bisa saja mulai dimuat sebelum ketikan terakhir terkirim. */
            channel.postMessage({ type: 'style', css: style });
        }
        report();
    };

    /* ---- Tombol ---- */

    button.addEventListener('click', function () {
        var width = Math.min(1280, Math.round(window.screen.availWidth * 0.7));
        var features = 'popup=yes,width=' + width + ',height=' + window.screen.availHeight + ',left=' + (window.screen.availWidth - width) + ',top=0';
        /* Jendela harus dibuka saat diklik, sebelum menunggu server, supaya tidak dianggap pop-up liar. */
        var preview = window.open('', 'lz-template-preview', features);
        var blank = true;

        if (!preview) {
            show('error', 'Browser memblokir jendela pratinjau. Izinkan pop-up untuk situs ini, lalu klik lagi.');
            return;
        }
        try {
            blank = preview.location.href === 'about:blank';
            if (blank) {
                preview.document.title = 'Pratinjau';
                preview.document.body.textContent = 'Menyiapkan pratinjau…';
            }
        } catch (error) {
            blank = true;
        }

        preview.focus();
        synced = true;
        push(function (response) {
            if (blank || !alive) {
                preview.location.href = response.url;
            } else {
                channel.postMessage({ type: 'go', url: response.url });
            }
        }, function () {
            if (blank) {
                preview.close();
            }
        });
    });

    channel.postMessage({ type: 'ping' });
})(window, document, window.jQuery);
