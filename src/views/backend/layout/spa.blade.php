<script data-spa-mode="{{ $spaMode ?? 'admin' }}" @if(!empty($spaExclude)) data-spa-exclude="{{ $spaExclude }}" @endif>
    (function (window, document) {
        'use strict';
        if (window.CmsSpa) return;

        var self = document.currentScript;
        var front = !!(self && self.getAttribute('data-spa-mode') === 'front');
        var excludePaths = ((self && self.getAttribute('data-spa-exclude')) || '').split(',').filter(Boolean);

        var $ = null;
        var tracked = { jq: [], native: [], intervals: [] };
        var depth = 0;
        var inJqAdd = false;
        var holding = false;
        var queues = emptyQueues();
        var loaded = {};
        var pageEnded = false;
        var sidebarScroll = null;
        var serverHtml = front ? readAttrs(document.documentElement) : null;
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

        var libInit = {};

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

        function hookJQuery(jq) {
            if (!jq || !jq.fn || !jq.event || jq.__cmsSpa) return;
            jq.__cmsSpa = true;
            $ = jq;

            var origAdd = jq.event.add;
            jq.event.add = function (elem, types, handler, data, selector) {
                var isWinLoad = elem === window && typeof types === 'string' && /(^|\s)load(\.|\s|$)/.test(types);
                if ((elem === document || elem === window) && isPageContext()) {
                    var fn = handler && handler.handler ? handler.handler : handler;
                    tracked.jq.push([jq, elem, types, fn, selector]);

                    if (holding && isWinLoad) {
                        enqueue('load', function () { fn.call(window, jq.Event('load')); });
                    }
                } else if (isWinLoad) {
                    // Library eksternal yang memasang init lewat $(window).on('load'), mis. data-api
                    // bootstrap-select ($('.selectpicker').selectpicker()). Saat navigasi SPA event load
                    // tidak terjadi lagi, jadi init dicatat lalu diputar ulang seperti addEventListener('load').
                    var lib = libKey();
                    if (lib) {
                        var lfn = handler && handler.handler ? handler.handler : handler;
                        var run = function () { lfn.call(window, jq.Event('load')); };
                        recordLibInit(lib, 'load', run);
                        if (holding) enqueue('load', run);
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
            try {
                var jqValue;
                Object.defineProperty(window, 'jQuery', {
                    configurable: true,
                    enumerable: true,
                    get: function () { return jqValue; },
                    set: function (v) { jqValue = v; hookJQuery(v); }
                });
            } catch (e) { }
        }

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
                        enqueue(kind2, run);
                        return;
                    }
                }
            }
            return origAEL.call(this, type, listener, options);
        };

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

        function cleanup() {
            if ($) {
                try {
                    if ($.fn.dataTable && $.fn.dataTable.tables) {
                        $.fn.dataTable.tables().forEach(function (t) {
                            try { $(t).DataTable().destroy(); } catch (e) { }
                        });
                    }
                } catch (e) { }
            }

            tracked.jq.forEach(function (r) {
                try { r[0].event.remove(r[1], r[2], r[3], r[4]); } catch (e) { }
            });
            tracked.native.forEach(function (r) {
                try { r[0].removeEventListener(r[1], r[2], r[3]); } catch (e) { }
            });
            tracked.intervals.forEach(function (id) { clearInterval(id); });
            log('cleanup', tracked.jq.length, 'jq,', tracked.native.length, 'native,', tracked.intervals.length, 'interval');
            tracked = { jq: [], native: [], intervals: [] };

            if ($) {
                try { $(document).off('focusin.bs.modal'); } catch (e) { }
            }
        }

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
                        (libInit[key] || []).forEach(function (r) { enqueue(r.kind, wrap(r.run)); });
                        log('skip (sudah dimuat)', src, (libInit[key] || []).length, 'init diputar ulang');
                        return resolve();
                    }

                    var s = document.createElement('script');
                    Array.prototype.forEach.call(el.attributes, function (a) {
                        if (a.name === 'type' || a.name === 'data-cms-type') return;
                        try { s.setAttribute(a.name, a.value); } catch (e) { }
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
                        insertAfter(el, s);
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

        function showFlash() {
            var el = document.getElementById('cms-flash');
            if (!el) return;
            var items = [];
            try { items = JSON.parse(el.textContent || '[]'); } catch (e) { }
            el.remove();
            items.forEach(function (f) {
                if (typeof window.notif === 'function') return window.notif(f.message, f.type);
                if ($ && $.notify) {
                    var icon = f.type === 'success' ? 'fa fa-check' : (f.type === 'danger' ? 'fa fa-warning' : 'fa fa-info');
                    $.notify({ title: f.message, message: '', icon: icon }, { type: f.type });
                }
            });
        }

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
            Object.keys(d.set).forEach(function (k) { try { el.setAttribute(k, d.set[k]); } catch (e) { } });
            d.unset.forEach(function (k) { el.removeAttribute(k); });
            if (d.set.style !== undefined) {
                el.style.removeProperty('overflow');
                el.style.removeProperty('overflow-y');
            }
        }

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

        var navTarget = null;
        var SPA_MARKER = 'CmsSpa.pageEnd';
        var FRONT_MARKER = /<script\s[^>]*data-spa-mode="front"/;

        /* Halaman depan dan panel admin memakai CSS yang berbeda, jadi tidak boleh saling menggantikan lewat SPA. */
        function sameLayout(html) {
            return html.indexOf(SPA_MARKER) > -1 && FRONT_MARKER.test(html) === front;
        }

        function leaveTo(dest) {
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
                return result.then(function (resp) {
                    if (!navTarget || !samePage(navTarget, requested)) return resp;
                    return resp.clone().text().then(function (html) {
                        if (sameLayout(html)) return resp;
                        var dest = navTarget.href;
                        navTarget = null;
                        log('tujuan bukan halaman SPA (status ' + resp.status + '), pindah halaman biasa:', dest);
                        leaveTo(dest);
                        throw abortError();
                    }, function () { return resp; });
                });
            };
        }

        if (front) {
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

        var SCROLL_KEY = 'cms-spa-scroll';
        var SCROLL_LIMIT = 50;
        var scrollMemo = {};
        var restoreY = null;
        var navigating = false;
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
            try { sessionStorage.setItem(SCROLL_KEY, JSON.stringify(scrollMemo)); } catch (e) { }
        }

        function restoreScroll(final) {
            if (restoreY === null) return;
            if (!final || scrollTop() < restoreY - 2) window.scrollTo(0, restoreY);
            if (final) restoreY = null;
        }

        if (front) {
            try { scrollMemo = JSON.parse(sessionStorage.getItem(SCROLL_KEY) || '{}') || {}; } catch (e) { scrollMemo = {}; }
            try { if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual'; } catch (e) { }

            var scrollQueued = false;
            window.addEventListener('scroll', function () {
                if (scrollQueued || navigating) return;
                scrollQueued = true;
                window.requestAnimationFrame(function () {
                    scrollQueued = false;
                    if (!navigating) rememberScroll(window.location.href);
                });
            }, { passive: true });

            window.addEventListener('popstate', function (e) {
                var alpine = e.state && e.state.alpine;
                var href = window.location.href;

                if (!alpine || !alpine.snapshotIdx) {
                    if (typeof scrollMemo[href] === 'number') {
                        window.scrollTo(0, scrollMemo[href]);
                    } else if (window.location.hash) {
                        var id = window.location.hash.slice(1);
                        try { id = decodeURIComponent(id); } catch (err) { }
                        var target = document.getElementById(id);
                        if (target) target.scrollIntoView();
                    }
                    return;
                }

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

            window.addEventListener('pageshow', function (e) {
                if (!e.persisted) return;
                navigating = false;
                restoreY = null;
                navTarget = null;
                currentDoc = docIdOf(window.history.state);
            });

            var navType = '';
            try {
                var navEntry = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
                navType = navEntry ? navEntry.type : '';
            } catch (e) { }
            if ((navType === 'reload' || navType === 'back_forward') && scrollMemo[window.location.href] > 0) {
                var initialY = scrollMemo[window.location.href];
                window.addEventListener('load', function () {
                    if (scrollTop() < 10) window.scrollTo(0, initialY);
                });
            }
        }

        window.CmsSpa = {
            debug: false,
            mode: front ? 'front' : 'admin',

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
                        if (navigated && typeof window.onload === 'function' && window.onload !== prevOnload) {
                            var onload = window.onload;
                            enqueue('load', function () { onload.call(window, new Event('load')); });
                        }
                        release();
                        showFlash();
                        if (front) {
                            restoreScroll(true);
                            navigating = false;
                        }
                        document.dispatchEvent(new CustomEvent('cms:page-ready'));
                    });
            }
        };

        document.addEventListener('livewire:navigate', function (e) {
            var d = e.detail || {};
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
            if (front) { window.location.replace(window.location.href); return; }
            release();
        });
    })(window, document);
</script>