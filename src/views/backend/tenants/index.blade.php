@extends('cms::backend.layout.app', ['title' => 'Tenant'])
@include('cms::backend.tenants.style')
@php
    $protokol = request()->secure() ? 'https://' : 'http://';
    $alamatDaftar = fn (array $ganti) => route('tenant.index', array_filter(array_merge(request()->only(['status', 'kategori', 'cari', 'urut']), $ganti)));
    $tab = [
        'active' => ['fa-check-circle', '#15803d', 'Website bisa dibuka pengunjung, tidak termasuk website demo'],
        'demo' => ['fa-flask', '#7c3aed', 'Website yang akun demonya menyala'],
        'maintenance' => ['fa-wrench', '#0f766e', 'Pengunjung melihat halaman perbaikan'],
        'suspended' => ['fa-pause-circle', '#b45309', 'Pengunjung melihat halaman ditangguhkan'],
        'inactive' => ['fa-ban', '#b42318', 'Website tidak dilayani'],
        'semua' => ['fa-globe', '#2563eb', 'Semua website, termasuk website demo'],
    ];
    $disaring = $cari !== '' || $kategori !== '';
@endphp
@section('content')
<div class="tnt" id="tnt-daftar">
    <div class="tnt-atas">
        <div class="tnt-kepala"><i class="fa fa-globe" aria-hidden="true"></i><div>
            <h1>Tenant</h1>
            <div class="tnt-redup">{{ number_format($jumlah['semua'], 0, ',', '.') }} website, memakai {{ $ukuran($totalPakai) }} penyimpanan</div>
        </div></div>
        <div class="tnt-aksi">
            <div class="dropdown">
                <button type="button" class="tnt-tombol" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-cog" aria-hidden="true"></i> Pengaturan platform <i class="fa fa-angle-down" aria-hidden="true"></i></button>
                <div class="dropdown-menu dropdown-menu-right">
                    <button type="button" class="dropdown-item" onclick="openTenantNoticeModal()"><i class="fa fa-bell-o" aria-hidden="true"></i> Pengumuman ke tenant</button>
                    <a wire:navigate class="dropdown-item" href="{{ route('banner-tenant') }}"><i class="fa fa-bullhorn" aria-hidden="true"></i> Iklan tenant</a>
                    <button type="button" class="dropdown-item" onclick="openBrandConfig()"><i class="fa fa-tag" aria-hidden="true"></i> Merek di footer</button>
                    <button type="button" class="dropdown-item" onclick="openCpanelConfig()"><i class="fa fa-plug" aria-hidden="true"></i> API cPanel</button>
                </div>
            </div>
            <a wire:navigate href="{{ route('tenant.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah tenant</a>
        </div>
    </div>

    <div class="tnt-kotak">
        <nav class="tnt-tab" aria-label="Saring menurut status">
            @foreach($daftarTab as $kunci => $nama)
                @if($jumlah->get($kunci) || $status === $kunci || in_array($kunci, ['active', 'demo'], true))
                    <a wire:navigate href="{{ $alamatDaftar(['status' => $kunci]) }}" class="{{ $status === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-trigger="hover" data-placement="bottom" title="{{ $tab[$kunci][2] }}"><i class="fa {{ $tab[$kunci][0] }}" style="color:{{ $tab[$kunci][1] }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $jumlah->get($kunci, 0) }}</b></a>
                @endif
            @endforeach
        </nav>

        <form class="tnt-saring" method="get" action="{{ route('tenant.index') }}" id="tnt-saring">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="cari"><input type="search" name="cari" value="{{ $cari }}" class="tnt-isian" placeholder="Cari nama atau domain" aria-label="Cari nama atau domain" autocomplete="off"></div>
            <select name="kategori" class="tnt-isian" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach($stats as $stat)
                    <option value="{{ $stat->category }}" @selected($kategori === $stat->category)>{{ $stat->category }} ({{ $stat->total }})</option>
                @endforeach
            </select>
            <select name="urut" class="tnt-isian" aria-label="Urutan">
                @foreach(['' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A–Z'] as $kunci => $nama)
                    <option value="{{ $kunci }}" @selected($urut === $kunci)>{{ $nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="tnt-tombol"><i class="fa fa-search" aria-hidden="true"></i> Cari</button>
        </form>

        @if($tenants->isEmpty())
            <div class="tnt-kosong">
                @if($disaring)
                    <p>Tidak ada tenant yang cocok{{ $status === 'semua' ? '' : ' di tab ' . $daftarTab[$status] }}.</p>
                    @if($status !== 'semua')<a wire:navigate href="{{ $alamatDaftar(['status' => 'semua']) }}" class="tnt-tombol"><i class="fa fa-search" aria-hidden="true"></i> Cari di semua tab</a>@endif
                    <a wire:navigate href="{{ route('tenant.index', ['status' => $status]) }}" class="tnt-tombol"><i class="fa fa-times" aria-hidden="true"></i> Hapus saringan</a>
                @else
                    <p>Tidak ada website di tab ini.</p>
                    <a wire:navigate href="{{ route('tenant.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah tenant</a>
                @endif
            </div>
        @else
            <table class="tnt-tabel">
                <thead><tr><th>Website</th><th>Kategori</th><th>Tampilan</th><th>Penyimpanan</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach($tenants as $tenant)
                    @php
                        $opsi = $tenant->options->pluck('value', 'name');
                        $utama = $tenant->id === 1;
                        $tinjau = $tinjauan[$tenant->id] ?? null;
                        $blokir = $terblokir[$tenant->id] ?? null;
                        $parkir = $opsi->get('parked_domain');
                        $kategoriTenant = \Leazycms\Web\Support\SiteCategory::current($opsi->get('category'));
                        $namaTema = $tenant->custom_theme ? preg_replace('/-' . $tenant->id . '$/', '', $tenant->theme ?: (string) $opsi->get('template')) : ($opsi->get('template') ?: $tenant->theme);
                        $batas = (int) $tenant->disk_space * 1048576;
                        $persen = $batas ? round($tenant->pakai / $batas * 100) : 0;
                    @endphp
                    <tr @class(['berciri' => !$utama])>
                        <td>
                            <div class="tnt-nama"><a wire:navigate href="{{ route('tenant.edit', $tenant->id) }}">{{ $tenant->name ?: $tenant->domain }}</a> @if($utama)<span class="tnt-cap">Utama</span>@endif</div>
                            <a href="{{ $protokol . $tenant->domain }}" target="_blank" rel="noopener" class="tnt-alamat">{{ $tenant->domain }}</a>
                            @if($parkir)
                                <div><a href="{{ $protokol . $parkir }}" target="_blank" rel="noopener" class="tnt-alamat">{{ $parkir }}</a>
                                @if(($opsi->get('parked_domain_status') ?: 'verified') !== 'verified')<span class="tnt-cap tnt-cap--suspended">Domain belum terverifikasi</span>@endif</div>
                            @endif
                            @if($tenant->created_at)<div class="tnt-redup"><time class="text-nowrap" datetime="{{ $tenant->created_at->toIso8601String() }}">Dibuat {{ $tenant->created_at->locale('id')->translatedFormat('j M Y, H.i T') }}</time> <span class="text-nowrap">({{ $tenant->created_at->locale('id')->diffForHumans() }})</span></div>@endif
                        </td>
                        <td data-label="Kategori"><div>{{ $kategoriTenant ?: '–' }}</div></td>
                        <td data-label="Tampilan"><div>{{ $namaTema ? Str::headline($namaTema) : '–' }}@if($tenant->custom_theme)<div class="tnt-redup">Salinan khusus</div>@endif</div></td>
                        <td data-label="Penyimpanan">
                            <div class="tnt-ruang">
                                <div>{{ $ukuran($tenant->pakai) }}@if($batas) <span class="tnt-redup">dari {{ $ukuran($batas) }}</span>@endif</div>
                                @if($batas)<div class="tnt-meter"><span class="{{ $persen > 90 ? 'penuh' : ($persen > 75 ? 'hampir' : '') }}" style="width:{{ min(100, $persen) }}%"></span></div>@endif
                                <div class="tnt-redup">{{ number_format($tenant->berkas, 0, ',', '.') }} file{{ $batas ? ', terpakai ' . $persen . '%' : ', tanpa batas' }}</div>
                            </div>
                        </td>
                        <td data-label="Status"><div><span class="tnt-cap tnt-cap--{{ $tenant->status }}">{{ $daftarStatus[$tenant->status] ?? $tenant->status }}</span>@if($tinjau)<div class="mt-1"><span class="tnt-cap tnt-cap--{{ $tinjau['status'] === 'ditolak' ? 'inactive' : 'suspended' }}">{{ $tinjau['status'] === 'ditolak' ? 'Ditolak' : 'Sedang ditinjau' }}</span></div>@endif @if($blokir)<div class="mt-1"><span class="tnt-cap tnt-cap--inactive">Akun admin diblokir</span></div>@if($blokir['alasan'])<div class="tnt-redup" style="max-width:220px;overflow-wrap:anywhere">{{ Str::limit($blokir['alasan'], 120) }}</div>@endif @endif</div></td>
                        <td class="aksi">
                            <div class="tnt-aksi">
                                <a wire:navigate href="{{ route('tenant.edit', $tenant->id) }}" class="tnt-tombol"><i class="fa fa-pencil" aria-hidden="true"></i> Kelola</a>
                                @unless($utama || $blokir)<a href="{{ route('tenant.login', $tenant->id) }}" target="_blank" class="tnt-tombol" title="Buka panel admin website ini tanpa password"><i class="fa fa-sign-in" aria-hidden="true"></i> Masuk</a>@endunless
                                <div class="dropdown">
                                    <button type="button" class="tnt-tombol tnt-tombol--ikon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Aksi lain untuk {{ $tenant->name }}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ $protokol . $tenant->domain }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i> Buka website</a>
                                        @unless($utama)
                                            <a class="dropdown-item" wire:navigate href="{{ route('backup', ['tenant' => $tenant->id]) }}"><i class="fa fa-database" aria-hidden="true"></i> Backup dan pulihkan</a>
                                            <div class="dropdown-divider"></div>
                                            <div class="dropdown-header">Ubah status</div>
                                            @foreach($daftarStatus as $kunci => $nama)
                                                @continue($kunci === $tenant->status)
                                                <button type="button" class="dropdown-item" data-status="{{ $kunci }}" data-nama-status="{{ $nama }}" data-url="{{ route('tenant.status', $tenant->id) }}" data-nama="{{ $tenant->name }}"><i class="fa {{ $tab[$kunci][0] ?? 'fa-circle-o' }}" style="color:{{ $tab[$kunci][1] ?? 'inherit' }}" aria-hidden="true"></i> {{ $nama }}</button>
                                            @endforeach
                                            <div class="dropdown-divider"></div>
                                            <button type="button" class="dropdown-item" data-tinjau="{{ $tinjau ? 0 : 1 }}" data-url="{{ route('tenant.tinjau', $tenant->id) }}" data-nama="{{ $tenant->name }}"><i class="fa {{ $tinjau ? 'fa-check' : 'fa-clock-o' }}" style="color:{{ $tinjau ? '#15803d' : '#b45309' }}" aria-hidden="true"></i> {{ $tinjau ? 'Selesai ditinjau, setujui' : 'Tandai sedang ditinjau' }}</button>
                                            <button type="button" class="dropdown-item" data-blokir="{{ $blokir ? 0 : 1 }}" data-url="{{ route('tenant.blokir', $tenant->id) }}" data-nama="{{ $tenant->name }}"><i class="fa {{ $blokir ? 'fa-unlock' : 'fa-lock' }}" style="color:{{ $blokir ? '#15803d' : '#b42318' }}" aria-hidden="true"></i> {{ $blokir ? 'Buka blokir akun admin' : 'Blokir akun admin' }}</button>
                                            <div class="dropdown-divider"></div>
                                            <button type="button" class="dropdown-item bahaya" data-id="{{ $tenant->id }}" data-hapus="{{ route('tenant.destroy', $tenant->id) }}" data-nama="{{ $tenant->name }}" data-domain="{{ $tenant->domain }}" data-berkas="{{ $tenant->berkas }}"><i class="fa fa-trash-o" aria-hidden="true"></i> Hapus tenant</button>
                                        @endunless
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @unless($utama)
                        <tr class="tnt-ciri"><td colspan="6"><ul aria-label="Status izin {{ $tenant->name }}">
                            @foreach($daftarCiri as $kunci => [$nama, $jelas])
                                @php $nyala = $cekCiri($kunci, $opsi->get($kunci)); @endphp
                                <li class="{{ $nyala ? 'nyala' : 'mati' }}" title="{{ $nyala ? $jelas : $nama . ' tidak aktif' }}"><i class="fa {{ $nyala ? 'fa-check-circle' : 'fa-times' }}" aria-hidden="true"></i>{{ $nama }}<span class="sr-only">: {{ $nyala ? 'aktif' : 'tidak aktif' }}</span></li>
                            @endforeach
                        </ul></td></tr>
                    @endunless
                @endforeach
                </tbody>
            </table>
            @if($tenants->hasPages())
                <div class="tnt-kaki"><span class="tnt-redup">{{ $tenants->firstItem() }}–{{ $tenants->lastItem() }} dari {{ $tenants->total() }}</span>{{ $tenants->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </div>
</div>

<div class="modal fade" id="tnt-hapus" tabindex="-1" role="dialog" aria-labelledby="tnt-hapus-judul" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content tnt">
            <div class="modal-header"><h5 class="modal-title" id="tnt-hapus-judul">Hapus tenant</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p>Semua konten dan <b data-isi="berkas"></b> milik <b data-isi="nama"></b> akan dihapus, termasuk akun, pengaturan, komentar, dan polling. Riwayat pembayaran tetap disimpan.</p>
                <div class="tnt-izin mb-3" role="radiogroup" aria-label="Cara menghapus">
                    <label class="tnt-pilih"><input type="radio" name="cara" value="backup" checked><span><b>Backup dulu, lalu hapus</b><span class="tnt-redup">Tenant masih bisa dikembalikan dari menu Backup.</span></span></label>
                    <label class="tnt-pilih"><input type="radio" name="cara" value="langsung"><span><b>Langsung hapus tanpa backup</b><span class="tnt-redup">Lebih cepat, tetapi tidak bisa dikembalikan.</span></span></label>
                </div>
                <label class="tnt-label" for="tnt-hapus-domain">Ketik <span data-isi="domain"></span> untuk melanjutkan</label>
                <input type="text" id="tnt-hapus-domain" class="tnt-isian" autocomplete="off" autocapitalize="none" spellcheck="false">
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol" style="background:#b42318;border-color:#b42318;color:#fff" disabled>Hapus tenant</button></div>
        </form>
    </div>
</div>

@include('cms::backend.tenants.tools')
@include('cms::backend.tenants.blokir')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var daftar = document.getElementById('tnt-daftar');
    if (!daftar || daftar.dataset.siap) return;
    daftar.dataset.siap = '1';
    var token = '{{ csrf_token() }}';
    var saring = document.getElementById('tnt-saring');

    function muat(alamat) {
        if (window.Livewire && window.Livewire.navigate) window.Livewire.navigate(alamat); else window.location.href = alamat;
    }
    saring.addEventListener('submit', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var isi = new URLSearchParams();
        new FormData(saring).forEach(function (nilai, nama) { if (String(nilai).trim()) isi.set(nama, String(nilai).trim()); });
        muat(saring.action + (isi.toString() ? '?' + isi : ''));
    });
    saring.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { saring.requestSubmit(); }); });

    function kirim(url, metode, data) {
        return $.ajax({ url: url, type: 'POST', headers: { Accept: 'application/json' }, data: $.extend({ _token: token, _method: metode }, data || {}) });
    }
    function gagal(xhr, cadangan) {
        notif((xhr.responseJSON && xhr.responseJSON.message) || cadangan, 'danger');
    }

    daftar.querySelectorAll('[data-status]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var d = tombol.dataset;
            konfirmasi({
                title: 'Ubah status menjadi ' + d.namaStatus + '?',
                text: d.nama + (d.status === 'active' ? ' akan bisa dibuka lagi.' : ' tidak akan bisa dibuka pengunjung.'),
                type: 'warning', showCancelButton: true, confirmButtonText: 'Ubah status', cancelButtonText: 'Batal'
            }, function (ya) {
                if (!ya) return;
                kirim(d.url, 'PATCH', { status: d.status }).done(function (r) {
                    notif(r.message, 'success');
                    muat(window.location.href);
                }).fail(function (xhr) { gagal(xhr, 'Status belum berubah. Coba lagi.'); });
            });
        });
    });

    daftar.querySelectorAll('[data-tinjau]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var d = tombol.dataset, nyala = d.tinjau === '1';
            konfirmasi({
                title: nyala ? 'Tinjau website ini?' : 'Setujui website ini?',
                text: d.nama + (nyala ? ' tidak bisa dibuka pengunjung dan panelnya dibatasi sampai Anda menyetujuinya.' : ' bisa dibuka pengunjung dan panelnya terbuka kembali.'),
                type: 'warning', showCancelButton: true, confirmButtonText: nyala ? 'Mulai tinjau' : 'Setujui', cancelButtonText: 'Batal'
            }, function (ya) {
                if (!ya) return;
                kirim(d.url, 'PATCH', { ditinjau: d.tinjau }).done(function (r) {
                    notif($('<i>').text(r.message).html(), 'success');
                    muat(window.location.href);
                }).fail(function (xhr) { gagal(xhr, 'Belum berubah. Coba lagi.'); });
            });
        });
    });

    daftar.addEventListener('blokir:selesai', function () { muat(window.location.href); });

    var modal = document.getElementById('tnt-hapus');
    var isian = document.getElementById('tnt-hapus-domain');
    var hapus = modal.querySelector('[type=submit]');
    var sasaran = null;
    daftar.querySelectorAll('[data-hapus]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            sasaran = tombol.dataset;
            modal.querySelector('[data-isi=nama]').textContent = sasaran.nama;
            modal.querySelector('[data-isi=domain]').textContent = sasaran.domain;
            modal.querySelector('[data-isi=berkas]').textContent = sasaran.berkas + ' file';
            isian.value = '';
            modal.querySelector('[value=backup]').checked = true;
            hapus.disabled = true;
            $(modal).modal('show');
        });
    });
    $(modal).on('shown.bs.modal', function () { isian.focus(); });
    isian.addEventListener('input', function () { hapus.disabled = !sasaran || isian.value.trim().toLowerCase() !== sasaran.domain.toLowerCase(); });
    modal.querySelector('form').addEventListener('submit', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (hapus.disabled) return;
        hapus.disabled = true;
        hapus.textContent = 'Menghapus…';
        var d = sasaran, batal = false, langsung = modal.querySelector('[name=cara]:checked').value === 'langsung';
        var kunci = function (ya) { modal.querySelectorAll('.modal-body input').forEach(function (i) { i.disabled = ya; }); };
        var siap = function () { hapus.textContent = 'Hapus tenant'; hapus.disabled = false; kunci(false); };
        kunci(true);
        var lanjut = function () {
            hapus.textContent = 'Menghapus…';
            kirim(d.hapus, 'DELETE', langsung ? { tanpa_backup: 1 } : {}).done(function (r) {
                $(modal).one('hidden.bs.modal', function () { muat(window.location.href); }).modal('hide');
                notif(r.success, 'success');
            }).fail(function (xhr) {
                gagal(xhr, 'Tenant belum terhapus. Coba lagi.');
                siap();
            });
        };
        if (langsung) return lanjut();
        hapus.textContent = 'Membuat backup…';
        // Menutup dialog selama backup berarti tidak jadi menghapus
        $(modal).off('hide.bs.modal.batal').one('hide.bs.modal.batal', function () { batal = true; siap(); });
        var dijawab = false, terlihat = false, putus = 0;
        kirim('{{ route('backup.jalankan') }}', 'POST', { tenant: d.id, untuk: 'hapus' }).done(function () { dijawab = true; }).fail(function (xhr) {
            // Jawaban bisa terputus walaupun backupnya berjalan, jadi hanya penolakan yang menghentikan
            if (!xhr.responseJSON) { dijawab = true; return; }
            batal = true;
            gagal(xhr);
            siap();
        });
        var pantau = function () {
            if (batal || !document.body.contains(modal)) return;
            $.getJSON('{{ route('backup.keadaan') }}').done(function (k) {
                if (batal) return;
                putus = 0;
                if (k.status === 'berjalan') {
                    terlihat = true;
                    hapus.textContent = 'Membuat backup ' + k.persen + '%';
                } else if (terlihat || dijawab) {
                    if (k.status === 'selesai') return lanjut();
                    notif('Tenant tidak dihapus karena backupnya gagal. ' + (k.pesan || ''), 'danger');
                    return siap();
                }
                setTimeout(pantau, 1500);
            }).fail(function () {
                if (++putus < 20) return setTimeout(pantau, 3000);
                notif('Tenant tidak dihapus karena server tidak menjawab.', 'danger');
                siap();
            });
        };
        setTimeout(pantau, 1000);
    });
});
</script>
@endpush
@endsection
