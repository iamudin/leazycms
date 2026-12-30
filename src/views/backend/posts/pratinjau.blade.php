{{--
    Penampil halaman website di ukuran komputer, tablet, dan HP.
    $tab = true: baris atasnya memuat pilihan "Tampilan di website" dan "Isian" untuk halaman lihat.
    $penuh = true: jendela sepenuh layar yang dibuka tombol Pratinjau di formulir. Selain itu dipasang di halaman lihat.
    LzPratinjau(elemen) mengembalikan { buka(alamat, catatan), tunggu(), gagal(pesan) }.
--}}
@php $penuh = $penuh ?? false; $tab = $tab ?? false; @endphp
@push('styles')
<style>
    .prv { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; }
    .prv[hidden], .prv [hidden] { display: none !important; }
    .prv-bilah { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--tnt-garis); }
    .prv-bilah > div:first-child { flex: 1 1 180px; min-width: 0; } .prv-bilah b { display: block; font-size: 15px; } .prv-bilah small { display: block; color: var(--tnt-redup); font-size: 13px; }
    .prv-layar { display: inline-flex; padding: 3px; border-radius: 9px; background: #eef2f6; }
    .prv-layar button { width: 42px; height: 34px; border: 0; border-radius: 7px; background: none; color: #475569; font-size: 16px; cursor: pointer; }
    .prv-layar button:hover { color: #0f172a; } .prv-layar button[aria-pressed=true] { background: #fff; color: var(--tnt-utama); box-shadow: 0 1px 3px rgba(15, 23, 42, .18); }
    .prv-catatan { margin: 0; padding: 10px 16px; border-bottom: 1px solid #f3dfb4; background: #fdf0d5; color: #6b4100; font-size: 14px; }
    .prv-panggung { position: relative; flex: none; height: calc(100vh - 240px); min-height: 480px; overflow: hidden; background: #dfe5ec; }
    .prv-panggung iframe { position: absolute; top: 0; left: 0; border: 0; background: #fff; transform-origin: 0 0; }
    .prv-tunggu { position: absolute; inset: 0; z-index: 1; display: flex; flex-direction: column; gap: 12px; align-items: center; justify-content: center; padding: 20px; background: #dfe5ec; color: #334155; font-weight: 600; text-align: center; }
    .prv-tunggu i { font-size: 22px; }
    .prv--penuh { position: fixed; inset: 0; z-index: 1060; border: 0; border-radius: 0; }
    .prv--penuh .prv-panggung { flex: 1; height: auto !important; min-height: 0; }
    .prv-bilah .tnt-tab { flex: 1 1 260px; margin: -10px 0 -11px -4px; padding: 0; border: 0; }
    .prv--penuh .prv-bilah .tnt-tab [data-bagian=data] { display: none; }
    @media (max-width: 767px) { .prv [data-tab-baru] span, .prv [data-tutup] span, .prv [data-penuh] span { display: none; } .prv:not(.prv--penuh) .prv-bilah .tnt-tab { flex-basis: 100%; margin-bottom: 0; } .prv--penuh .prv-bilah { flex-wrap: nowrap; } .prv--penuh .prv-bilah small { display: none; } .prv--penuh .prv-bilah > div:first-child { flex-basis: 70px; } }
</style>
@endpush
<section class="tnt prv {{ $penuh ? 'prv--penuh' : '' }}" id="{{ $penuh ? 'prv-jendela' : 'prv-halaman' }}" @if($penuh) hidden role="dialog" aria-modal="true" tabindex="-1" @endif aria-label="Pratinjau {{ $module->title }}">
    <div class="prv-bilah">
        @if($tab)
            <div class="tnt-tab" role="group" aria-label="Yang dilihat">
                <button type="button" data-bagian="web" aria-pressed="true"><i class="fa fa-desktop" style="color:#2563eb" aria-hidden="true"></i> Tampilan di website</button>
                <button type="button" data-bagian="data" aria-pressed="false"><i class="fa fa-list-alt" style="color:#0f766e" aria-hidden="true"></i> Isian</button>
            </div>
        @else
        <div><b>{{ $penuh ? 'Pratinjau' : 'Tampilan di website' }}</b><small>{{ $penuh ? 'Perubahan ini belum disimpan' : ($post->status === 'publish' ? 'Seperti yang dilihat pengunjung' : 'Belum terbit, hanya Anda yang bisa melihatnya') }}</small></div>
        @endif
        <div class="prv-layar" data-isi="web" role="group" aria-label="Ukuran layar">
            @foreach([1280 => ['Komputer', 'fa-desktop'], 820 => ['Tablet', 'fa-tablet'], 390 => ['HP', 'fa-mobile']] as $lebar => [$n, $ikon])<button type="button" data-lebar="{{ $lebar }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" title="{{ $n }}" aria-label="{{ $n }}"><i class="fa {{ $ikon }}" aria-hidden="true"></i></button>@endforeach
        </div>
        <a href="#" target="_blank" rel="noopener" class="tnt-tombol" data-tab-baru data-isi="web" title="Buka di tab baru"><i class="fa fa-external-link" aria-hidden="true"></i> <span>Tab baru</span></a>
        @unless($penuh)<button type="button" class="tnt-tombol" data-penuh data-isi="web" aria-pressed="false" aria-label="Layar penuh"><i class="fa fa-expand" aria-hidden="true"></i> <span>Layar penuh</span></button>@endunless
        @if($penuh)<button type="button" class="tnt-tombol" data-tutup aria-label="Tutup pratinjau"><i class="fa fa-times" aria-hidden="true"></i> <span>Tutup</span></button>@endif
    </div>
    <p class="prv-catatan" role="status" hidden></p>
    <div class="prv-panggung" data-isi="web"><iframe title="Tampilan {{ $module->title }} di website"></iframe><div class="prv-tunggu" role="status"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i><span>Menyiapkan pratinjau…</span></div></div>
</section>
@push('scripts')
<script>
    window.LzPratinjau = window.LzPratinjau || function (el) {
        var bingkai = el.querySelector('iframe'), panggung = el.querySelector('.prv-panggung'), tunggu = el.querySelector('.prv-tunggu'), catatan = el.querySelector('.prv-catatan'), tab = el.querySelector('[data-tab-baru]');
        var lebar = 1280, dibuka = false, jeda = null;
        var keadaan = function (teks, ikon) { clearTimeout(jeda); tunggu.hidden = teks === null; if (teks !== null) { tunggu.querySelector('span').textContent = teks; tunggu.querySelector('i').className = 'fa ' + ikon; } };
        // Halaman dibuat selebar layar aslinya, lalu dikecilkan supaya muat
        var ukur = function () {
            var w = panggung.clientWidth, h = panggung.clientHeight;
            if (!w || !h) return;
            // Di layar yang lebih lebar dari 1280, ukuran komputer ikut melebar supaya tidak menyisakan tepi kosong
            var l = lebar === 1280 ? Math.max(lebar, w) : lebar, skala = Math.min(1, w / l);
            bingkai.style.width = l + 'px';
            bingkai.style.height = h / skala + 'px';
            bingkai.style.transform = 'scale(' + skala + ')';
            bingkai.style.left = Math.max(0, (w - l * skala) / 2) + 'px';
        };
        // Di halaman lihat, tampilannya memenuhi sisa layar sampai ke bawah
        var tinggi = function () {
            if (!document.contains(el)) return window.removeEventListener('resize', tinggi);
            if (el.id === 'prv-jendela' || el.classList.contains('prv--penuh') || !panggung.offsetParent) return;
            var atas = panggung.getBoundingClientRect().top + window.scrollY;
            panggung.style.height = Math.max(window.innerWidth < 768 ? window.innerHeight - 140 : 480, window.innerHeight - atas - 16) + 'px';
        };
        window.addEventListener('resize', tinggi);
        tinggi();
        new ResizeObserver(ukur).observe(panggung);
        bingkai.addEventListener('load', function () { tinggi(); if (dibuka) keadaan(null); });

        var tombolPenuh = el.querySelector('[data-penuh]'), gulir = '';
        var penuh = function (ya) {
            if (ya === el.classList.contains('prv--penuh')) return;
            el.classList.toggle('prv--penuh', ya);
            if (ya) { gulir = document.body.style.overflow; document.body.style.overflow = 'hidden'; } else document.body.style.overflow = gulir;
            tombolPenuh.setAttribute('aria-pressed', ya);
            tombolPenuh.setAttribute('aria-label', ya ? 'Keluar dari layar penuh' : 'Layar penuh');
            tombolPenuh.querySelector('i').className = 'fa ' + (ya ? 'fa-compress' : 'fa-expand');
            tombolPenuh.querySelector('span').textContent = ya ? 'Keluar' : 'Layar penuh';
            tinggi();
        };
        if (tombolPenuh) {
            tombolPenuh.addEventListener('click', function () { penuh(!el.classList.contains('prv--penuh')); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.contains(el)) penuh(false); });
            document.addEventListener('livewire:navigating', function () { penuh(false); }, { once: true });
        }
        var pilih = function (l) {
            lebar = l;
            el.querySelectorAll('[data-lebar]').forEach(function (b) { b.setAttribute('aria-pressed', +b.dataset.lebar === l); });
            ukur();
        };
        el.querySelectorAll('[data-lebar]').forEach(function (b) { b.addEventListener('click', function () { pilih(+b.dataset.lebar); }); });
        if (window.innerWidth < 768) pilih(390);

        return {
            tunggu: function () { dibuka = false; tab.hidden = true; catatan.hidden = true; keadaan('Menyiapkan pratinjau…', 'fa-spinner fa-spin'); },
            gagal: function (pesan) { keadaan(pesan, 'fa-exclamation-circle'); },
            buka: function (alamat, isi) {
                this.tunggu();
                catatan.textContent = (isi || []).join(' '); catatan.hidden = !catatan.textContent;
                tinggi();
                tab.href = alamat; tab.hidden = false;
                dibuka = true;
                // Diganti, bukan ditambah ke riwayat, supaya tombol kembali tetap keluar dari halaman ini
                bingkai.contentWindow.location.replace(alamat);
                jeda = setTimeout(function () { keadaan(null); }, 12000);
                ukur();
            }
        };
    };
</script>
@endpush
