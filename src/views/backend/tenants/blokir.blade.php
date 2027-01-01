{{-- Dialog blokir akun admin tenant. Tombol pembukanya: data-blokir="1|0" data-url data-nama. Dipakai di daftar dan formulir tenant. --}}
<div class="modal fade" id="tnt-blokir" tabindex="-1" role="dialog" aria-labelledby="tnt-blokir-judul" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content tnt">
            <div class="modal-header"><h5 class="modal-title" id="tnt-blokir-judul">Blokir akun admin?</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p>Admin <b data-isi="nama"></b> langsung keluar dan tidak bisa masuk lagi ke panel maupun dashboard, baik dengan username, email, atau Google. Websitenya tetap tampil, dan akun stafnya tidak ikut diblokir.</p>
                <label class="tnt-label" for="tnt-blokir-alasan">Alasan (boleh kosong)</label>
                <textarea id="tnt-blokir-alasan" class="tnt-isian" rows="3" maxlength="500"></textarea>
                <p class="tnt-redup mb-0">Hanya untuk catatan Anda, tidak ditampilkan ke pemilik akun.</p>
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol" style="background:#b42318;border-color:#b42318;color:#fff">Blokir akun</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('tnt-blokir');
    if (!modal || modal.dataset.siap) return;
    modal.dataset.siap = '1';
    var alasan = document.getElementById('tnt-blokir-alasan'), ya = modal.querySelector('[type=submit]'), tombol = null;
    var aman = function (teks) { return $('<i>').text(teks).html(); };
    function kirim(data, selesai) {
        var t = tombol;
        t.disabled = ya.disabled = true;
        $.ajax({ url: t.dataset.url, type: 'POST', headers: { Accept: 'application/json' }, data: $.extend({ _token: '{{ csrf_token() }}', _method: 'PATCH' }, data) }).done(function (r) {
            notif(aman(r.message), 'success');
            if (selesai) selesai();
            t.dispatchEvent(new CustomEvent('blokir:selesai', { bubbles: true, detail: r }));
        }).fail(function (x) {
            notif(aman((x.responseJSON && x.responseJSON.message) || 'Belum berubah. Coba lagi.'), 'danger');
        }).always(function () { t.disabled = ya.disabled = false; });
    }
    document.querySelectorAll('[data-blokir]').forEach(function (b) {
        b.addEventListener('click', function () {
            tombol = b;
            if (b.dataset.blokir === '1') {
                modal.querySelector('[data-isi=nama]').textContent = b.dataset.nama;
                alasan.value = '';
                $(modal).modal('show');
                return;
            }
            konfirmasi({ title: 'Buka blokir akun ini?', text: 'Admin ' + b.dataset.nama + ' bisa masuk lagi dengan password yang sama.', type: 'info', showCancelButton: true, confirmButtonText: 'Buka blokir', cancelButtonText: 'Batal' }, function (setuju) {
                if (setuju) kirim({ blokir: 0 });
            });
        });
    });
    $(modal).on('shown.bs.modal', function () { alasan.focus(); });
    modal.addEventListener('input', function (e) { e.stopPropagation(); });
    modal.querySelector('form').addEventListener('submit', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (ya.disabled) return;
        kirim({ blokir: 1, alasan: alasan.value }, function () { $(modal).modal('hide'); });
    });
});
</script>
@endpush
