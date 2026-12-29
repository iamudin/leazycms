{{-- Komentar pengunjung yang dipasang CMS. Kode captcha dan token baru diminta saat formulir dipakai, jadi aman untuk halaman yang di-cache. --}}
@php
    // Isi komentar dari pengunjung: selalu lewat e(), hanya ganti barisnya yang dipertahankan
    $isi = fn ($teks) => nl2br(e(trim(preg_replace('#<br\s*/?>\s*#i', "\n", (string) $teks))));
    $waktu = fn ($c) => $c->created_at ? $c->created_at->locale('id')->diffForHumans() : '';
    $nama = fn ($c) => trim((string) $c->name) ?: 'Pengunjung';
    $huruf = fn ($c) => mb_strtoupper(mb_substr($nama($c), 0, 1));
@endphp
<section class="cms-ikut cms-komentar not-prose" id="komentar" aria-label="Komentar">
    <div class="cms-judul" role="heading" aria-level="2">{{ $jumlah ? number_format($jumlah, 0, ',', '.') . ' komentar' : 'Komentar' }}</div>
    <form class="cms-form" method="post" action="{{ url($post->url) }}" data-kode="{{ url('captcha/refresh') }}" novalidate>
        <label for="cms-k-isi">Tulis komentar</label>
        <textarea id="cms-k-isi" name="comment_content" maxlength="500" placeholder="Apa pendapat Anda?"></textarea>
        <div data-lanjut hidden>
            <div class="cms-baris">
                <div><label for="cms-k-nama">Nama</label><input id="cms-k-nama" name="name" maxlength="50" placeholder="Nama Anda" autocomplete="name"></div>
                <div><label for="cms-k-email">Email <span>(boleh kosong, tidak ditampilkan)</span></label><input id="cms-k-email" type="email" name="email" maxlength="50" placeholder="nama@email.com" autocomplete="email"></div>
            </div>
            <div class="cms-baris"><div><label for="cms-k-kode">Ketik huruf dan angka pada gambar</label>
                <div class="cms-kode"><img class="no-lazy" alt="Kode pengaman" hidden><input id="cms-k-kode" name="captcha" maxlength="5" placeholder="5 huruf atau angka" autocomplete="off" autocapitalize="off" spellcheck="false"></div>
                <button type="button" class="cms-ganti" data-ganti>Sulit dibaca? Ganti gambar</button></div></div>
            <div class="cms-kirim"><button type="submit" class="cms-tombol"><span>Kirim komentar</span></button><span class="cms-redup">{{ $langsung ? 'Langsung tampil di halaman ini' : 'Tampil setelah diperiksa pengelola' }}</span></div>
        </div>
        <div class="cms-salah" role="alert" hidden></div>
    </form>
    <div class="cms-terima" role="status" tabindex="-1" hidden><strong>Terima kasih, komentar Anda sudah terkirim.</strong><br><span data-kabar>Komentar akan tampil setelah diperiksa pengelola.</span><br><button type="button" class="cms-ganti" data-lagi>Tulis komentar lain</button></div>
    <div data-daftar style="margin-top:12px" @if($komentar->isEmpty()) hidden @endif>
            @foreach($komentar as $c)
                @if($loop->index === 10)<details><summary>Lihat {{ $komentar->count() - 10 }} komentar lainnya</summary>@endif
                <div class="cms-komen"><span class="cms-huruf" aria-hidden="true">{{ $huruf($c) }}</span><div class="cms-isi">
                    <div><span class="cms-nama">{{ $nama($c) }}</span> <span class="cms-redup">{{ $waktu($c) }}</span></div>
                    <div>{!! $isi($c->content) !!}</div>
                    @foreach($c->childs as $b)
                        <div class="cms-komen"><span class="cms-huruf" aria-hidden="true">{{ $huruf($b) }}</span><div class="cms-isi">
                            <div><span class="cms-nama">{{ $nama($b) }}</span>@if($b->user_id) <span class="cms-cap">Pengelola</span>@endif <span class="cms-redup">{{ $waktu($b) }}</span></div>
                            <div>{!! $isi($b->content) !!}</div>
                        </div></div>
                    @endforeach
                </div></div>
                @if($loop->last && $loop->count > 10)</details>@endif
            @endforeach
    </div>
</section>
<script>
(function () {
    document.querySelectorAll('.cms-komentar:not([data-siap])').forEach(function (wadah) {
        wadah.setAttribute('data-siap', '1');
        var form = wadah.querySelector('form'), lanjut = form.querySelector('[data-lanjut]'), salah = form.querySelector('.cms-salah');
        var terima = wadah.querySelector('.cms-terima'), gambar = form.querySelector('img'), tombol = form.querySelector('[type=submit]');
        var isian = form.elements, token = '', kepala = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
        var kode = function () {
            return fetch(form.dataset.kode, { headers: kepala, credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
                token = d.csrf; gambar.src = d.url; gambar.hidden = false; isian.captcha.value = '';
            }).catch(function () { tegur('Kode pengaman gagal dimuat. Periksa koneksi internet, lalu tekan Ganti gambar.'); });
        };
        var tegur = function (teks, kolom) { salah.textContent = teks; salah.hidden = !teks; if (kolom) kolom.focus(); };
        // Komentar yang langsung tampil dipasang di daftar tanpa memuat ulang halaman. Isinya selalu sebagai teks, bukan HTML
        var hasil = function (tampil) {
            wadah.querySelector('[data-kabar]').textContent = tampil ? 'Komentar Anda sudah tampil di bawah ini.' : 'Komentar akan tampil setelah diperiksa pengelola.';
            if (!tampil) return;
            var buat = function (kelas, teks) { var s = document.createElement('div'); s.className = kelas; if (teks) s.textContent = teks; return s; };
            var baris = buat('cms-komen'), isi = buat('cms-isi'), daftar = wadah.querySelector('[data-daftar]');
            var tulisan = buat('', isian.comment_content.value.trim());
            tulisan.style.whiteSpace = 'pre-line';
            isi.append(buat('cms-nama', isian.name.value.trim()), tulisan);
            baris.append(buat('cms-huruf', isian.name.value.trim().charAt(0).toUpperCase()), isi);
            daftar.prepend(baris);
            daftar.hidden = false;
        };
        var buka = function () { if (!lanjut.hidden) return; lanjut.hidden = false; kode(); };
        isian.comment_content.addEventListener('focus', buka);
        isian.comment_content.addEventListener('input', buka);
        form.querySelector('[data-ganti]').addEventListener('click', function () { tegur(''); kode().then(function () { isian.captcha.focus(); }); });
        wadah.querySelector('[data-lagi]').addEventListener('click', function () { terima.hidden = true; form.hidden = false; isian.comment_content.value = ''; kode(); isian.comment_content.focus(); });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            buka();
            if (tombol.disabled) return;
            if (!isian.comment_content.value.trim()) return tegur('Tulis komentarnya dulu.', isian.comment_content);
            if (!isian.name.value.trim()) return tegur('Isi nama Anda.', isian.name);
            if (isian.email.value.trim() && !isian.email.checkValidity()) return tegur('Alamat email belum benar. Boleh juga dikosongkan.', isian.email);
            if (isian.captcha.value.trim().length !== 5) return tegur('Ketik 5 huruf dan angka pada gambar.', isian.captcha);
            tegur('');
            tombol.disabled = true;
            var data = new FormData(form);
            data.append('_token', token);
            fetch(form.action, { method: 'POST', body: data, headers: kepala, credentials: 'same-origin' }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (d) {
                    if (r.ok && d.error === 'None') { hasil(d.tampil === true); form.hidden = true; terima.hidden = false; terima.focus(); return; }
                    if (d.error === 'Captcha') return kode().then(function () { tegur('Kode pada gambar belum cocok. Coba kode yang baru.', isian.captcha); });
                    if (d.error === 'Closed') return tegur('Komentar untuk tulisan ini sudah ditutup.');
                    var k = d.errors && Object.keys(d.errors)[0];
                    return kode().then(function () { tegur(k ? d.errors[k][0] : (r.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.' : 'Komentar belum terkirim. Coba sekali lagi dengan kode yang baru.')); });
                });
            }).catch(function () { tegur('Komentar belum terkirim. Periksa koneksi internet, lalu coba lagi.'); }).then(function () { tombol.disabled = false; });
        });
    });
})();
</script>
