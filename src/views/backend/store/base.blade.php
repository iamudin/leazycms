{{--
    Bagian bersama halaman toko (daftar dan detail): gaya dasar, formulir tersembunyi, dan tombol
    Pasang, Aktifkan, Nonaktifkan, serta Beli. Variabel: $kind ('template' atau 'plugin').
--}}
@push('styles')
<style>
    .toko { --toko-teks: #0f172a; --toko-redup: #64748b; --toko-garis: #e2e8f0; --toko-latar: #f8fafc; --toko-utama: var(--theme-primary, #0d6efd); color: var(--toko-teks); }
    .toko *, .toko *::before, .toko *::after { box-sizing: border-box; }

    .toko-tombol { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 38px; padding: 0 14px; border-radius: 9px; font-weight: 600; font-size: 0.88rem; border: 1px solid transparent; cursor: pointer; text-decoration: none !important; white-space: nowrap; transition: background .15s, border-color .15s, color .15s; }
    .toko-tombol:disabled { opacity: .7; cursor: progress; }
    .toko-tombol--utama, .toko-tombol--beli { flex: 1; background: var(--toko-utama); color: #fff !important; }
    .toko-tombol--utama:hover, .toko-tombol--beli:hover { filter: brightness(.92); }
    .toko-tombol--beli { background: #0f172a; }
    .toko-tombol--redam { flex: 1; background: #fff; border-color: #fecaca; color: #b91c1c !important; }
    .toko-tombol--redam:hover { background: #fef2f2; }
    .toko-tombol--diam { flex: 1; background: #f1f5f9; color: var(--toko-redup) !important; cursor: default; }
    .toko-tombol--garis { background: #fff; border-color: var(--toko-garis); color: #334155 !important; }
    .toko-tombol--garis:hover { border-color: #94a3b8; }
    .toko-tombol--ikon { width: 38px; padding: 0; background: #fff; border-color: var(--toko-garis); color: #475569 !important; }
    .toko-tombol--ikon:hover { border-color: #94a3b8; }
    .toko-tombol--besar { height: 46px; font-size: 0.98rem; border-radius: 11px; width: 100%; }

    .toko-label { display: inline-flex; align-items: center; gap: 4px; font-size: 0.75rem; font-weight: 700; border-radius: 6px; padding: 3px 8px; }
    .toko-label--gratis { background: #ecfdf5; color: #047857; }
    .toko-label--milik { background: #eff6ff; color: #1d4ed8; }
    .toko-label--baru { background: #fef9c3; color: #854d0e; }
    .toko-label--hemat { background: #fff7ed; color: #c2410c; }

    .toko-info { display: flex; align-items: center; gap: 12px; justify-content: space-between; flex-wrap: wrap; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; font-size: 0.9rem; }
    .toko-info[hidden] { display: none; }
</style>
@endpush

<form id="toko-form-pasang" action="{{ $kind === 'template' ? route('appearance.install_cloud') : route('admin.plugins.install_cloud') }}" method="POST" hidden>
    @csrf
    <input type="hidden" name="url">
</form>
@if($kind === 'template')
    <form id="toko-form-aktifkan" action="{{ route('appearance.activate_template') }}" method="POST" hidden>
        @csrf
        <input type="hidden" name="slug">
    </form>
@else
    <form id="toko-form-aktifkan" action="{{ route('admin.plugins') }}" method="POST" hidden>
        @csrf
        <input type="hidden" name="plugin_name">
        <input type="hidden" name="action">
    </form>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-toko]');
    if (!root || root.dataset.tokoAksiSiap) return;
    root.dataset.tokoAksiSiap = '1';

    var jenis = root.dataset.tokoJenis;

    function tanya(judul, teks, lanjut) {
        if (typeof window.swal === 'function') {
            window.swal({ title: judul, text: teks, type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal' },
                function (ok) { if (ok) lanjut(); });
        } else if (window.confirm(judul + '\n' + teks)) {
            lanjut();
        }
    }

    function kabar(teks, tipe) {
        if (typeof window.notif === 'function') window.notif(teks, tipe);
        else window.alert(teks);
    }

    // Muat ulang isi halaman lewat SPA bila aktif, tanpa kehilangan tab, pencarian, dan posisi gulir.
    function segarkan() {
        sessionStorage.setItem('toko-gulir', JSON.stringify({ url: window.location.href, y: window.scrollY }));
        if (window.CmsSpa && window.Livewire && typeof window.Livewire.navigate === 'function') window.Livewire.navigate(window.location.href);
        else window.location.reload();
    }

    // Server menjawab dengan redirect dan pesan di sesi. Redirect tidak diikuti di sini supaya pesannya
    // masih utuh saat halaman disegarkan.
    function kirim(form, tombol, teks) {
        var isi = tombol.innerHTML;
        sibuk(tombol, teks);
        // Bukan form.action: formulir plugin punya isian bernama "action" yang menutupi alamatnya
        fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), redirect: 'manual', credentials: 'same-origin' })
            .then(function (jawaban) {
                if (jawaban.type === 'opaqueredirect' || jawaban.ok) return segarkan();
                throw new Error(jawaban.status === 419 ? 'Sesi sudah berakhir. Muat ulang halaman lalu coba lagi.' : 'Permintaan gagal (' + jawaban.status + '). Coba lagi.');
            })
            .catch(function (galat) {
                tombol.disabled = false;
                tombol.innerHTML = isi;
                kabar(galat instanceof TypeError ? 'Koneksi terputus. Periksa jaringan lalu coba lagi.' : galat.message, 'danger');
            });
    }

    try {
        var gulir = JSON.parse(sessionStorage.getItem('toko-gulir') || 'null');
        sessionStorage.removeItem('toko-gulir');
        // Ditunda sebentar: navigasi SPA mengembalikan gulir ke atas setelah halaman terpasang
        if (gulir && gulir.url === window.location.href && gulir.y > 0) setTimeout(function () { window.scrollTo(0, gulir.y); }, 60);
    } catch (e) { /* penyimpanan sesi tidak tersedia */ }

    function sibuk(tombol, teks) {
        tombol.disabled = true;
        tombol.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + teks;
    }

    // Data dikirim lewat formulir tersembunyi supaya token CSRF dan alamatnya ikut dari server.
    root.querySelectorAll('[data-toko-aksi]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var aksi = tombol.dataset.tokoAksi;
            var nama = tombol.dataset.nama;
            if (aksi === 'pasang') {
                tanya('Pasang ' + nama + '?', 'Berkas akan diunduh dari toko lalu dipasang di situs ini.', function () {
                    var form = document.getElementById('toko-form-pasang');
                    form.elements.url.value = tombol.dataset.url;
                    kirim(form, tombol, 'Memasang...');
                });
                return;
            }
            var form = document.getElementById('toko-form-aktifkan');
            var aktifkan = aksi === 'aktifkan';
            tanya((aktifkan ? 'Aktifkan ' : 'Nonaktifkan ') + nama + '?',
                jenis === 'template' ? 'Tampilan situs akan langsung berganti ke template ini.' : (aktifkan ? 'Fitur plugin ini akan langsung tersedia.' : 'Fitur plugin ini akan berhenti dipakai, datanya tetap tersimpan.'),
                function () {
                    if (jenis === 'template') {
                        form.elements.slug.value = tombol.dataset.slug;
                    } else {
                        form.elements.plugin_name.value = tombol.dataset.slug;
                        form.elements.action.value = aktifkan ? 'enable' : 'disable';
                    }
                    kirim(form, tombol, aktifkan ? 'Mengaktifkan...' : 'Menonaktifkan...');
                });
        });
    });

    // Pembayaran dibuka di tab baru. Setelah lunas, halaman ini perlu dimuat ulang supaya tombol Pasang muncul.
    var info = root.querySelector('[data-toko-info]');
    if (info) {
        root.querySelectorAll('[data-toko-beli]').forEach(function (tautan) {
            tautan.addEventListener('click', function () { info.hidden = false; });
        });
        info.querySelector('[data-toko-muat-ulang]').addEventListener('click', segarkan);
    }
});
</script>
@include('cms::backend.layout.js')
@endpush
