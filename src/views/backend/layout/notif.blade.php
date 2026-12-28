@php
    $notifUser = auth()->user();
    $notifQuery = fn () => \Leazycms\Web\Models\Notification::visibleTo($notifUser)->where('is_read', false);
    $notifTotal = $notifUser ? $notifQuery()->count() : 0;
    $notifItems = $notifTotal ? $notifQuery()->latest()->limit(8)->get() : collect();
@endphp
<li class="dropdown notif-lonceng" title="Pemberitahuan">
    <a class="app-nav__item" href="javascript:void(0)" data-toggle="dropdown" aria-label="Pemberitahuan{{ $notifTotal ? ', ' . $notifTotal . ' belum dibaca' : '' }}"><i class="fa fa-bell-o fa-lg text-warning"></i>
        @if($notifTotal) <span class="badge badge-warning">{{ $notifTotal > 99 ? '99+' : $notifTotal }}</span>@endif
    </a>
    <div class="dropdown-menu dropdown-menu-right notif-panel">
        <div class="notif-panel__kepala">
            <strong>Pemberitahuan</strong>
            @if($notifTotal)
                <form method="POST" action="{{ route('notifications.read_all') }}" data-notif-form>
                    @csrf
                    <button type="submit">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        <div class="push-baris" data-push hidden>
            <span>Notifikasi di perangkat ini<small></small></span>
            <button type="button" class="push-saklar" role="switch" aria-checked="false" aria-label="Notifikasi di perangkat ini"></button>
        </div>
        <div class="notif-panel__isi">
            @forelse($notifItems as $r)
                <a @if($r->opensInPanel()) wire:navigate @endif class="notif-panel__item" href="{{ route('notifreader', $r->id) }}">
                    <strong>{{ $r->title }}</strong>
                    <span>{{ $r->message }}</span>
                    <small>{{ $r->created_at?->diffForHumans() }}</small>
                </a>
            @empty
                <p class="notif-panel__kosong">Tidak ada pemberitahuan baru</p>
            @endforelse
        </div>
        <a wire:navigate class="notif-panel__kaki" href="{{ route('notifications.index') }}">Lihat semua riwayat{{ $notifTotal > $notifItems->count() ? ' (' . ($notifTotal - $notifItems->count()) . ' lagi belum dibaca)' : '' }}</a>
    </div>
</li>
<style>
    .notif-panel { width: 340px; max-width: calc(100vw - 20px); padding: 0; border-radius: 10px; overflow: hidden; }
    .notif-panel__kepala { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 11px 16px; border-bottom: 1px solid #e2e8f0; color: #0f172a; }
    .notif-panel__kepala form { margin: 0; }
    .notif-panel__kepala button { border: 0; background: none; padding: 0; color: #2563eb; font-size: .82rem; cursor: pointer; }
    .notif-panel__kepala button:hover { text-decoration: underline; }
    .notif-panel__isi { max-height: min(380px, 60vh); overflow-y: auto; }
    .notif-panel__item { display: block; padding: 11px 16px; border-bottom: 1px solid #f1f5f9; color: #334155; text-decoration: none; font-size: .87rem; line-height: 1.4; overflow-wrap: anywhere; white-space: normal; }
    .notif-panel__item { transition: background-color .15s, box-shadow .15s; }
    .notif-panel__item:hover, .notif-panel__item:focus { background: #eff6ff; color: #0f172a; text-decoration: none; box-shadow: inset 3px 0 0 var(--primary, #2563eb); }
    .notif-panel__item:hover strong { color: var(--primary, #2563eb); }
    .notif-panel__kaki { transition: background-color .15s; }
    .notif-panel__kaki:hover { background: #f1f5f9; text-decoration: none; }
    .notif-panel__item strong { display: block; color: #0f172a; }
    .notif-panel__item span { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .notif-panel__item small { color: #64748b; }
    .notif-panel__kosong { margin: 0; padding: 26px 16px; text-align: center; color: #64748b; font-size: .9rem; }
    .notif-panel__kaki { display: block; padding: 11px 16px; text-align: center; font-weight: 600; font-size: .87rem; color: #2563eb; border-top: 1px solid #e2e8f0; }
    @media (max-width: 767px) { .notif-lonceng { position: static; } .notif-lonceng .notif-panel { left: 10px !important; right: 10px !important; top: 56px !important; width: auto; transform: none !important; } }
</style>
<script>
    /* Untuk lonceng dan halaman riwayat. Pendengar lama dilepas dulu karena skrip ini berjalan lagi di setiap navigasi SPA. */
    (function () {
        if (window.CmsNotifLepas) { window.CmsNotifLepas(); }
        function buka(url) {
            if (window.CmsSpa && window.Livewire && typeof window.Livewire.navigate === 'function') { window.Livewire.navigate(url); }
            else { window.location.assign(url); }
        }
        function kabar(teks, tipe) { if (typeof window.notif === 'function') { window.notif(teks, tipe); } }
        function saatKirim(kejadian) {
            var form = kejadian.target;
            if (form.matches('[data-notif-cari]')) {
                kejadian.preventDefault();
                var isi = new URLSearchParams(new FormData(form));
                Array.from(isi.keys()).forEach(function (k) { if (!isi.get(k)) { isi.delete(k); } });
                buka(form.getAttribute('action') + (isi.toString() ? '?' + isi : ''));
                return;
            }
            if (!form.matches('[data-notif-form]')) { return; }
            kejadian.preventDefault();
            var tombol = form.querySelector('button');
            tombol.disabled = true;
            fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (jawaban) {
                    if (!jawaban.ok) { throw new Error(jawaban.status === 419 ? 'Sesi sudah berakhir. Muat ulang halaman lalu coba lagi.' : 'Permintaan gagal (' + jawaban.status + '). Coba lagi.'); }
                    return jawaban.json();
                })
                .then(function () {
                    if (window.CmsSpa && window.Livewire) { buka(window.location.href); } else { window.location.reload(); }
                })
                .catch(function (galat) {
                    tombol.disabled = false;
                    kabar(galat instanceof TypeError ? 'Koneksi terputus. Periksa jaringan lalu coba lagi.' : galat.message, 'danger');
                });
        }
        function saatGanti(kejadian) {
            var form = kejadian.target.matches('select') && kejadian.target.closest('[data-notif-cari]');
            if (form) { form.requestSubmit(); }
        }
        document.addEventListener('submit', saatKirim);
        document.addEventListener('change', saatGanti);
        window.CmsNotifLepas = function () {
            document.removeEventListener('submit', saatKirim);
            document.removeEventListener('change', saatGanti);
        };
    })();
</script>
@include('cms::backend.layout.push')
