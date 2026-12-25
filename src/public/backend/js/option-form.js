/*
 * Halaman option/{nama}: simpan tanpa memuat ulang halaman.
 * Halaman admin dipadatkan menjadi satu baris, jadi berkas ini hanya memakai komentar blok dan selalu titik koma.
 */
(function (window, document) {
    'use strict';

    var form = document.getElementById('form-opsi');

    if (!form || form.hasAttribute('data-siap')) {
        return;
    }
    form.setAttribute('data-siap', '');

    var tombol = form.querySelector('[data-opsi-simpan]');
    var menyimpan = false;

    function kabar(teks, jenis) {
        if (typeof window.notif === 'function') {
            window.notif(teks, jenis);
        } else {
            window.alert(teks);
        }
    }

    function semua(pemilih, induk) {
        return Array.prototype.slice.call((induk || form).querySelectorAll(pemilih));
    }

    function sibuk(ya) {
        menyimpan = ya;
        if (!tombol) {
            return;
        }
        if (ya) {
            tombol.setAttribute('data-tulisan', tombol.innerHTML);
            tombol.innerHTML = '<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan…';
        } else if (tombol.hasAttribute('data-tulisan')) {
            tombol.innerHTML = tombol.getAttribute('data-tulisan');
        }
        tombol.disabled = ya;
    }

    function bersihkanGalat() {
        semua('[data-galat-opsi]').forEach(function (el) {
            el.parentNode.removeChild(el);
        });
    }

    function tampilkanGalat(galat) {
        var pertama = null;

        Object.keys(galat).forEach(function (kunci) {
            var kolom = form.querySelector('[data-opsi-media="' + kunci + '"]');
            var pesan;

            if (!kolom) {
                kabar(galat[kunci][0], 'danger');
                return;
            }
            pesan = document.createElement('div');
            pesan.className = 'text-danger small mt-1';
            pesan.setAttribute('data-galat-opsi', '');
            pesan.setAttribute('role', 'alert');
            pesan.textContent = galat[kunci][0];
            kolom.appendChild(pesan);
            pertama = pertama || kolom;
        });
        if (pertama) {
            pertama.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }

    /* Kolom berkas yang berubah: diunggah, dipilih dari media library, atau dihapus. */
    function mediaBerubah() {
        return semua('[data-opsi-media]').filter(function (kolom) {
            return kolom.querySelector('.gmedia-hidden, .removed-media-hidden') || semua('input[type="file"]', kolom).some(function (el) {
                return el.files && el.files.length > 0;
            });
        }).map(function (kolom) {
            return kolom.getAttribute('data-opsi-media');
        });
    }

    /* Ambil ulang kolom berkas dari halaman, supaya pratinjaunya benar dan berkas yang sama tidak diunggah lagi. */
    function segarkanMedia(kunci) {
        if (!kunci.length) {
            return Promise.resolve();
        }

        return window.fetch(form.action, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } }).then(function (jawaban) {
            return jawaban.ok ? jawaban.text() : null;
        }).then(function (html) {
            var halaman = html && new window.DOMParser().parseFromString(html, 'text/html');

            if (!halaman) {
                return;
            }
            kunci.forEach(function (nama) {
                var lama = form.querySelector('[data-opsi-media="' + nama + '"]');
                var baru = halaman.querySelector('[data-opsi-media="' + nama + '"]');

                if (!lama || !baru) {
                    return;
                }
                semua('img[data-src]', baru).forEach(function (img) {
                    img.src = img.getAttribute('data-src');
                    img.classList.remove('lazyload');
                });
                lama.innerHTML = baru.innerHTML;
            });
            if (typeof window.initGlobalFilePickers === 'function') {
                window.initGlobalFilePickers();
            }
        }).catch(function () {});
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (menyimpan) {
            return;
        }
        bersihkanGalat();

        var data = new window.FormData(form);
        var media = mediaBerubah();

        sibuk(true);
        window.fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: data
        }).then(function (jawaban) {
            return jawaban.json().catch(function () {
                return null;
            }).then(function (isi) {
                if (jawaban.ok && isi && isi.message) {
                    return segarkanMedia(media).then(function () {
                        sibuk(false);
                        kabar(isi.message, 'success');
                    });
                }
                if (jawaban.status === 422 && isi && isi.errors) {
                    return segarkanMedia(media.filter(function (nama) {
                        return !isi.errors[nama];
                    })).then(function () {
                        sibuk(false);
                        tampilkanGalat(isi.errors);
                        kabar(isi.message, 'danger');
                    });
                }
                sibuk(false);
                if (jawaban.status === 419 || jawaban.status === 401 || jawaban.redirected) {
                    kabar('Sesi Anda habis. Muat ulang halaman lalu simpan lagi.', 'danger');
                } else if (jawaban.status === 413) {
                    kabar('Berkas terlalu besar untuk server ini.', 'danger');
                } else {
                    kabar('Pengaturan belum tersimpan (kode ' + jawaban.status + '). Coba lagi.', 'danger');
                }
            });
        }).catch(function () {
            sibuk(false);
            kabar('Server tidak bisa dihubungi. Periksa internet lalu simpan lagi.', 'danger');
        });
    });
})(window, document);
