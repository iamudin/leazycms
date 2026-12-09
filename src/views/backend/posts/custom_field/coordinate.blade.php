{{--
  Custom field type 'coordinate': titik lokasi "lintang, bujur" dengan pemilih peta OpenStreetMap (Leaflet).
  Opsi meta (semua opsional):
    'helper'        => teks bantuan di bawah field
    'required'      => true
    'center'        => '1.4667, 102.1095'  titik awal peta bila field kosong (bawaan: opsi latitude/longitude situs)
    'zoom'          => 12                   zoom awal bila field kosong
    'country'       => 'id'                 batasi pencarian tempat ke kode negara (kosongkan untuk semua negara)
    'address_field' => 'alamat'             nama field alamat yang bisa diisi dari hasil deteksi alamat
  Nilai disimpan seragam "lat, lng" (lihat format_coordinate()).
--}}
@php
    $cfName = _us($r[0]);
    $cfMeta = $r[1] ?? null;
    $cfMetaGet = fn($k, $d = null) => is_array($cfMeta) ? ($cfMeta[$k] ?? $d) : (is_object($cfMeta) ? ($cfMeta->$k ?? $d) : $d);
    $cfVal = !empty(old($cfName)) ? old($cfName) : (isset($field[$cfName]) && !empty($field[$cfName]) ? $field[$cfName] : null);
    $cfVal = is_string($cfVal) || is_numeric($cfVal) ? (format_coordinate($cfVal) ?? (string) $cfVal) : null;
    $cfCenter = format_coordinate($cfMetaGet('center')) ?? format_coordinate(get_option('latitude') . ', ' . get_option('longitude'));
    $cfId = 'cf_coord_' . $cfName;
@endphp
<small for="{{ $cfId }}">{{ $r[0] }}</small>
<div class="cf-coord" data-cf-coordinate data-center="{{ $cfCenter }}" data-zoom="{{ (int) $cfMetaGet('zoom', 0) }}"
     data-country="{{ $cfMetaGet('country', 'id') }}" data-address-field="{{ _us((string) $cfMetaGet('address_field', 'alamat')) }}">
    <div class="input-group">
        <div class="input-group-prepend">
            <span class="input-group-text text-danger"><i class="fa-solid fa-location-dot"></i></span>
        </div>
        <input {{ $cfMetaGet('required') ? 'required' : '' }} type="text" id="{{ $cfId }}" name="{{ $cfName }}" value="{{ $cfVal }}"
            class="form-control cf-coord-input" data-cf-input autocomplete="off" spellcheck="false" inputmode="decimal"
            placeholder="lintang, bujur — mis. 1.4726, 102.1133"
            pattern="^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$"
            title="Format: lintang, bujur dalam derajat desimal. Contoh: 1.4726, 102.1133">
        <div class="input-group-append">
            <button type="button" class="btn btn-outline-secondary" data-cf-act="gps" title="Pakai lokasi perangkat saat ini (GPS)"><i class="fa-solid fa-location-crosshairs"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-cf-act="clear" title="Kosongkan koordinat"><i class="fa-solid fa-xmark"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-cf-act="toggle" title="Tampilkan / sembunyikan peta" aria-expanded="true"><i class="fa-solid fa-map"></i></button>
        </div>
    </div>

    <div class="cf-coord-panel">
        <div class="cf-coord-search">
            <div class="input-group input-group-sm">
                <input type="search" class="form-control" data-cf-search autocomplete="off"
                    placeholder="Cari nama tempat atau alamat di OpenStreetMap, lalu tekan Enter…" aria-label="Cari tempat di peta">
                <div class="input-group-append">
                    <button type="button" class="btn btn-primary" data-cf-act="search"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                </div>
            </div>
            <div class="list-group cf-coord-results shadow-sm" data-cf-results hidden></div>
        </div>
        <div class="cf-coord-map" data-cf-map role="application" aria-label="Peta pemilih titik koordinat {{ $r[0] }}"></div>
        <div class="cf-coord-foot">
            <div class="cf-coord-status" data-cf-status>Klik peta atau geser penanda untuk memilih titik. Bisa juga menempel tautan Google Maps ke kolom di atas.</div>
            <div class="cf-coord-address" data-cf-address hidden>
                <i class="fa-solid fa-map-location-dot text-success mr-1"></i><span data-cf-address-text></span>
                <button type="button" class="btn btn-link btn-sm p-0 ml-1 align-baseline" data-cf-act="use-address" hidden>Isi ke kolom alamat</button>
            </div>
            <div class="cf-coord-links" data-cf-links hidden>
                <a href="#" target="_blank" rel="noopener" data-cf-link="osm"><i class="fa-solid fa-arrow-up-right-from-square"></i> OpenStreetMap</a>
                <a href="#" target="_blank" rel="noopener" data-cf-link="gmaps"><i class="fa-solid fa-arrow-up-right-from-square"></i> Google Maps</a>
            </div>
        </div>
    </div>
</div>
@if(!empty($cfMetaGet('helper')))
    <small class="form-text text-muted">{{ $cfMetaGet('helper') }}</small>
@endif

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        .cf-coord-input { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .01em; }
        .cf-coord-panel { margin-top: 6px; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; background: #fff; }
        .cf-coord--collapsed .cf-coord-panel { display: none; }
        .cf-coord-search { position: relative; padding: 8px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .cf-coord-results { position: absolute; left: 8px; right: 8px; top: calc(100% - 4px); z-index: 1100; max-height: 260px; overflow-y: auto; border-radius: 8px; }
        .cf-coord-results .list-group-item { padding: 7px 12px; font-size: 13px; line-height: 1.35; cursor: pointer; }
        .cf-coord-results .list-group-item small { display: block; color: #64748b; }
        .cf-coord-map { height: 320px; z-index: 0; background: #eef2f6; cursor: crosshair; }
        .cf-coord-map .leaflet-marker-icon { cursor: grab; }
        .cf-coord-base { display: flex; overflow: hidden; background: #fff; }
        .cf-coord-base button { border: 0; background: #fff; padding: 4px 10px; font-size: 12px; font-weight: 600; color: #475569; cursor: pointer; }
        .cf-coord-base button + button { border-left: 1px solid #e2e8f0; }
        .cf-coord-base button.is-active { background: #2563eb; color: #fff; }
        .cf-coord-foot { padding: 7px 10px; font-size: 12.5px; color: #475569; background: #f8fafc; border-top: 1px solid #e2e8f0; }
        .cf-coord-status.is-error { color: #dc2626; }
        .cf-coord-status.is-ok { color: #15803d; }
        .cf-coord-address { margin-top: 3px; color: #1e293b; }
        .cf-coord-links { margin-top: 3px; }
        .cf-coord-links a { margin-right: 12px; font-size: 12px; }
    </style>
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            (function () {
                var GEO = 'https://nominatim.openstreetmap.org';
                var tries = 0;

                function boot() {
                    var els = [].slice.call(document.querySelectorAll('[data-cf-coordinate]:not([data-cf-ready])'));
                    if (!els.length) return;
                    if (!window.L) {
                        if (++tries < 150) { setTimeout(boot, 100); return; }
                        els.forEach(function (el) { say(el, 'Peta gagal dimuat (periksa koneksi internet). Koordinat tetap bisa diketik manual.', 'error'); });
                        return;
                    }
                    els.forEach(setup);
                }

                /* Sama dengan parse_coordinate() di PHP. */
                function parse(text) {
                    var t = String(text == null ? '' : text).trim(), m;
                    try { t = decodeURIComponent(t); } catch (e) {}
                    if (!t) return null;
                    m = t.match(/mlat=(-?\d+(?:\.\d+)?).*?mlon=(-?\d+(?:\.\d+)?)/i)
                        || t.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/)
                        || t.match(/[?&](?:q|query|ll|destination|center)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/i)
                        || t.match(/(?:^|[^\d.,])(-?\d{1,2},\d+)\s*[;\s]\s*(-?\d{1,3},\d+)(?![\d.,])/)
                        || t.match(/(?:^|[^\d.])(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)(?![\d.])/);
                    if (!m) return null;
                    var lat = parseFloat(m[1].replace(',', '.')), lng = parseFloat(m[2].replace(',', '.'));
                    if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180 || (lat === 0 && lng === 0)) return null;
                    return [lat, lng];
                }
                function num(n) { return n.toFixed(7).replace(/\.?0+$/, ''); }
                function text(c) { return num(c[0]) + ', ' + num(c[1]); }
                function say(el, msg, kind) {
                    var s = el.querySelector('[data-cf-status]');
                    if (!s) return;
                    s.textContent = msg;
                    s.className = 'cf-coord-status' + (kind ? ' is-' + kind : '');
                }

                function setup(el) {
                    el.setAttribute('data-cf-ready', '1');
                    var input = el.querySelector('[data-cf-input]');
                    var mapEl = el.querySelector('[data-cf-map]');
                    var search = el.querySelector('[data-cf-search]');
                    var results = el.querySelector('[data-cf-results]');
                    var addrBox = el.querySelector('[data-cf-address]');
                    var addrText = el.querySelector('[data-cf-address-text]');
                    var useAddr = el.querySelector('[data-cf-act="use-address"]');
                    var links = el.querySelector('[data-cf-links]');
                    var form = input.form || document;
                    var addrInput = el.dataset.addressField ? form.querySelector('[name="' + el.dataset.addressField + '"]') : null;
                    var start = parse(input.value);
                    var center = parse(el.dataset.center);
                    var zoom = +el.dataset.zoom || (center ? 12 : 5);

                    var map = L.map(mapEl, { scrollWheelZoom: false }).setView(start || center || [-2.5, 118], start ? 17 : zoom);
                    var osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
                    var sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Citra &copy; Esri' });
                    // Tombol jenis peta sendiri: radio bawaan L.control.layers punya atribut name sehingga ikut terkirim bersama form.
                    var BaseSwitch = L.Control.extend({
                        options: { position: 'topright' },
                        onAdd: function () {
                            var box = L.DomUtil.create('div', 'leaflet-bar cf-coord-base');
                            [['Peta', osm], ['Satelit', sat]].forEach(function (it, i) {
                                var b = L.DomUtil.create('button', i === 0 ? 'is-active' : '', box);
                                b.type = 'button';
                                b.textContent = it[0];
                                b.setAttribute('aria-pressed', i === 0 ? 'true' : 'false');
                                L.DomEvent.on(b, 'click', function () {
                                    if (map.hasLayer(it[1])) return;
                                    map.removeLayer(it[1] === osm ? sat : osm);
                                    it[1].addTo(map).bringToBack();
                                    [].forEach.call(box.children, function (o) { o.classList.toggle('is-active', o === b); o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
                                });
                            });
                            L.DomEvent.disableClickPropagation(box);
                            return box;
                        }
                    });
                    new BaseSwitch().addTo(map);
                    L.control.scale({ imperial: false }).addTo(map);
                    map.on('focus click', function () { map.scrollWheelZoom.enable(); });
                    mapEl.addEventListener('mouseleave', function () { map.scrollWheelZoom.disable(); });
                    if (window.ResizeObserver) new ResizeObserver(function () { map.invalidateSize(); }).observe(mapEl);

                    var marker = null, revTimer = null, revCtrl = null, revAt = 0, silent = false;
                    /* Beri tahu skrip lain (mis. penanda form berubah) tanpa memicu pendengar milik field ini. */
                    function notify() { silent = true; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); silent = false; }
                    function locked() { return input.disabled || input.readOnly; }

                    function place(c) {
                        if (!marker) {
                            marker = L.marker(c, { draggable: !locked(), autoPan: true, title: 'Geser untuk memindahkan titik' }).addTo(map);
                            marker.on('dragend', function () { var p = marker.getLatLng(); pick([p.lat, p.lng], { view: false }); });
                        } else {
                            marker.setLatLng(c);
                        }
                        links.hidden = false;
                        links.querySelector('[data-cf-link="osm"]').href = 'https://www.openstreetmap.org/?mlat=' + c[0] + '&mlon=' + c[1] + '#map=18/' + c[0] + '/' + c[1];
                        links.querySelector('[data-cf-link="gmaps"]').href = 'https://www.google.com/maps/search/?api=1&query=' + c[0] + ',' + c[1];
                    }
                    function unplace() {
                        if (marker) { map.removeLayer(marker); marker = null; }
                        links.hidden = true;
                        addrBox.hidden = true;
                    }

                    /* Titik baru dipilih (klik peta, geser, cari, GPS, ketik). */
                    function pick(c, o) {
                        o = o || {};
                        if (locked()) return;
                        if (o.write !== false) {
                            input.value = text(c);
                            notify();
                        }
                        place(c);
                        if (o.view !== false) map.setView(c, Math.max(map.getZoom(), o.zoom || 16));
                        say(el, o.note || ('Titik dipilih: ' + text(c)), 'ok');
                        reverse(c);
                    }

                    /* Deteksi alamat dari titik (Nominatim; dibatasi maks. 1 permintaan/detik). */
                    function reverse(c) {
                        clearTimeout(revTimer);
                        revTimer = setTimeout(function () {
                            if (revCtrl) revCtrl.abort();
                            revCtrl = window.AbortController ? new AbortController() : null;
                            revAt = Date.now();
                            addrBox.hidden = false;
                            addrText.textContent = 'Mendeteksi alamat…';
                            useAddr.hidden = true;
                            fetch(GEO + '/reverse?format=jsonv2&zoom=18&addressdetails=0&accept-language=id&lat=' + c[0] + '&lon=' + c[1], { signal: revCtrl ? revCtrl.signal : undefined, headers: { Accept: 'application/json' } })
                                .then(function (r) { return r.ok ? r.json() : null; })
                                .then(function (d) {
                                    var name = d && d.display_name ? d.display_name.replace(/,\s*Indonesia$/, '') : '';
                                    addrText.textContent = name ? 'Terdeteksi: ' + name : 'Alamat untuk titik ini tidak ditemukan.';
                                    useAddr.hidden = !(name && addrInput && !locked());
                                    useAddr.dataset.value = name;
                                })
                                .catch(function (e) { if (e.name !== 'AbortError') addrText.textContent = 'Alamat tidak dapat dideteksi saat ini.'; });
                        }, Math.max(700, 1100 - (Date.now() - revAt)));
                    }

                    map.on('click', function (e) { pick([e.latlng.lat, e.latlng.lng], { view: false }); });

                    function fromInput(final) {
                        var v = input.value.trim();
                        if (!v) { unplace(); say(el, 'Koordinat kosong. Klik peta untuk memilih titik.'); return; }
                        var c = parse(v);
                        if (!c) { if (final) say(el, 'Format koordinat tidak dikenali. Gunakan "lintang, bujur", mis. 1.4726, 102.1133.', 'error'); return; }
                        if (final) {
                            if (input.value !== text(c)) input.value = text(c);
                            pick(c, { write: false, zoom: 17 });
                        } else {
                            place(c);
                            map.setView(c, Math.max(map.getZoom(), 15), { animate: false });
                        }
                    }
                    input.addEventListener('input', function () { if (!silent) fromInput(false); });
                    input.addEventListener('change', function () { if (!silent) fromInput(true); });
                    input.addEventListener('paste', function () { setTimeout(function () { fromInput(true); }, 0); });

                    function hideResults() { results.hidden = true; results.innerHTML = ''; }
                    function doSearch() {
                        var q = search.value.trim();
                        if (!q) return;
                        var c = parse(q);
                        if (c) { hideResults(); pick(c, { zoom: 17 }); return; }
                        var b = map.getBounds();
                        var url = GEO + '/search?format=jsonv2&limit=6&accept-language=id&q=' + encodeURIComponent(q)
                            + '&viewbox=' + [b.getWest(), b.getNorth(), b.getEast(), b.getSouth()].map(function (n) { return n.toFixed(4); }).join(',')
                            + (el.dataset.country ? '&countrycodes=' + encodeURIComponent(el.dataset.country) : '');
                        say(el, 'Mencari "' + q + '"…');
                        fetch(url, { headers: { Accept: 'application/json' } })
                            .then(function (r) { return r.ok ? r.json() : []; })
                            .then(function (list) {
                                results.innerHTML = '';
                                if (!list || !list.length) { hideResults(); say(el, 'Tempat "' + q + '" tidak ditemukan. Coba kata kunci lain, atau klik langsung di peta.', 'error'); return; }
                                say(el, list.length + ' hasil ditemukan. Pilih salah satu.');
                                list.forEach(function (it) {
                                    var btn = document.createElement('button');
                                    btn.type = 'button';
                                    btn.className = 'list-group-item list-group-item-action';
                                    var title = document.createElement('strong');
                                    title.textContent = it.name || String(it.display_name).split(',')[0];
                                    var sub = document.createElement('small');
                                    sub.textContent = String(it.display_name).replace(/,\s*Indonesia$/, '');
                                    btn.appendChild(title); btn.appendChild(sub);
                                    btn.addEventListener('click', function () {
                                        var c2 = [parseFloat(it.lat), parseFloat(it.lon)];
                                        hideResults();
                                        var bb = it.boundingbox;
                                        if (bb && (Math.abs(bb[1] - bb[0]) > 0.003 || Math.abs(bb[3] - bb[2]) > 0.003)) {
                                            map.fitBounds([[+bb[0], +bb[2]], [+bb[1], +bb[3]]], { maxZoom: 17 });
                                            pick(c2, { view: false, note: 'Titik diambil dari pusat "' + title.textContent + '". Geser penanda bila perlu.' });
                                        } else {
                                            pick(c2, { zoom: 18 });
                                        }
                                    });
                                    results.appendChild(btn);
                                });
                                results.hidden = false;
                            })
                            .catch(function () { hideResults(); say(el, 'Pencarian gagal. Periksa koneksi internet lalu coba lagi.', 'error'); });
                    }
                    search.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') { e.preventDefault(); doSearch(); }
                        if (e.key === 'Escape') hideResults();
                    });
                    document.addEventListener('click', function outside(e) {
                        // Field bisa diganti HTML baru (mis. setelah simpan AJAX); lepas pendengar milik elemen lama.
                        if (!el.isConnected) { document.removeEventListener('click', outside); return; }
                        if (!el.querySelector('.cf-coord-search').contains(e.target)) hideResults();
                    });

                    el.querySelector('[data-cf-act="search"]').addEventListener('click', doSearch);
                    el.querySelector('[data-cf-act="clear"]').addEventListener('click', function () {
                        if (locked()) return;
                        input.value = '';
                        notify();
                        unplace();
                        say(el, 'Koordinat dikosongkan.');
                    });
                    el.querySelector('[data-cf-act="toggle"]').addEventListener('click', function () {
                        var collapsed = el.classList.toggle('cf-coord--collapsed');
                        this.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                        if (!collapsed) setTimeout(function () { map.invalidateSize(); if (marker) map.panTo(marker.getLatLng()); }, 30);
                    });
                    el.querySelector('[data-cf-act="gps"]').addEventListener('click', function () {
                        var btn = this;
                        if (locked()) return;
                        if (!navigator.geolocation) { say(el, 'Perangkat/peramban ini tidak mendukung GPS.', 'error'); return; }
                        btn.disabled = true;
                        say(el, 'Mengambil lokasi perangkat…');
                        navigator.geolocation.getCurrentPosition(function (pos) {
                            btn.disabled = false;
                            var acc = Math.round(pos.coords.accuracy || 0);
                            pick([pos.coords.latitude, pos.coords.longitude], { zoom: 18, note: 'Lokasi perangkat dipakai' + (acc ? ' (akurasi ±' + acc + ' m)' : '') + '. Geser penanda bila kurang tepat.' });
                        }, function (err) {
                            btn.disabled = false;
                            say(el, err.code === 1 ? 'Izin lokasi ditolak oleh peramban.' : 'Lokasi perangkat tidak dapat ditentukan.', 'error');
                        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                    });
                    useAddr.addEventListener('click', function () {
                        if (!addrInput || !useAddr.dataset.value) return;
                        if (addrInput.value.trim() && !window.confirm('Ganti isi kolom alamat dengan alamat terdeteksi?')) return;
                        addrInput.value = useAddr.dataset.value;
                        addrInput.dispatchEvent(new Event('input', { bubbles: true }));
                        addrInput.dispatchEvent(new Event('change', { bubbles: true }));
                        useAddr.hidden = true;
                    });

                    if (start) {
                        place(start);
                        if (input.value !== text(start)) input.value = text(start);
                        say(el, 'Klik peta atau geser penanda untuk mengubah titik.');
                    } else if (input.value.trim()) {
                        say(el, 'Nilai tersimpan "' + input.value.trim() + '" bukan format koordinat yang dikenali. Pilih ulang titiknya di peta.', 'error');
                    }
                }

                // Dipanggil ulang setelah field diganti HTML baru tanpa memuat ulang halaman
                // (form-default mengganti #custom-fields-container setelah simpan AJAX).
                window.initCoordinateFields = function () { tries = 0; boot(); };

                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
            })();
        </script>
    @endpush
@endonce
