{{-- Sakelar push di lonceng dan ajakan sekali tampil. Pakai komentar /* */ saja di skrip: halaman panel diringkas jadi satu baris. --}}
@php
    $pushNyala = $notifUser && \Leazycms\Web\Support\TenantReview::kunci() === 'terbuka' && !\Leazycms\Web\Support\DemoMode::aktif() && \Leazycms\Web\Support\PanelPush::siap();
@endphp
@if($pushNyala)
<div class="push-ajakan" id="push-ajakan" role="dialog" aria-label="Pemberitahuan di perangkat ini" hidden>
    <i class="fa fa-bell-o" aria-hidden="true"></i>
    <div>
        <strong>Terima pemberitahuan di perangkat ini?</strong>
        <p>Kiriman formulir dan kabar lain langsung muncul, walaupun panel ini sedang ditutup.</p>
        <button type="button" class="btn btn-primary btn-sm" data-push-nyala>Nyalakan</button>
        <button type="button" class="btn btn-light border btn-sm" data-push-nanti>Nanti saja</button>
    </div>
</div>
<style>
    .push-baris { display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; color: #334155; font-size: .85rem; line-height: 1.4; white-space: normal; }
    .push-baris span { flex: 1; min-width: 0; }
    .push-baris small { display: block; color: #64748b; }
    .push-saklar { position: relative; flex: none; width: 42px; height: 24px; padding: 0; border: 0; border-radius: 999px; background: #94a3b8; cursor: pointer; transition: background-color .15s; }
    .push-saklar::after { content: ""; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .15s; }
    .push-saklar[aria-checked=true] { background: var(--primary, #2563eb); }
    .push-saklar[aria-checked=true]::after { transform: translateX(18px); }
    .push-saklar:disabled { opacity: .5; cursor: default; }
    .push-saklar:focus-visible { outline: 2px solid var(--primary, #2563eb); outline-offset: 2px; }
    .push-ajakan { position: fixed; right: 20px; bottom: 20px; z-index: 1040; display: flex; gap: 14px; width: 360px; max-width: calc(100vw - 40px); padding: 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; color: #334155; box-shadow: 0 12px 32px rgba(15, 23, 42, .18); font-size: .9rem; }
    .push-ajakan[hidden] { display: none; }
    .push-ajakan > i { flex: none; width: 38px; height: 38px; border-radius: 50%; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; }
    .push-ajakan strong { color: #0f172a; }
    .push-ajakan p { margin: 4px 0 12px; color: #475569; }
    @media (prefers-reduced-motion: reduce) { .push-saklar, .push-saklar::after { transition: none; } }
</style>
<script>
    /* Berjalan lagi di setiap navigasi SPA, jadi semua pendengar dipasang pada elemen halaman ini saja */
    (function () {
        var atur = {
            kunci: @json(\Leazycms\Web\Support\WebPush::kunciServer()),
            pekerja: @json(route('push.pekerja', [], false)),
            lingkup: @json('/' . admin_path() . '/'),
            simpan: @json(route('push.simpan', [], false)),
            hapus: @json(route('push.hapus', [], false)),
            pemilik: @json((string) $notifUser->id),
            tersimpan: @json(\Leazycms\Web\Support\PanelPush::tersimpan(request()))
        };
        var baris = document.querySelector('[data-push]'), ajakan = document.getElementById('push-ajakan');
        if (!baris) { return; }
        var saklar = baris.querySelector('button'), ket = baris.querySelector('small');
        var bisa = window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        var apel = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

        function ingat(isi) { try { if (isi === undefined) { return localStorage.getItem('cms_push') || ''; } localStorage.setItem('cms_push', isi); } catch (x) { return ''; } }
        function kabar(teks, tipe) { if (typeof window.notif === 'function') { window.notif(teks, tipe); } }
        function tampil(nyala, teks, mati) {
            saklar.setAttribute('aria-checked', nyala ? 'true' : 'false');
            saklar.disabled = !!mati;
            ket.textContent = teks;
        }
        function kirim(alamat, isi) {
            var token = document.querySelector('meta[name="csrf-token"]');
            return fetch(alamat, { method: 'POST', credentials: 'same-origin', body: JSON.stringify(isi || {}), headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token ? token.content : '' } })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (d) {
                        if (!r.ok) { throw new Error(r.status === 419 || r.status === 401 ? 'Sesi sudah berakhir. Muat ulang halaman lalu coba lagi.' : (d.message || 'Permintaan gagal (' + r.status + ').')); }
                        return d;
                    });
                });
        }
        function urai(s) {
            var b = atob((s + '==='.slice((s.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            return Uint8Array.from(b, function (c) { return c.charCodeAt(0); });
        }
        function sama(a, b) { a = new Uint8Array(a || new ArrayBuffer(0)); return a.length === b.length && a.every(function (v, i) { return v === b[i]; }); }
        function siap(reg) {
            if (reg.active) { return reg; }
            return new Promise(function (ya, tidak) {
                var p = reg.installing || reg.waiting;
                if (!p) { return tidak(new Error('Browser belum siap. Coba lagi.')); }
                p.addEventListener('statechange', function () { if (p.state === 'activated') { ya(reg); } else if (p.state === 'redundant') { tidak(new Error('Browser menolak memasang push.')); } });
            });
        }
        function daftar(contoh) {
            var kunci = urai(atur.kunci);
            return navigator.serviceWorker.register(atur.pekerja, { scope: atur.lingkup, updateViaCache: 'none' }).then(siap).then(function (reg) {
                return reg.pushManager.getSubscription().then(function (ada) {
                    if (ada && sama(ada.options && ada.options.applicationServerKey, kunci)) { return ada; }
                    return (ada ? ada.unsubscribe() : Promise.resolve()).then(function () { return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: kunci }); });
                });
            }).then(function (s) {
                var d = s.toJSON();
                return kirim(atur.simpan, { endpoint: d.endpoint, p256dh: d.keys.p256dh, auth: d.keys.auth, contoh: !!contoh });
            });
        }
        function nyalakan() {
            if (ajakan) { ajakan.hidden = true; }
            tampil(false, 'Menunggu izin browser...', true);
            /* Promise.resolve: Safari lama memakai callback */
            return Promise.resolve(Notification.requestPermission()).then(function (izin) {
                if (izin !== 'granted') { return keadaan(); }
                tampil(false, 'Menyalakan...', true);
                return daftar(true).then(function () {
                    ingat('ya:' + atur.pemilik);
                    tampil(true, 'Menyala');
                });
            }).catch(function (x) {
                keadaan();
                kabar(x && x.name === 'AbortError' ? 'Layanan push browser ini tidak bisa dihubungi atau sedang dimatikan.' : ((x && x.message) || 'Push belum bisa dinyalakan.'), 'danger');
            });
        }
        function matikan() {
            tampil(true, 'Mematikan...', true);
            return kirim(atur.hapus).then(function () { return navigator.serviceWorker.getRegistration(atur.lingkup); })
                .then(function (reg) { return reg && reg.pushManager.getSubscription(); })
                .then(function (s) { return s && s.unsubscribe(); })
                .then(function () { ingat('tidak'); keadaan(); })
                .catch(function (x) { tampil(true, 'Menyala'); kabar((x && x.message) || 'Push belum bisa dimatikan.', 'danger'); });
        }
        function keadaan() {
            var pilihan = ingat();
            if (!bisa) {
                return tampil(false, apel ? 'Di iPhone dan iPad: buka menu Bagikan, pilih Tambah ke Layar Utama, lalu buka panel dari ikonnya' : 'Browser ini tidak mendukung push', true);
            }
            if (Notification.permission === 'denied') { return tampil(false, 'Diblokir. Izinkan notifikasi lewat ikon di samping alamat website', true); }
            if (Notification.permission === 'granted' && pilihan === 'ya:' + atur.pemilik) {
                tampil(true, 'Menyala');
                /* Baru masuk lagi: daftarkan ulang perangkat ini tanpa bertanya */
                if (!atur.tersimpan) { daftar(false).catch(function () { tampil(false, 'Belum tersambung. Nyalakan lagi'); }); }
                return;
            }
            tampil(false, 'Muncul walaupun panel sedang ditutup');
            var nanti = /^nanti:(\d+)$/.exec(pilihan);
            if (ajakan && Notification.permission === 'default' && (!pilihan || (nanti && Date.now() > +nanti[1]))) { ajakan.hidden = false; }
        }
        baris.hidden = false;
        saklar.addEventListener('click', function (e) { e.stopPropagation(); saklar.getAttribute('aria-checked') === 'true' ? matikan() : nyalakan(); });
        baris.addEventListener('click', function (e) { e.stopPropagation(); });
        if (ajakan) {
            ajakan.querySelector('[data-push-nyala]').addEventListener('click', nyalakan);
            ajakan.querySelector('[data-push-nanti]').addEventListener('click', function () { ingat('nanti:' + (Date.now() + 30 * 864e5)); ajakan.hidden = true; });
        }
        keadaan();
    })();
</script>
@endif
