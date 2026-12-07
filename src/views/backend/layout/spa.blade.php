{{--
    Runtime uji coba SPA (wire:navigate) untuk panel admin.
    Dimuat di <head> setelah jQuery. Isinya harus statis (tanpa nilai per-request)
    agar Livewire menganggapnya aset yang sama dan tidak menjalankannya ulang.

    Tugas:
    1. Melacak listener document/window, interval, dan callback ready yang dipasang
       oleh script halaman, lalu membersihkannya saat pindah halaman.
    2. Menjalankan script halaman yang di-defer (type="text/cms-deferred") secara
       berurutan, menunggu script eksternal, dan melewati library yang sudah dimuat.
    3. Menahan callback DOMContentLoaded (document & window), $(fn), dan window load
       sampai semua script halaman siap, lalu menjalankannya dengan urutan yang sama
       seperti browser: DOMContentLoaded -> $(fn) -> load.
    4. Menampilkan pesan flash, menjaga scroll sidebar, dan memuat ulang penuh
       saat tombol back/forward ditekan.

    Debug: jalankan `CmsSpa.debug = true` di console untuk melihat log per langkah.
--}}
<script>
(function (window, document, $) {
    'use strict';
    if (window.CmsSpa || !$) return;

    var tracked = { jq: [], native: [], intervals: [] };
    var depth = 0;          // > 0 saat menjalankan callback milik halaman
    var inJqAdd = false;    // jQuery sedang memasang listener native miliknya sendiri
    var holding = false;    // halaman hasil navigasi: script-nya belum selesai dijalankan
    var queues = emptyQueues();
    var loaded = {};        // script eksternal yang sudah dimuat (host + path)
    var pageEnded = false;
    var sidebarScroll = null;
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

    // Kode milik halaman = script inline di <body> (bukan library eksternal,
    // bukan script layout data-navigate-once), atau callback yang dibungkus wrap().
    function isPageContext() {
        if (depth > 0) return true;
        var cs = document.currentScript;
        return !!(cs && !cs.src && document.body && document.body.contains(cs)
            && !cs.hasAttribute('data-navigate-once'));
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

    // --- jQuery: lacak listener document/window dari halaman -----------------
    var origAdd = $.event.add;
    $.event.add = function (elem, types, handler, data, selector) {
        if ((elem === document || elem === window) && isPageContext()) {
            var fn = handler && handler.handler ? handler.handler : handler;
            tracked.jq.push([elem, types, fn, selector]);

            // $(window).on('load', fn) setelah load sudah lewat: jalankan saat flush.
            if (holding && elem === window && typeof types === 'string' && /(^|\s)load(\.|\s|$)/.test(types)) {
                enqueue('load', function () { fn.call(window, $.Event('load')); });
            }
        }
        inJqAdd = true;
        try { return origAdd.apply(this, arguments); } finally { inJqAdd = false; }
    };

    // --- jQuery: tahan $(fn) sampai script halaman selesai -------------------
    var origReady = $.fn.ready;
    $.fn.ready = function (fn) {
        if (typeof fn === 'function' && isPageContext()) {
            var w = wrap(fn);
            if (holding) {
                enqueue('ready', function () { w.call(document, $); });
                return this;
            }
            return origReady.call(this, w);
        }
        return origReady.call(this, fn);
    };

    // --- Native: lacak listener document/window, tahan DOMContentLoaded/load --
    var proto = window.EventTarget && window.EventTarget.prototype;
    var origAEL = proto.addEventListener;
    proto.addEventListener = function (type, listener, options) {
        if (!inJqAdd && listener && (this === document || this === window) && isPageContext()) {
            var self = this;
            var isDcl = type === 'DOMContentLoaded';
            var isLoad = type === 'load' && self === window;

            if (isDcl || isLoad) {
                var fn = typeof listener === 'function' ? listener : function (e) { listener.handleEvent(e); };
                var w = wrap(fn);
                if (holding) {
                    // Event sudah lewat (halaman hasil navigasi): jalankan saat flush.
                    var kind = isLoad ? 'load' : (self === document ? 'dclDoc' : 'dclWin');
                    enqueue(kind, function () { w.call(self, new Event(type)); });
                    return;
                }
                listener = w;
            }
            tracked.native.push([self, type, listener, options]);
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
        try {
            if ($.fn.dataTable && $.fn.dataTable.tables) {
                $.fn.dataTable.tables().forEach(function (t) {
                    try { $(t).DataTable().destroy(); } catch (e) {}
                });
            }
        } catch (e) {}

        tracked.jq.forEach(function (r) {
            try { $.event.remove(r[0], r[1], r[2], r[3]); } catch (e) {}
        });
        tracked.native.forEach(function (r) {
            try { r[0].removeEventListener(r[1], r[2], r[3]); } catch (e) {}
        });
        tracked.intervals.forEach(function (id) { clearInterval(id); });
        log('cleanup', tracked.jq.length, 'jq,', tracked.native.length, 'native,', tracked.intervals.length, 'interval');
        tracked = { jq: [], native: [], intervals: [] };

        try { $(document).off('focusin.bs.modal'); } catch (e) {}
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

                if (key && loaded[key] && !el.hasAttribute('data-cms-rerun')) { log('skip (sudah dimuat)', src); return resolve(); }
                if (key && /\/jquery(-[\d.]+)?(\.min)?\.js$/i.test(key) && window.jQuery) { log('skip jQuery', src); return resolve(); }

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
            if ($.notify) {
                var icon = f.type === 'success' ? 'fa fa-check' : (f.type === 'danger' ? 'fa fa-warning' : 'fa fa-info');
                $.notify({ title: f.message, message: '', icon: icon }, { type: f.type });
            }
        });
    }

    // --- Lifecycle -----------------------------------------------------------
    window.CmsSpa = {
        debug: false,

        // Dipanggil oleh script inline di akhir <body> setiap halaman.
        pageEnd: function () {
            pageEnded = true;
            var navigated = holding;
            var prevOnload = window.onload;
            markLoadedScripts();
            if (sidebarScroll !== null) {
                $('.app-sidebar').scrollTop(sidebarScroll);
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
                    document.dispatchEvent(new CustomEvent('cms:page-ready'));
                });
        }
    };

    document.addEventListener('livewire:navigate', function (e) {
        // Back/forward: muat ulang penuh dari server alih-alih memakai snapshot
        // HTML lama (plugin jQuery di snapshot sudah dalam keadaan terinisialisasi).
        if (e.detail && e.detail.history) {
            e.preventDefault();
            window.location.reload();
        }
    });

    document.addEventListener('livewire:navigating', function () {
        sidebarScroll = $('.app-sidebar').scrollTop();
        cleanup();
        holding = true;
        queues = emptyQueues();
        pageEnded = false;
    });

    document.addEventListener('livewire:navigated', function () {
        // Halaman tujuan tanpa layout admin (mis. redirect ke login): jangan tahan callback.
        if (!pageEnded) release();
    });
})(window, document, window.jQuery);
</script>
