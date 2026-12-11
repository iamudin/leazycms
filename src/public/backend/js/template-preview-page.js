/*
 * Berjalan di jendela pratinjau: menerima perintah muat ulang atau gaya baru dari editor template,
 * dan melaporkan galat halaman.
 * Disisipkan oleh Support/TemplatePreview.php. Komentar hanya gaya blok, pernyataan diakhiri titik koma.
 */
(function (window, document) {
    'use strict';

    var param = 'lz-preview';

    if (!window.BroadcastChannel) {
        return;
    }

    function ready() {
        window.lzPreviewChannel.postMessage({ type: 'ready', error: window.lzPreviewError || null });
        showBadge();
    }

    function showBadge() {
        if (window.lzPreviewError || document.getElementById('lz-preview-badge')) {
            return;
        }

        var badge = document.createElement('div');

        badge.id = 'lz-preview-badge';
        badge.textContent = 'Pratinjau, hanya Anda yang melihat';
        badge.style.cssText = 'position:fixed;left:12px;bottom:12px;z-index:2147483000;padding:5px 11px;border-radius:999px;background:#191a21;color:#f8f8f2;font:500 12px/1.5 system-ui,sans-serif;pointer-events:none;opacity:.9';
        document.body.appendChild(badge);
    }

    /* Ganti isi styles.css di tempat: posisi gulir, isian form, dan menu yang terbuka tidak berubah. */
    function applyStyle(css) {
        var found = document.querySelectorAll('[data-lz-style]');
        var current = found[found.length - 1];
        var style;

        if (window.lzPreviewError || (current && current.tagName === 'STYLE' && current.textContent === css && found.length === 1)) {
            return;
        }

        style = document.createElement('style');
        style.setAttribute('data-lz-style', '');
        style.textContent = css;

        /* Di letak yang sama, supaya urutan gaya halaman tetap. Navigasi SPA bisa meninggalkan gaya lama. */
        if (current) {
            current.parentNode.insertBefore(style, current);
        } else {
            document.head.appendChild(style);
        }
        found.forEach(function (element) {
            element.remove();
        });
    }

    /* Navigasi SPA menjalankan skrip ini lagi di jendela yang sama. */
    if (window.lzPreviewChannel) {
        ready();
        return;
    }

    window.lzPreviewChannel = new window.BroadcastChannel('lz-template-preview');
    window.lzPreviewChannel.onmessage = function (event) {
        var target;

        if (event.data.type === 'ping') {
            ready();
        } else if (event.data.type === 'reload') {
            window.location.reload();
        } else if (event.data.type === 'style') {
            applyStyle(event.data.css);
        } else if (event.data.type === 'go') {
            target = new URL(event.data.url, window.location.href);
            if (target.origin !== window.location.origin) {
                return;
            }
            if (target.pathname === window.location.pathname) {
                window.location.reload();
            } else {
                window.location.href = target.href;
            }
        }
    };
    window.addEventListener('pagehide', function () {
        window.lzPreviewChannel.postMessage({ type: 'bye' });
    });

    /* Tautan di dalam halaman ikut membuka versi pratinjau, supaya draf tetap terlihat saat berpindah. */
    function keepPreview(event) {
        var link = event.target.closest && event.target.closest('a[href]');
        var url;

        if (!link || link.origin !== window.location.origin || link.hasAttribute('download') || (link.getAttribute('href') || '').charAt(0) === '#') {
            return;
        }

        url = new URL(link.href);
        if (!url.searchParams.has(param)) {
            url.searchParams.set(param, '1');
            link.href = url.href;
        }
    }

    ['mouseover', 'focusin', 'touchstart'].forEach(function (type) {
        document.addEventListener(type, keepPreview, { capture: true, passive: true });
    });

    ready();
})(window, document);
