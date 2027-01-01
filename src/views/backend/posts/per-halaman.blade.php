{{-- Jumlah konten modul ini di setiap halaman website. Hanya untuk admin. --}}
@if(\Leazycms\Web\Support\TenantReview::kunci() === 'terbuka')
@php
    $khususHal = (int) get_option('post_perpage_' . $module->name) ?: null;
    $ikutHal = (int) ($module->web->post_perpage ?? 0) ?: (int) get_option('post_perpage:umum') ?: 10;
@endphp
<div class="dropdown">
    <button type="button" class="tnt-tombol" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Jumlah yang tampil di setiap halaman website"><i class="fa fa-list-ol" style="color:#0f766e" aria-hidden="true"></i> <span><b id="hal-kini">{{ $khususHal ?? $ikutHal }}</b> per halaman</span></button>
    <form class="dropdown-menu dropdown-menu-right" id="hal-form" action="{{ route('modul.per_halaman') }}" style="width:290px;max-width:calc(100vw - 32px);padding:16px">
        <input type="hidden" name="modul" value="{{ $module->name }}">
        <label for="hal-jumlah" style="font-weight:600">Jumlah {{ $module->title }} per halaman</label>
        <input type="number" class="tnt-isian" id="hal-jumlah" name="jumlah" min="1" max="100" inputmode="numeric" value="{{ $khususHal }}" placeholder="{{ $ikutHal }}">
        <p class="tnt-redup mt-2">Berlaku di website, bukan di tabel ini. Kosongkan untuk memakai angka {{ isset($module->web->post_perpage) ? 'bawaan template' : 'dari Setting' }} ({{ $ikutHal }}).</p>
        <button type="submit" class="tnt-tombol tnt-tombol--utama w-100 justify-content-center"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button>
    </form>
</div>
@push('scripts')
<script>
    $('#hal-form').on('submit', function (e) {
        e.preventDefault();
        var f = $(this), t = f.find('[type=submit]').prop('disabled', true);
        $.ajax({ url: f.attr('action'), method: 'POST', data: f.serialize() + '&_token={{ csrf_token() }}', headers: { Accept: 'application/json' } }).done(function (r) {
            $('#hal-kini').text(r.jumlah);
            f.prev('[data-toggle=dropdown]').dropdown('hide');
            notif(r.message, 'success');
        }).fail(function (x) {
            var d = x.responseJSON || {};
            notif($('<i>').text(d.errors ? Object.values(d.errors)[0][0] : (d.message || 'Server tidak menjawab. Coba lagi.')).html(), 'danger');
        }).always(function () { t.prop('disabled', false); });
    }).attr('novalidate', 'novalidate');
    $('#hal-form').parent().on('shown.bs.dropdown', function () { $('#hal-jumlah').trigger('focus').trigger('select'); });
</script>
@endpush
@endif
