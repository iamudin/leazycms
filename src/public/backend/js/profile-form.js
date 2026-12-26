/*
 * Halaman Setting > Profile: peta OpenStreetMap untuk titik kantor. Penyimpanan ada di layout/formulir.blade.php.
 * Halaman admin dipadatkan menjadi satu baris, jadi berkas ini hanya memakai komentar blok dan selalu titik koma.
 */
(function (window, document) {
    'use strict';

    var form = document.getElementById('form-profil');

    if (!form || form.hasAttribute('data-peta-siap')) {
        return;
    }
    form.setAttribute('data-peta-siap', '');

    var GEO = 'https://nominatim.openstreetmap.org';
    var WILAYAH = {
        kelurahan: ['village', 'suburb', 'hamlet', 'quarter', 'neighbourhood'],
        kecamatan: ['city_district', 'district', 'subdistrict', 'municipality'],
        kabupaten: ['county', 'regency', 'city', 'town'],
        provinsi: ['state', 'province']
    };

    /* Nama yang sama bisa berarti kabupaten, kecamatan, atau kelurahan: tampilkan jenisnya di hasil pencarian. */
    var JENIS_TEMPAT = {
        state: 'Provinsi', province: 'Provinsi', county: 'Kabupaten', regency: 'Kabupaten', city: 'Kota',
        municipality: 'Kecamatan', city_district: 'Kecamatan', district: 'Kecamatan', subdistrict: 'Kecamatan',
        village: 'Kelurahan/Desa', suburb: 'Kelurahan/Desa', hamlet: 'Dusun', neighbourhood: 'Lingkungan', town: 'Kota kecil'
    };

    function isian(nama) {
        return form.querySelector('[name="' + nama + '"]');
    }

    /* ------------------------------------------------------------------
     * Peta OpenStreetMap
     * ------------------------------------------------------------------ */

    var wadah = form.querySelector('[data-profil-peta]');

    if (!wadah) {
        return;
    }

    var kanvas = wadah.querySelector('[data-peta-kanvas]');
    var cari = wadah.querySelector('[data-peta-cari]');
    var hasil = wadah.querySelector('[data-peta-hasil]');
    var tulisan = wadah.querySelector('[data-peta-kabar]');
    var lat = isian('latitude');
    var lng = isian('longitude');
    var peta = null;
    var penanda = null;
    var jedaBalik = null;
    var mintaBalik = null;
    var terakhirBalik = 0;
    var percobaan = 0;

    function lapor(teks, jenis) {
        tulisan.textContent = teks;
        tulisan.className = 'profil-peta-kabar' + (jenis ? ' ' + jenis : '');
    }

    function angka(nilai) {
        var n = parseFloat(String(nilai || '').replace(',', '.'));

        return isFinite(n) ? n : null;
    }

    function titikSekarang() {
        var a = angka(lat.value);
        var b = angka(lng.value);

        return a !== null && b !== null && Math.abs(a) <= 90 && Math.abs(b) <= 180 ? [a, b] : null;
    }

    function rapi(n) {
        return n.toFixed(7).replace(/\.?0+$/, '');
    }

    function pasangPenanda(titik) {
        if (!penanda) {
            penanda = window.L.marker(titik, { draggable: true, keyboard: true, title: 'Titik kantor' }).addTo(peta);
            penanda.on('dragend', function () {
                var p = penanda.getLatLng();

                pilih([p.lat, p.lng], false);
            });
        } else {
            penanda.setLatLng(titik);
        }
    }

    function pilih(titik, geser) {
        lat.value = rapi(titik[0]);
        lng.value = rapi(titik[1]);
        lat.classList.remove('is-invalid');
        lng.classList.remove('is-invalid');
        pasangPenanda(titik);
        if (geser) {
            peta.setView(titik, Math.max(peta.getZoom(), 16));
        }
        lat.dispatchEvent(new Event('input', { bubbles: true }));
        balik(titik);
    }

    function isiWilayah(alamat) {
        var terisi = [];
        var luput = [];

        Object.keys(WILAYAH).forEach(function (nama) {
            var el = isian(nama);
            var nilai = null;

            WILAYAH[nama].some(function (kunci) {
                nilai = alamat[kunci] || null;
                return !!nilai;
            });
            /* Kota tanpa kabupaten kadang hanya punya "city": jangan sampai kecamatan dan kabupaten berisi nama yang sama. */
            if (!el) {
                return;
            }
            if (!nilai) {
                luput.push(nama);
                return;
            }
            if (el.value !== nilai) {
                el.value = nilai;
                el.classList.add('baru-terisi');
                window.setTimeout(function () {
                    el.classList.remove('baru-terisi');
                }, 2500);
            }
            terisi.push(nilai);
        });
        return { terisi: terisi, luput: luput };
    }

    /* Nominatim meminta paling banyak satu permintaan per detik, jadi pergeseran beruntun ditunggu dulu. */
    function balik(titik) {
        window.clearTimeout(jedaBalik);
        lapor('Mendeteksi wilayah…');
        jedaBalik = window.setTimeout(function () {
            if (mintaBalik) {
                mintaBalik.abort();
            }
            mintaBalik = window.AbortController ? new window.AbortController() : null;
            terakhirBalik = Date.now();
            window.fetch(GEO + '/reverse?format=jsonv2&zoom=18&addressdetails=1&accept-language=id&lat=' + titik[0] + '&lon=' + titik[1], {
                signal: mintaBalik ? mintaBalik.signal : undefined,
                headers: { 'Accept': 'application/json' }
            }).then(function (jawaban) {
                return jawaban.ok ? jawaban.json() : null;
            }).then(function (data) {
                var alamat = data && data.address;

                if (!alamat) {
                    lapor('Titik disimpan, tetapi wilayahnya tidak ditemukan di OpenStreetMap. Isi wilayah secara manual.');
                    return;
                }
                var hasilIsi = isiWilayah(alamat);
                var terisi = hasilIsi.terisi;

                /* Kolom yang tidak terdeteksi dibiarkan berisi nilai lamanya, jadi sebutkan supaya diperiksa. */
                lapor(terisi.length
                    ? 'Wilayah terdeteksi: ' + terisi.join(', ') + '.' + (hasilIsi.luput.length ? ' ' + hasilIsi.luput.join(', ').replace(/^./, function (h) { return h.toUpperCase(); }) + ' tidak terdeteksi, periksa isinya secara manual.' : ' Periksa lagi sebelum menyimpan.')
                    : 'Titik dipilih, tetapi kelurahan sampai provinsi tidak terdeteksi. Isi secara manual.', terisi.length ? 'ok' : '');
            }).catch(function (galat) {
                if (galat.name !== 'AbortError') {
                    lapor('Wilayah tidak bisa dideteksi saat ini. Koordinat tetap tersimpan saat Anda menekan Simpan.', 'galat');
                }
            });
        }, Math.max(600, 1100 - (Date.now() - terakhirBalik)));
    }

    function bangunPeta() {
        if (peta) {
            peta.invalidateSize();
            return;
        }
        if (!window.L) {
            if (++percobaan < 100) {
                window.setTimeout(bangunPeta, 100);
            } else {
                lapor('Peta gagal dimuat. Periksa koneksi internet; koordinat tetap bisa diketik manual.', 'galat');
            }
            return;
        }
        if (!kanvas.offsetWidth) {
            return;
        }

        var titik = titikSekarang();

        peta = window.L.map(kanvas, { scrollWheelZoom: false }).setView(titik || [-2.5, 118], titik ? 16 : 5);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
        }).addTo(peta);
        if (titik) {
            pasangPenanda(titik);
        }
        peta.on('click', function (event) {
            pilih([event.latlng.lat, event.latlng.lng], false);
        });
        peta.on('focus', function () {
            peta.scrollWheelZoom.enable();
        });
        kanvas.addEventListener('mouseleave', function () {
            peta.scrollWheelZoom.disable();
        });
    }

    /* Koordinat yang diketik sendiri ikut memindahkan penanda. */
    function dariIsian() {
        var titik = titikSekarang();

        if (titik && peta) {
            pasangPenanda(titik);
            peta.setView(titik, Math.max(peta.getZoom(), 15));
            balik(titik);
        }
    }

    lat.addEventListener('change', dariIsian);
    lng.addEventListener('change', dariIsian);
    lat.addEventListener('paste', function () {
        /* Tempel "lat, lng" sekaligus dari Google Maps atau OpenStreetMap. */
        window.setTimeout(function () {
            var bagian = lat.value.split(/[,;\s]+/).filter(Boolean);

            if (bagian.length === 2 && angka(bagian[0]) !== null && angka(bagian[1]) !== null) {
                lat.value = bagian[0];
                lng.value = bagian[1];
                dariIsian();
            }
        }, 0);
    });

    wadah.querySelector('[data-peta-gps]').addEventListener('click', function () {
        var btn = this;

        if (!window.navigator.geolocation) {
            lapor('Browser ini tidak mendukung deteksi lokasi.', 'galat');
            return;
        }
        btn.disabled = true;
        lapor('Meminta lokasi dari perangkat…');
        window.navigator.geolocation.getCurrentPosition(function (posisi) {
            btn.disabled = false;
            bangunPeta();
            pilih([posisi.coords.latitude, posisi.coords.longitude], true);
        }, function (galat) {
            btn.disabled = false;
            lapor(galat.code === 1
                ? 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di browser, atau klik titiknya di peta.'
                : 'Lokasi perangkat tidak didapat. Klik titiknya di peta atau cari nama tempat.', 'galat');
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });

    function tutupHasil() {
        hasil.hidden = true;
        hasil.textContent = '';
    }

    function cariTempat() {
        var kata = cari.value.trim();

        if (kata.length < 3) {
            tutupHasil();
            return;
        }
        hasil.hidden = false;
        hasil.innerHTML = '<p>Mencari…</p>';
        window.fetch(GEO + '/search?format=jsonv2&limit=6&countrycodes=id&accept-language=id&q=' + encodeURIComponent(kata), {
            headers: { 'Accept': 'application/json' }
        }).then(function (jawaban) {
            return jawaban.ok ? jawaban.json() : [];
        }).then(function (daftar) {
            hasil.textContent = '';
            if (!daftar.length) {
                hasil.innerHTML = '<p>Tempat tidak ditemukan. Coba kata lain atau klik langsung di peta.</p>';
                return;
            }
            daftar.forEach(function (tempat) {
                var btn = document.createElement('button');
                var nama = String(tempat.display_name || '').replace(/,\s*Indonesia$/, '');
                var jenis = JENIS_TEMPAT[tempat.addresstype] || '';

                btn.type = 'button';
                btn.textContent = nama;
                if (jenis) {
                    var label = document.createElement('small');

                    label.className = 'text-muted ml-2';
                    label.textContent = jenis;
                    btn.appendChild(label);
                }
                btn.addEventListener('click', function () {
                    tutupHasil();
                    cari.value = nama;
                    bangunPeta();
                    pilih([parseFloat(tempat.lat), parseFloat(tempat.lon)], true);
                });
                hasil.appendChild(btn);
            });
        }).catch(function () {
            hasil.innerHTML = '<p>Pencarian gagal. Periksa koneksi internet.</p>';
        });
    }

    cari.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            /* Enter di kotak cari tidak boleh ikut menyimpan formulir. */
            event.preventDefault();
            cariTempat();
        } else if (event.key === 'Escape') {
            tutupHasil();
        }
    });
    document.addEventListener('click', function (event) {
        if (!event.target.closest('.profil-peta-cari')) {
            tutupHasil();
        }
    });

    /* Peta berada di bagian yang awalnya tersembunyi: buat saat bagian itu dibuka. */
    form.addEventListener('peta-tampil', bangunPeta);
    bangunPeta();
})(window, document);
