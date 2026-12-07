{{--
    Runtime SPA (wire:navigate) untuk panel admin dan frontend template.
    Admin: dimuat di <head> setelah jQuery. Frontend: disuntikkan middleware Web
    tepat setelah <head> ($spaMode = 'front'). Isinya harus statis (tanpa nilai
    per-request) agar Livewire menganggapnya aset yang sama dan tidak menjalankannya ulang.

    Tugas:
    1. Melacak listener document/window, interval, dan callback ready yang dipasang
       oleh script halaman, lalu membersihkannya saat pindah halaman.
    2. Menjalankan script halaman yang di-defer (type="text/cms-deferred") secara
       berurutan, menunggu script eksternal, dan melewati library yang sudah dimuat
       (kecuali yang diberi data-cms-rerun, mis. JS milik template).
    3. Menahan callback DOMContentLoaded (document & window), $(fn), dan window load
       sampai semua script halaman siap, lalu menjalankannya dengan urutan yang sama
       seperti browser: DOMContentLoaded -> $(fn) -> load.
    4. Menampilkan pesan flash, menjaga scroll sidebar, dan menangani tombol
       back/forward: admin memuat ulang penuh; front mengambil ulang halaman lewat
       Livewire (tanpa salinan DOM lama) lalu memulihkan posisi scroll.
    5. Mode front: link & form GET internal otomatis lewat Livewire.navigate,
       atribut <html> hasil JS (mis. class dark) dipertahankan, dan halaman tujuan
       yang bukan SPA dimuat ulang penuh.
    6. Jika request navigate gagal (mis. redirect ke domain lain yang tidak bisa
       diikuti fetch), pindah halaman secara biasa agar link tidak tampak mati.
       Di front, tujuan yang bukan halaman SPA (error 500, halaman plugin) juga
       dibuka secara biasa agar back/forward tetap berfungsi.

    jQuery opsional: jika belum ada saat runtime dimuat, hook dipasang ketika
    jQuery selesai dimuat.

    Catatan: HTML frontend diminify jadi satu baris, jadi setiap statement wajib
    diakhiri titik koma.

    Debug: jalankan `CmsSpa.debug = true` di console untuk melihat log per langkah.
--}}
<script data-spa-mode="{{ $spaMode ?? 'admin' }}"@if(!empty($spaExclude)) data-spa-exclude="{{ $spaExclude }}"@endif>
(function (window, document) {
    'use strict';
    if (window.CmsSpa) return;

    var self = document.currentScript;
    var front = !!(self && self.getAttribute('data-spa-mode') === 'front');
    var excludePaths = ((self && self.getAttribute('data-spa-exclude')) || '').split(',').filter(Boolean);

    var $ = null;           // jQuery yang sudah di-hook (null jika halaman tanpa jQuery)
    var tracked = { jq: [], native: [], intervals: [] };
    var depth = 0;          // > 0 saat menjalankan callback milik halaman
    var inJqAdd = false;    // jQuery sedang memasang listener native miliknya sendiri
    var holding = false;    // halaman hasil navigasi: script-nya belum selesai dijalankan
    var queues = emptyQueues();
    var loaded = {};        // script eksternal yang sudah dimuat (host + path)
    var pageEnded = false;
    var sidebarScroll = null;
    var serverHtml = front ? readAttrs(document.documentElement) : null; // atribut elemen html dari server
    var SCRIPT_TIMEOUT = 15000;

    function emptyQueues() {
        return { dclDoc: [], dclWin: [], ready: [], load: [] };
    }

    function log() {
        if (window.CmsSpa && window.CmsSpa.debug) {
            console.debug.apply(console, ['[CmsSpa]'].concat([].slice.call(arguments)));
        }
    }

    function srcKey(src) {
        try { var u = new URL(src, window.location.href); return u.host + u.pathname; }
        catch (e) { return src; }
    }

    // Kode milik halaman = script inline di body (bukan library eksternal,
    // bukan script layout data-navigate-once), script eksternal ber-data-cms-rerun,
    // atau callback yang dibungkus wrap().
    function isPageContext() {
        if (depth > 0) return true;
        var cs = document.currentScript;
        return !!(cs && document.body && document.body.contains(cs)
            && !cs.hasAttribute('data-navigate-once')
            && (!cs.src || cs.hasAttribute('data-cms-rerun')));
    }

    function wrap(fn) {
        if (typeof fn !== 'function' || fn.__cmsWrapped) return fn;
        var w = function () {
            depth++;
            try { return fn.apply(this, arguments); } finally { depth--; }
        };
        w.__cmsWrapped = true;
        return w;
    }

    function enqueue(kind, fn) {
        queues[kind].push(fn);
    }

    // --- Inisialisasi otomatis milik library --------------------------------
    // Library eksternal di body sering menginisialisasi elemen halaman lewat $(fn) /
    // DOMContentLoaded / load saat pertama dimuat (mis. bootstrap4-toggle mengubah
    // checkbox [data-toggle=toggle] jadi toggle). Di halaman berikutnya library itu
    // dilewati karena sudah dimuat, jadi callback tersebut dicatat lalu diputar ulang.
    var libInit = {};       // srcKey -> daftar { kind, run }

    // Key library jika yang sedang dieksekusi adalah script eksternal di body
    // (bukan kode halaman, bukan data-cms-rerun / data-navigate-once).
    function libKey() {
        if (depth > 0) return null;
        var cs = document.currentScript;
        if (!cs || !cs.src || cs.hasAttribute('data-cms-rerun') || cs.hasAttribute('data-navigate-once')) return null;
        if (!document.body || !document.body.contains(cs)) return null;
        var key = srcKey(cs.src);
        return isJQueryKey(key) ? null : key;
    }

    function isJQueryKey(key) {
        return /\/jquery(-[\d.]+)?(\.min)?\.js$/i.test(key);
    }

    function recordLibInit(key, kind, run) {
        (libInit[key] = libInit[key] || []).push({ kind: kind, run: run });
    }

    // --- jQuery: lacak listener document/window & tahan $(fn) ----------------
    function hookJQuery(jq) {
        if (!jq || !jq.fn || !jq.event || jq.__cmsSpa) return;
        jq.__cmsSpa = true;
        $ = jq;

        var origAdd = jq.event.add;
        jq.event.add = function (elem, types, handler, data, selector) {
            if ((elem === document || elem === window) && isPageContext()) {
                var fn = handler && handler.handler ? handler.handler : handler;
                tracked.jq.push([jq, elem, types, fn, selector]);

                // $(window).on('load', fn) setelah load sudah lewat: jalankan saat flush.
                if (holding && elem === window && typeof types === 'string' && /(^|\s)load(\.|\s|$)/.test(types)) {
                    enqueue('load', function () { fn.call(window, jq.Event('load')); });
                }
            }
            inJqAdd = true;
            try { return origAdd.apply(this, arguments); } finally { inJqAdd = false; }
        };

        var origReady = jq.fn.ready;
        jq.fn.ready = function (fn) {
            if (typeof fn === 'function' && isPageContext()) {
                var w = wrap(fn);
                if (holding) {
                    enqueue('ready', function () { w.call(document, jq); });
                    return this;
                }
                return origReady.call(this, w);
            }
            var lib = typeof fn === 'function' ? libKey() : null;
            if (lib) {
                var run = function () { fn.call(document, jq); };
                recordLibInit(lib, 'ready', run);
                if (holding) {
                    enqueue('ready', run);
                    return this;
                }
            }
            return origReady.call(this, fn);
        };
        log('jQuery di-hook', jq.fn && jq.fn.jquery);
    }

    if (window.jQuery) {
        hookJQuery(window.jQuery);
    } else {
        // jQuery dimuat belakangan (mis. di akhir body template): hook saat ia mendaftarkan diri.
        try {
            var jqValue;
            Object.defineProperty(window, 'jQuery', {
                configurable: true,
                enumerable: true,
                get: function () { return jqValue; },
                set: function (v) { jqValue = v; hookJQuery(v); }
            });
        } catch (e) {}
    }

    // --- Native: lacak listener document/window, tahan DOMContentLoaded/load --
    var proto = window.EventTarget && window.EventTarget.prototype;
    var origAEL = proto.addEventListener;
    proto.addEventListener = function (type, listener, options) {
        if (!inJqAdd && listener && (this === document || this === window) && isPageContext()) {
            var target = this;
            var isDcl = type === 'DOMContentLoaded';
            var isLoad = type === 'load' && target === window;

            if (isDcl || isLoad) {
                var fn = typeof listener === 'function' ? listener : function (e) { listener.handleEvent(e); };
                var w = wrap(fn);
                if (holding) {
                    // Event sudah lewat (halaman hasil navigasi): jalankan saat flush.
                    var kind = isLoad ? 'load' : (target === document ? 'dclDoc' : 'dclWin');
                    enqueue(kind, function () { w.call(target, new Event(type)); });
                    return;
                }
                listener = w;
            }
            tracked.native.push([target, type, listener, options]);
        } else if (!inJqAdd && listener && (type === 'DOMContentLoaded' || (type === 'load' && this === window)) && (this === document || this === window)) {
            var lib = libKey();
            if (lib) {
                var self2 = this;
                var cb = typeof listener === 'function' ? listener : function (e) { listener.handleEvent(e); };
                var run = function () { cb.call(self2, new Event(type)); };
                var kind2 = type === 'load' ? 'load' : (self2 === document ? 'dclDoc' : 'dclWin');
                recordLibInit(lib, kind2, run);
                if (holding) {
                    // Library dimuat di halaman hasil navigasi: event sudah lewat.
                    enqueue(kind2, run);
                    return;
                }
            }
        }
        return origAEL.call(this, type, listener, options);
    };

    // --- Timer -------------------------------------------------------------
    var origSetTimeout = window.setTimeout;
    window.setTimeout = function (fn) {
        if (typeof fn === 'function' && isPageContext()) {
            var args = Array.prototype.slice.call(arguments);
            args[0] = wrap(fn);
            return origSetTimeout.apply(window, args);
        }
        return origSetTimeout.apply(window, arguments);
    };
    var origSetInterval = window.setInterval;
    window.setInterval = function () {
        var id = origSetInterval.apply(window, arguments);
        if (isPageContext()) tracked.intervals.push(id);
        return id;
    };

    // --- Bersihkan sisa halaman lama -----------------------------------------
    function cleanup() {
        if ($) {
            try {
                if ($.fn.dataTable && $.fn.dataTable.tables) {
                    $.fn.dataTable.tables().forEach(function (t) {
                        try { $(t).DataTable().destroy(); } catch (e) {}
                    });
                }
            } catch (e) {}
        }

        tracked.jq.forEach(function (r) {
            try { r[0].event.remove(r[1], r[2], r[3], r[4]); } catch (e) {}
        });
        tracked.native.forEach(function (r) {
            try { r[0].removeEventListener(r[1], r[2], r[3]); } catch (e) {}
        });
        tracked.intervals.forEach(function (id) { clearInterval(id); });
        log('cleanup', tracked.jq.length, 'jq,', tracked.native.length, 'native,', tracked.intervals.length, 'interval');
        tracked = { jq: [], native: [], intervals: [] };

        if ($) {
            try { $(document).off('focusin.bs.modal'); } catch (e) {}
        }
    }

    // --- Jalankan script halaman yang di-defer secara berurutan --------------
    function markLoadedScripts() {
        Array.prototype.forEach.call(document.scripts, function (s) {
            if (s.src && s.type !== 'text/cms-deferred') loaded[srcKey(s.src)] = true;
        });
    }

    function insertAfter(el, s) {
        if (el.parentNode) el.parentNode.insertBefore(s, el.nextSibling);
        else document.body.appendChild(s);
    }

    function runOne(el) {
        return new Promise(function (resolve) {
            try {
                var src = el.getAttribute('src');
                var key = src ? srcKey(src) : null;

                if (key && isJQueryKey(key) && window.jQuery) { log('skip jQuery', src); return resolve(); }
                if (key && loaded[key] && !el.hasAttribute('data-cms-rerun')) {
                    // Putar ulang inisialisasi otomatis library untuk halaman ini. Dibungkus
                    // wrap() agar listener yang dipasangnya ikut dibersihkan saat pindah halaman.
                    (libInit[key] || []).forEach(function (r) { enqueue(r.kind, wrap(r.run)); });
                    log('skip (sudah dimuat)', src, (libInit[key] || []).length, 'init diputar ulang');
                    return resolve();
                }

                var s = document.createElement('script');
                Array.prototype.forEach.call(el.attributes, function (a) {
                    if (a.name === 'type' || a.name === 'data-cms-type') return;
                    try { s.setAttribute(a.name, a.value); } catch (e) {}
                });
                var type = el.getAttribute('data-cms-type');
                if (type) s.type = type;

                if (key) {
                    var done = false;
                    var finish = function (ok) {
                        if (done) return;
                        done = true;
                        if (ok) loaded[key] = true;
                        else console.warn('[CmsSpa] gagal memuat script', src);
                        s.remove();
                        resolve();
                    };
                    var timer = origSetTimeout(function () { finish(false); }, SCRIPT_TIMEOUT);
                    s.async = false;
                    s.onload = function () { clearTimeout(timer); log('loaded', src); finish(true); };
                    s.onerror = function () { clearTimeout(timer); finish(false); };
                    insertAfter(el, s);
                } else {
                    s.text = el.textContent;
                    insertAfter(el, s); // inline: dieksekusi sinkron saat disisipkan
                    s.remove();
                    resolve();
                }
            } catch (e) {
                console.error('[CmsSpa] gagal menjalankan script', e);
                resolve();
            }
        });
    }

    function runDeferredScripts() {
        var list = Array.prototype.slice.call(document.querySelectorAll('script[type="text/cms-deferred"]'));
        log('menjalankan', list.length, 'script halaman');
        return list.reduce(function (p, el) {
            return p.then(function () { return runOne(el); });
        }, Promise.resolve());
    }

    // Jalankan callback yang ditahan dengan urutan seperti browser.
    function release() {
        holding = false;
        var q = queues;
        queues = emptyQueues();
        log('flush', q.dclDoc.length, 'DCL(document),', q.dclWin.length, 'DCL(window),', q.ready.length, 'ready,', q.load.length, 'load');
        ['dclDoc', 'dclWin', 'ready', 'load'].forEach(function (kind) {
            q[kind].forEach(function (fn) {
                try { fn(); } catch (e) { console.error('[CmsSpa]', kind, e); }
            });
        });
    }

    // --- Flash message -------------------------------------------------------
    function showFlash() {
        var el = document.getElementById('cms-flash');
        if (!el) return;
        var items = [];
        try { items = JSON.parse(el.textContent || '[]'); } catch (e) {}
        el.remove();
        items.forEach(function (f) {
            if (typeof window.notif === 'function') return window.notif(f.message, f.type);
            if ($ && $.notify) {
                var icon = f.type === 'success' ? 'fa fa-check' : (f.type === 'danger' ? 'fa fa-warning' : 'fa fa-info');
                $.notify({ title: f.message, message: '', icon: icon }, { type: f.type });
            }
        });
    }

    // --- Front: atribut elemen html -----------------------------------------------
    // Livewire menyalin atribut elemen html dari halaman baru, sehingga perubahan dari JS
    // (class dark, data-bs-theme, lang terjemahan, ukuran font aksesibilitas) hilang.
    // Simpan selisihnya terhadap versi server lalu pasang lagi setelah swap.
    // Class pengunci scroll sengaja tidak dibawa agar halaman baru tidak terkunci.
    var SCROLL_LOCK = /^(overflow-hidden|overflow-y-hidden|no-scroll|noscroll|modal-open|menu-open|nav-open|is-clipped|scroll-lock|lock-scroll)$/;

    function readAttrs(el) {
        var o = {};
        if (!el) return o;
        for (var i = 0; i < el.attributes.length; i++) o[el.attributes[i].name] = el.attributes[i].value;
        return o;
    }

    function classList(s) {
        return (s || '').split(/\s+/).filter(Boolean);
    }

    function htmlClientDiff() {
        var now = readAttrs(document.documentElement);
        var base = serverHtml || {};
        var d = { add: [], remove: [], set: {}, unset: [] };
        var nowC = classList(now['class']);
        var baseC = classList(base['class']);
        nowC.forEach(function (c) { if (baseC.indexOf(c) < 0 && !SCROLL_LOCK.test(c)) d.add.push(c); });
        baseC.forEach(function (c) { if (nowC.indexOf(c) < 0) d.remove.push(c); });
        Object.keys(now).forEach(function (k) { if (k !== 'class' && now[k] !== base[k]) d.set[k] = now[k]; });
        Object.keys(base).forEach(function (k) { if (k !== 'class' && !(k in now)) d.unset.push(k); });
        return d;
    }

    function applyHtmlDiff(d) {
        var el = document.documentElement;
        d.add.forEach(function (c) { el.classList.add(c); });
        d.remove.forEach(function (c) { el.classList.remove(c); });
        Object.keys(d.set).forEach(function (k) { try { el.setAttribute(k, d.set[k]); } catch (e) {} });
        d.unset.forEach(function (k) { el.removeAttribute(k); });
        if (d.set.style !== undefined) {
            el.style.removeProperty('overflow');
            el.style.removeProperty('overflow-y');
        }
    }

    // --- Front: link & form internal lewat Livewire.navigate ------------------
    // URL yang boleh dibuka tanpa reload: satu origin, http(s), bukan anchor di
    // halaman yang sama, bukan file (pdf/zip/gambar), dan bukan path yang dikecualikan.
    function spaUrl(href) {
        if (!href || href.charAt(0) === '#') return null;
        var u;
        try { u = new URL(href, document.baseURI); } catch (e) { return null; }
        if (u.protocol !== 'http:' && u.protocol !== 'https:') return null;
        if (u.origin !== window.location.origin) return null;
        if (u.hash && u.pathname === window.location.pathname && u.search === window.location.search) return null;

        var last = u.pathname.split('/').pop();
        var dot = last.lastIndexOf('.');
        if (dot > 0 && !/^(html?|php)$/i.test(last.slice(dot + 1))) return null;

        var path = u.pathname.replace(/^\/+/, '').toLowerCase();
        for (var i = 0; i < excludePaths.length; i++) {
            var p = excludePaths[i];
            if (path === p || path.indexOf(p + '/') === 0) return null;
        }
        return u;
    }

    function hasNavigateAttr(el) {
        for (var i = 0; i < el.attributes.length; i++) {
            if (/^(wire:navigate|x-navigate)/.test(el.attributes[i].name)) return true;
        }
        return false;
    }

    function go(u) {
        var lw = window.Livewire;
        if (lw && typeof lw.navigate === 'function') lw.navigate(u.href);
        else window.location.href = u.href;
    }

    // Livewire tidak bisa mengikuti redirect ke domain lain (mis. di domain utama
    // multisite, post milik tenant lain dialihkan ke domain tenant itu): fetch-nya
    // ditolak browser (CORS) dan Livewire diam saja selama browser online, sehingga
    // link tampak mati. Jika request navigate untuk tujuan yang sedang dibuka gagal,
    // pindah halaman secara biasa agar browser yang mengikuti redirect-nya.
    //
    // Mode front: jika halaman tujuan bukan halaman SPA (tanpa CmsSpa.pageEnd, mis.
    // halaman error 500 atau halaman plugin), jangan ditukar ke body. Halaman seperti itu
    // tidak punya Livewire, dan jika masuk lewat pushState lalu dimuat ulang, entri
    // history sebelumnya ikut memakai dokumen itu sehingga back/forward hanya mengganti
    // URL tanpa mengganti isi. Buka secara biasa agar mendapat dokumennya sendiri.
    var navTarget = null;
    var SPA_MARKER = 'CmsSpa.pageEnd';

    function leaveTo(dest) {
        // URL sama dengan yang sedang dibuka (mis. setelah back/forward): ganti entri ini.
        if (dest === window.location.href) window.location.replace(dest);
        else window.location.href = dest;
    }

    function abortError() {
        try { return new DOMException('Halaman tujuan dibuka tanpa SPA', 'AbortError'); }
        catch (e) { var err = new Error('Halaman tujuan dibuka tanpa SPA'); err.name = 'AbortError'; return err; }
    }

    function samePage(a, b) {
        return a.origin === b.origin && a.pathname === b.pathname && a.search === b.search;
    }

    function isNavigateFetch(init) {
        var h = init && init.headers;
        if (!h) return false;
        if (typeof h.has === 'function') return h.has('X-Livewire-Navigate');
        return Object.prototype.hasOwnProperty.call(h, 'X-Livewire-Navigate');
    }

    if (typeof window.fetch === 'function') {
        var nativeFetch = window.fetch;
        window.fetch = function (input, init) {
            var result = nativeFetch.apply(window, arguments);
            if (!isNavigateFetch(init)) return result;
            var requested;
            try {
                requested = new URL(input && typeof input === 'object' && 'url' in input ? input.url : String(input), document.baseURI);
            } catch (e) { return result; }
            result.catch(function (err) {
                if (err && err.name === 'AbortError') return;
                if (!navTarget || !samePage(navTarget, requested)) return;
                var dest = navTarget.href;
                navTarget = null;
                log('navigate gagal, pindah halaman biasa:', dest, err);
                leaveTo(dest);
            });
            if (!front) return result;
            return result.then(function (resp) {
                if (!navTarget || !samePage(navTarget, requested)) return resp;
                return resp.clone().text().then(function (html) {
                    if (html.indexOf(SPA_MARKER) > -1) return resp;
                    var dest = navTarget.href;
                    navTarget = null;
                    log('tujuan bukan halaman SPA (status ' + resp.status + '), pindah halaman biasa:', dest);
                    leaveTo(dest);
                    // AbortError: Livewire membatalkan navigasi dengan rapi (progress bar
                    // disembunyikan, body tidak ditukar).
                    throw abortError();
                }, function () { return resp; });
            });
        };
    }

    if (front) {
        // Di window (fase bubble) agar handler template di elemen/document jalan
        // lebih dulu dan e.preventDefault() mereka tetap dihormati.
        window.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!a || a.hasAttribute('download') || a.closest('[data-no-spa]') || hasNavigateAttr(a)) return;
            var target = (a.getAttribute('target') || '').trim().toLowerCase();
            if (target && target !== '_self') return;
            if (/(^|\s)external(\s|$)/i.test(a.getAttribute('rel') || '')) return;
            var u = spaUrl(a.getAttribute('href'));
            if (!u) return;
            e.preventDefault();
            go(u);
        });

        window.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;
            var f = e.target;
            if (!f || f.tagName !== 'FORM' || f.closest('[data-no-spa]')) return;
            var sub = e.submitter;
            if (sub && (sub.hasAttribute('formaction') || sub.hasAttribute('formmethod') || sub.hasAttribute('formtarget'))) return;
            if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
            var target = (f.getAttribute('target') || '').trim().toLowerCase();
            if (target && target !== '_self') return;
            var u = spaUrl(f.getAttribute('action') || window.location.href);
            if (!u) return;
            var params = new URLSearchParams();
            var data;
            try { data = sub ? new FormData(f, sub) : new FormData(f); } catch (err) { data = new FormData(f); }
            var hasFile = false;
            data.forEach(function (v, k) {
                if (typeof v === 'string') params.append(k, v);
                else hasFile = true;
            });
            if (hasFile) return;
            u.search = params.toString();
            u.hash = '';
            e.preventDefault();
            go(u);
        });
    }

    // --- Front: tombol back/forward ---------------------------------------------
    // Bawaan Livewire memulihkan halaman dari salinan HTML saat halaman ditinggalkan.
    // Salinan itu berisi DOM yang sudah diubah JS (slider, menu, plugin) tanpa listener-nya,
    // sehingga halaman rusak atau terinisialisasi dua kali. Di mode front, kunci salinannya
    // dibuat tidak ditemukan agar Livewire memakai jalurnya sendiri untuk kasus itu:
    // mengambil HTML baru dari server tanpa menambah entri history.
    // Karena halaman dimuat ulang dari atas, posisi scroll dicatat per URL dan dipulihkan
    // sendiri (scrollRestoration = manual, termasuk untuk anchor # dan muat ulang penuh).
    // Catatan: bergantung pada state history Livewire 4 (state.alpine.snapshotIdx /
    // documentId); jika berubah, Livewire memakai salinan (cached) dan runtime memuat ulang penuh.
    var SCROLL_KEY = 'cms-spa-scroll';
    var SCROLL_LIMIT = 50;
    var scrollMemo = {};
    var restoreY = null;      // posisi scroll yang dipulihkan setelah back/forward
    var navigating = false;   // jangan catat scroll selama halaman sedang berganti
    var currentDoc = docIdOf(window.history.state);

    function docIdOf(state) {
        return state && state.alpine ? state.alpine.documentId : undefined;
    }

    function scrollTop() {
        return Math.round(window.scrollY || window.pageYOffset || 0);
    }

    function rememberScroll(href, y) {
        if (!href) return;
        delete scrollMemo[href];
        scrollMemo[href] = typeof y === 'number' ? y : scrollTop();
    }

    function persistScroll() {
        var keys = Object.keys(scrollMemo);
        while (keys.length > SCROLL_LIMIT) delete scrollMemo[keys.shift()];
        try { sessionStorage.setItem(SCROLL_KEY, JSON.stringify(scrollMemo)); } catch (e) {}
    }

    function restoreScroll(final) {
        if (restoreY === null) return;
        if (!final || scrollTop() < restoreY - 2) window.scrollTo(0, restoreY);
        if (final) restoreY = null;
    }

    if (front) {
        try { scrollMemo = JSON.parse(sessionStorage.getItem(SCROLL_KEY) || '{}') || {}; } catch (e) { scrollMemo = {}; }
        try { if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual'; } catch (e) {}

        var scrollQueued = false;
        window.addEventListener('scroll', function () {
            if (scrollQueued || navigating) return;
            scrollQueued = true;
            window.requestAnimationFrame(function () {
                scrollQueued = false;
                if (!navigating) rememberScroll(window.location.href);
            });
        }, { passive: true });

        // Fase capture: jalan sebelum listener popstate milik Livewire.
        window.addEventListener('popstate', function (e) {
            var alpine = e.state && e.state.alpine;
            var href = window.location.href;

            if (!alpine || !alpine.snapshotIdx) {
                // Entri anchor (#) biasa: Livewire tidak menanganinya, pulihkan scroll sendiri.
                if (typeof scrollMemo[href] === 'number') {
                    window.scrollTo(0, scrollMemo[href]);
                } else if (window.location.hash) {
                    var id = window.location.hash.slice(1);
                    try { id = decodeURIComponent(id); } catch (err) {}
                    var target = document.getElementById(id);
                    if (target) target.scrollIntoView();
                }
                return;
            }

            // Dokumen yang sama (anchor lewat wire:navigate): biarkan Livewire.
            if (alpine.documentId && alpine.documentId === currentDoc) return;

            navigating = true;
            persistScroll();
            restoreY = typeof scrollMemo[href] === 'number' && scrollMemo[href] > 0 ? scrollMemo[href] : null;
            alpine.snapshotIdx = 'cms-fresh-' + Date.now();
            log('back/forward: ambil ulang', href, 'scroll', restoreY);
        }, true);

        window.addEventListener('pagehide', function () {
            rememberScroll(window.location.href);
            persistScroll();
        });

        // Dipulihkan dari bfcache (mis. back setelah halaman error dibuka secara biasa).
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            navigating = false;
            restoreY = null;
            navTarget = null;
            currentDoc = docIdOf(window.history.state);
        });

        // Muat ulang penuh / kembali dari situs lain: browser tidak memulihkan scroll
        // (mode manual), jadi pulihkan dari catatan.
        var navType = '';
        try {
            var navEntry = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
            navType = navEntry ? navEntry.type : '';
        } catch (e) {}
        if ((navType === 'reload' || navType === 'back_forward') && scrollMemo[window.location.href] > 0) {
            var initialY = scrollMemo[window.location.href];
            window.addEventListener('load', function () {
                if (scrollTop() < 10) window.scrollTo(0, initialY);
            });
        }
    }

    // --- Lifecycle -----------------------------------------------------------
    window.CmsSpa = {
        debug: false,
        mode: front ? 'front' : 'admin',

        // Dipanggil oleh script inline di akhir body setiap halaman.
        pageEnd: function () {
            pageEnded = true;
            var navigated = holding;
            var prevOnload = window.onload;
            markLoadedScripts();
            if (sidebarScroll !== null) {
                var sb = document.querySelector('.app-sidebar');
                if (sb) sb.scrollTop = sidebarScroll;
                sidebarScroll = null;
            }

            runDeferredScripts()
                .catch(function (e) { console.error('[CmsSpa]', e); })
                .then(function () {
                    markLoadedScripts();
                    // window.onload = fn yang dipasang script halaman hasil navigasi.
                    if (navigated && typeof window.onload === 'function' && window.onload !== prevOnload) {
                        var onload = window.onload;
                        enqueue('load', function () { onload.call(window, new Event('load')); });
                    }
                    release();
                    showFlash();
                    if (front) {
                        // Ulangi pemulihan scroll setelah script halaman jalan (tinggi
                        // halaman bisa bertambah), lalu catat scroll halaman ini lagi.
                        restoreScroll(true);
                        navigating = false;
                    }
                    document.dispatchEvent(new CustomEvent('cms:page-ready'));
                });
        }
    };

    document.addEventListener('livewire:navigate', function (e) {
        var d = e.detail || {};
        // Back/forward dari salinan HTML lama (plugin di salinan sudah terinisialisasi):
        // muat ulang penuh. Di front, salinan sengaja dilewati (lihat popstate di atas)
        // sehingga yang datang ke sini adalah pengambilan ulang biasa (cached: false).
        if (d.history && !(front && d.cached === false)) {
            navTarget = null;
            navigating = false;
            restoreY = null;
            e.preventDefault();
            window.location.reload();
            return;
        }
        if (front && !d.history) {
            rememberScroll(window.location.href);
            persistScroll();
            restoreY = null;
            navigating = true;
        }
        try { navTarget = d.url ? new URL(String(d.url), document.baseURI) : null; } catch (err) { navTarget = null; }
    });

    document.addEventListener('livewire:navigating', function (e) {
        navTarget = null;
        var sb = document.querySelector('.app-sidebar');
        sidebarScroll = sb ? sb.scrollTop : null;
        if (front) {
            var diff = htmlClientDiff();
            if (e.detail && typeof e.detail.onSwap === 'function') {
                // Dipanggil tepat setelah body ditukar, sebelum script halaman baru dijalankan.
                e.detail.onSwap(function () {
                    serverHtml = readAttrs(document.documentElement);
                    applyHtmlDiff(diff);
                    restoreScroll(false);
                });
            }
        }
        cleanup();
        holding = true;
        queues = emptyQueues();
        pageEnded = false;
    });

    document.addEventListener('livewire:navigated', function () {
        currentDoc = docIdOf(window.history.state);
        if (pageEnded) return;
        // Halaman tujuan tidak memakai runtime ini (redirect ke login, halaman plugin,
        // template non-SPA): admin cukup lepaskan callback, front buka ulang secara biasa.
        // replace(), bukan reload(): reload membuat entri history sebelumnya ikut memakai
        // dokumen halaman ini, sehingga back/forward tidak lagi mengganti isi halaman.
        if (front) { window.location.replace(window.location.href); return; }
        release();
    });
})(window, document);
</script>
