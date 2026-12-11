/*
 * Menyimpan dari editor template. Sebelum disimpan, halaman dari berkas ini dibuka dulu dengan isi yang baru;
 * bila hasilnya galat, berkas tidak disimpan. Kode salah tulis juga ditolak oleh server.
 *
 * Disisipkan inline oleh views/backend/editortemplate.blade.php lalu dipadatkan menjadi satu baris,
 * jadi komentar hanya boleh gaya blok dan setiap pernyataan wajib diakhiri titik koma.
 */
(function (window, document, $) {
    'use strict';

    var root = document.querySelector('[data-lz-editor]');
    var form = root && root.querySelector('.editorForm');
    var cm = window.editor;

    if (!form) {
        return;
    }

    /* Lebih lama dari batas waktu PHP, supaya perulangan tanpa akhir sempat dilaporkan server. */
    var TIMEOUT = 35000;
    var file = root.dataset.file;
    var status = window.lzEditorStatus;
    var busy = false;
    var again = false;
    var refused = false;

    function setBusy(text) {
        busy = !!text;
        $('.save-text').text(text || 'Simpan');
        $('.btn-primary, [data-lz-save]').prop('disabled', busy);
    }

    function tell(message, type) {
        /* notif() menampilkan HTML, sedangkan pesan galat bisa memuat potongan kode. */
        window.notif($('<div>').text(message).html(), type);
    }

    function refuse(error) {
        refused = true;
        tell('Belum disimpan. ' + (error.line ? 'Baris ' + error.line + ': ' : '') + error.message, 'danger');
        if (status) {
            status.error(error.message, error.line);
        }
        if (cm && error.line) {
            cm.scrollIntoView({ line: Math.min(error.line, cm.lineCount()) - 1, ch: 0 }, 120);
        }
    }

    /* ---- Coba halamannya ---- */

    function openPage(url) {
        var stop = new window.AbortController();
        var late = false;
        var timer = window.setTimeout(function () {
            late = true;
            stop.abort();
        }, TIMEOUT);

        return window.fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' }, signal: stop.signal }).then(function (response) {
            var detail = response.headers.get('X-Lz-Preview-Error');

            window.clearTimeout(timer);
            stop.abort();
            return { failed: response.status >= 500 && response.status !== 503, error: detail ? JSON.parse(decodeURIComponent(detail)) : null };
        }, function () {
            window.clearTimeout(timer);
            /* Jaringan putus bukan kesalahan kode. */
            return { failed: late, late: late, error: null };
        });
    }

    /* Hasil: null bila boleh disimpan, atau { message, line }. */
    function check(content) {
        if (!/\.blade\.php$/.test(file) || /modules\.blade\.php$/.test(file) || !window.fetch || !window.AbortController) {
            return Promise.resolve(null);
        }

        return new Promise(function (resolve) {
            $.ajax({
                url: form.action,
                method: 'POST',
                data: { _token: form.querySelector('[name=_token]').value, type: 'preview', file_src: content }
            }).done(resolve).fail(function () { resolve(null); });
        }).then(function (response) {
            if (!response || !response.url) {
                return null;
            }
            if (response.error) {
                return response.error;
            }
            if (!response.draft || response.unused || response.blocked) {
                return null;
            }

            return openPage(response.url).then(function (page) {
                var error = page.error;
                var live;

                if (!page.failed) {
                    return null;
                }
                if (error && error.file && '/' + error.file === file) {
                    return { message: error.message, line: error.line };
                }

                live = new URL(response.url, window.location.href);
                live.searchParams.delete('lz-preview');
                if (page.late) {
                    return { message: 'Halaman ' + live.pathname + ' tidak selesai dimuat dengan perubahan ini. Periksa perulangan di kode.', line: null };
                }

                /* Letaknya bukan di berkas ini. Bila halamannya memang sudah galat sejak awal, jangan halangi perbaikan. */
                return openPage(live.href).then(function (before) {
                    if (before.failed && !before.late) {
                        return null;
                    }
                    return {
                        message: 'Halaman ' + live.pathname + ' menjadi galat dengan perubahan ini' + (error ? '. ' + (error.file ? error.file + ': ' : '') + error.message : ''),
                        line: null
                    };
                });
            });
        });
    }

    /* ---- Simpan ---- */

    function finish() {
        setBusy('');
        if (again) {
            again = false;
            save();
        }
    }

    function send(data, generation) {
        $('.save-text').text('Menyimpan...');
        $.ajax({ url: form.action, method: 'POST', data: data, processData: false, contentType: false }).done(function (response) {
            if (!response || response.msg !== 'success') {
                tell('Perubahan belum tersimpan. Berkas kosong atau tidak bisa ditulis.', 'danger');
                return;
            }
            if (refused && status) {
                status.clear();
            }
            refused = false;
            tell('Berhasil menyimpan perubahan!', 'success');
            $(root).trigger('lz:saved', generation);
        }).fail(function (xhr) {
            if (xhr.responseJSON && xhr.responseJSON.error) {
                refuse(xhr.responseJSON.error);
                return;
            }
            window.notif(xhr.responseText || 'Perubahan belum tersimpan. Periksa koneksi, lalu simpan lagi.', 'danger');
        }).always(finish);
    }

    function save() {
        var data;
        var generation;

        if (busy) {
            /* Ditekan lagi sebelum selesai: simpan sekali lagi setelahnya supaya ketikan terakhir ikut. */
            again = true;
            return;
        }
        if (cm) {
            cm.save();
        }

        setBusy('Memeriksa...');
        /* Yang disimpan harus persis yang diperiksa, walaupun Anda terus mengetik. */
        data = new FormData(form);
        generation = cm ? cm.changeGeneration() : null;

        check(data.get('file_src')).catch(function () { return null; }).then(function (error) {
            if (error) {
                refuse(error);
                finish();
            } else {
                send(data, generation);
            }
        });
    }

    $(form).on('submit', function (event) {
        event.preventDefault();
        save();
    });

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key && event.key.toLowerCase() === 's' && document.contains(root)) {
            event.preventDefault();
            save();
        }
    });
})(window, document, window.jQuery);
