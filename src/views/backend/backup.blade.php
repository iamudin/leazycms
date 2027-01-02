@extends('cms::backend.layout.app', ['title' => 'Backup'])
@include('cms::backend.tenants.style')
@push('styles')
<style>
    .bkp-kabar { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 13px 16px; border: 1px solid #f0d9a8; border-radius: 10px; background: #fff8e8; color: #5f3b00; }
    .bkp-kabar.gawat { border-color: #f3c4bf; background: #fdf1f0; color: #8c1d15; }
    .bkp-kabar--baik { border-color: #b7dfc4; background: #effaf2; color: #14532d; }
    .bkp-kabar p { margin: 0; flex: 1 1 220px; }
    .bkp-dua { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr)); gap: 20px; margin-top: 20px; align-items: start; }
    .bkp-isi { padding: 20px; }
    .bkp-isi > h2.tnt-kartu { font-size: 17px; font-weight: 700; margin: 0 0 16px; padding: 0; border: 0; }
    .bkp-kabar > i { font-size: 19px; }
    .bkp-perintah { display: block; padding: 11px 13px; border-radius: 8px; background: #0f172a; color: #e2e8f0; font-size: 12.5px; overflow-wrap: anywhere; user-select: all; }
    .bkp-kunci { display: block; margin: 12px 0; padding: 13px; border: 1px dashed #94a3b8; border-radius: 8px; color: #0f172a; font-size: 16px; font-weight: 700; overflow-wrap: anywhere; user-select: all; }
    @media (min-width: 768px) { #bkp .tnt-tabel th, #bkp .tnt-tabel td { padding-left: 10px; padding-right: 10px; } #bkp .tnt-tabel th:first-child, #bkp .tnt-tabel td:first-child { padding-left: 20px; } }
    .bkp-daftar { margin: 0; padding-left: 18px; } .bkp-daftar li { margin-bottom: 8px; }
</style>
@endpush
@section('content')
@php
    $berjalan = $keadaan['status'] === 'berjalan';
    $ukuran = fn ($b) => $b >= 1073741824 ? number_format($b / 1073741824, 1, ',', '.') . ' GB' : ($b >= 104858 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : ceil($b / 1024) . ' KB');
@endphp
<div class="tnt" id="bkp" data-berjalan="{{ $berjalan ? 1 : 0 }}">
    <div class="tnt-atas">
        <div class="tnt-kepala tnt-kepala--backup"><i class="fa fa-database" aria-hidden="true"></i><div>
            <h1>{{ $tenant ? 'Backup ' . $tenant->name : 'Backup' }}</h1>
            @if($tenant)<div class="tnt-redup">{{ $tenant->domain }}</div>@endif
            <span class="tnt-redup">{{ $terakhir ? 'Terakhir ' . $terakhir->locale('id')->diffForHumans() : 'Belum pernah dibuat' }}</span>
        </div></div>
        <div class="tnt-aksi">
            @if($tenant)<a wire:navigate href="{{ \Leazycms\Web\Http\Controllers\TenantController::alamatTab($tenant) }}" class="tnt-tombol"><i class="fa fa-arrow-left" aria-hidden="true"></i> Daftar tenant</a>@endif
            <button type="button" class="tnt-tombol tnt-tombol--utama" id="bkp-mulai" @disabled($berjalan)><i class="fa fa-database" aria-hidden="true"></i> {{ $tenant ? 'Backup tenant ini' : 'Buat backup sekarang' }}</button>
        </div>
    </div>

    <div class="tnt-kotak bkp-isi mb-3" id="bkp-proses" @if(!$berjalan) hidden @endif role="status">
        <b id="bkp-tahap">{{ $keadaan['tahap'] ?? '' }}</b>
        <div class="tnt-meter"><span id="bkp-bar" style="width:{{ $keadaan['persen'] ?? 0 }}%"></span></div>
        <span class="tnt-redup">Halaman ini boleh ditinggalkan, prosesnya tetap berjalan.</span>
    </div>

    @if($keadaan['status'] === 'gagal')
        <div class="bkp-kabar gawat"><i class="fa fa-exclamation-circle" aria-hidden="true"></i><p><b>{{ ($keadaan['proses'] ?? '') === 'pulih' ? 'Pemulihan gagal.' : 'Backup terakhir gagal.' }}</b> {{ $keadaan['pesan'] ?? '' }}</p></div>
    @endif
    @if($keadaan['status'] === 'selesai' && ($keadaan['proses'] ?? '') === 'pulih')
        <div class="bkp-kabar bkp-kabar--baik"><i class="fa fa-check-circle" aria-hidden="true"></i><p><b>{{ $keadaan['sasaran'] ?? 'Website' }} {{ !empty($keadaan['dari']) ? 'sekarang berisi ' . $keadaan['dari'] . ', dipasang' : 'sudah dipulihkan' }} {{ \Carbon\Carbon::createFromTimestamp($keadaan['selesai'])->locale('id')->diffForHumans() }}.</b> {{ implode(' ', $keadaan['catatan'] ?? []) }} @if($keadaan['pengaman'] ?? true)Keadaan sebelumnya ada di daftar dengan tanda "Sebelum pemulihan".@endif</p></div>
    @endif
    @if(!$tenant && $terlambat && $terakhir)
        <div class="bkp-kabar gawat"><i class="fa fa-exclamation-circle" aria-hidden="true"></i><p><b>Sudah lebih dari 2 hari tanpa backup.</b> {{ $atur['otomatis'] ? 'Backup otomatis aktif tetapi tidak berjalan. Periksa cron di bawah.' : 'Aktifkan backup otomatis atau buat sekarang.' }}</p></div>
    @endif
    @if(!$tenant && $berkas && !$atur['kunci_disimpan'])
        <div class="bkp-kabar"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i><p><b>Kunci backup belum disimpan.</b> Tanpa kunci ini, backup tidak bisa dibuka jika server rusak.</p><a href="#bkp-kunci" class="tnt-tombol" data-no-spa>Lihat kunci</a></div>
    @endif
    @if(!$tenant && !$drive)
        <div class="bkp-kabar"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i><p><b>Backup hanya ada di server ini.</b> Hubungkan Google Drive agar ada salinan di luar server.</p><a href="#bkp-drive" class="tnt-tombol" data-no-spa>Atur Google Drive</a></div>
    @endif

    <div class="tnt-kotak">
        <h2 class="tnt-kartu"><i class="fa fa-archive" style="background:#dff4ef;color:#0f766e" aria-hidden="true"></i>Daftar backup</h2>
        @if($berkas)
            <table class="tnt-tabel">
                <thead><tr><th>Dibuat</th><th>Isi</th><th>Ukuran</th><th>Hasil</th><th>Google Drive</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach($berkas as $b)
                    <tr>
                        <td><div class="tnt-nama">{{ $b['waktu']->locale('id')->translatedFormat('j F Y, H:i') }}</div><span class="tnt-redup">{{ ['otomatis' => 'Otomatis', 'manual' => 'Manual', 'pengaman' => 'Sebelum pemulihan', 'hapus' => 'Sebelum dihapus', 'mandiri' => 'Dibuat tenant', 'pindah' => 'Untuk pindah'][$b['jenis'] ?? ''] ?? '' }}@if(config('modules.multisite_enabled')){{ $b['jenis'] ? ', ' : '' }}{{ $b['domain'] ?? 'semua website' }}@endif</span></td>
                        <td data-label="Isi"><div>@isset($b['media']){{ number_format($b['baris'], 0, ',', '.') }} data, {{ number_format($b['media'], 0, ',', '.') }} media @else &ndash; @endisset</div></td>
                        <td data-label="Ukuran"><div>{{ $ukuran($b['ukuran']) }}@if(($b['bertahap'] ?? null) === false)<div class="tnt-redup">Satu file lengkap</div>@elseif(!empty($b['media_baru']))<div class="tnt-redup">{{ number_format($b['media_baru'], 0, ',', '.') }} media baru</div>@endif</div></td>
                        <td data-label="Hasil"><div>
                            @if($b['lengkap'] === null)<span class="tnt-redup">Tidak tercatat</span>
                            @else<span class="tnt-cap tnt-cap--{{ $b['lengkap'] ? 'active' : 'suspended' }}">{{ $b['lengkap'] ? 'Lengkap' : 'Ada yang terlewat' }}</span>@endif
                            @foreach($b['catatan'] as $c)<div class="tnt-redup mt-1">{{ $c }}</div>@endforeach
                        </div></td>
                        <td data-label="Google Drive"><div>@if($b['drive'] === true)<span class="tnt-cap tnt-cap--active">Terkirim</span>@elseif($b['drive'] === false)<span class="tnt-cap tnt-cap--inactive">Gagal terkirim</span>@else<span class="tnt-redup">Tidak dikirim</span>@endif</div></td>
                        <td class="aksi"><div class="tnt-aksi">
                            @if(!empty($b['kunci_sendiri']))<button type="button" class="tnt-tombol tnt-tombol--ikon" data-kunci="{{ $b['nama'] }}" aria-label="Lihat kunci file {{ $b['waktu']->format('d-m-Y H:i') }}" title="Lihat kunci file ini"><i class="fa fa-key" aria-hidden="true"></i></button>@endif
                            <button type="button" class="tnt-tombol" data-pulih="{{ $b['nama'] }}" data-waktu="{{ $b['waktu']->locale('id')->translatedFormat('j F Y, H:i') }}" @disabled($berjalan)>Pulihkan</button>
                            <a class="tnt-tombol tnt-tombol--ikon" href="{{ route('backup.unduh', $b['nama']) }}" data-no-spa download @if($b['bertahap'] ?? false) data-tanpa-media="1" @endif aria-label="Unduh backup {{ $b['waktu']->format('d-m-Y H:i') }}" title="Unduh"><i class="fa fa-download" aria-hidden="true"></i></a>
                            <button type="button" class="tnt-tombol tnt-tombol--ikon" data-hapus="{{ route('backup.hapus', $b['nama']) }}" aria-label="Hapus backup {{ $b['waktu']->format('d-m-Y H:i') }}"><i class="fa fa-trash" aria-hidden="true"></i></button>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="tnt-kosong"><p>@if($tenant)Belum ada backup untuk {{ $tenant->domain }}.@else Belum ada backup. Satu backup berisi seluruh database, media, dan template{{ config('modules.multisite_enabled') ? ' dari semua tenant' : '' }}.@endif</p></div>
        @endif
        <div class="tnt-kaki">
            @if($ukuranMedia)<span class="tnt-redup w-100">Media disimpan sekali dan dipakai bersama oleh semua backup, sekarang {{ $ukuran($ukuranMedia) }}.</span>@endif
            <span class="tnt-redup" id="bkp-unggah-info">{{ $tenant ? 'Punya file backup yang pernah diunduh? Unggah agar bisa dipulihkan.' : 'Punya file backup dari server lain? Unggah agar bisa dipulihkan di sini.' }}</span>
            <label class="tnt-tombol mb-0" for="bkp-file" id="bkp-unggah"><i class="fa fa-upload" aria-hidden="true"></i> Unggah backup</label>
            <input type="file" id="bkp-file" accept=".zip" class="sr-only initialized-gmedia">
        </div>
    </div>

    <div class="modal fade" id="bkp-buat" tabindex="-1" role="dialog" aria-labelledby="bkp-buat-judul">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="bkp-buat-isi">
                <div class="modal-header"><h5 class="modal-title" id="bkp-buat-judul">{{ $tenant ? 'Backup tenant ini?' : 'Buat backup sekarang?' }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <p>{{ $tenant ? 'Berisi data dan media ' . $tenant->domain . '.' : 'Berisi seluruh database dan media' . (config('modules.multisite_enabled') ? ' dari semua website' : '') . '.' }} Website tetap berjalan selama proses.</p>
                    <div class="tnt-izin" role="radiogroup" aria-label="Cara menyimpan media">
                        <label class="tnt-pilih"><input type="radio" name="satu_file" value="0" checked><span><b>Bertahap</b><span class="tnt-redup">Hanya media baru yang disalin. Lebih cepat, hemat ruang, dan bisa dilanjutkan bila terputus.</span></span></label>
                        <label class="tnt-pilih"><input type="radio" name="satu_file" value="1"><span><b>Satu file lengkap</b><span class="tnt-redup">Semua media masuk ke satu file, untuk diunduh atau pindah server.</span></span></label>
                        @if($tenant)<label class="tnt-pilih"><input type="radio" name="satu_file" value="pindah"><span><b>Untuk pindah ke website sendiri</b><span class="tnt-redup">Data, media, dan templatenya masuk ke satu file dengan kunci sendiri, untuk dipasang di CMS yang terpisah. Data langganan dan pengaturan server tidak ikut.</span></span></label>@endif
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol tnt-tombol--utama">Buat backup</button></div>
            </form>
        </div>
    </div>

    @if(collect($berkas)->contains(fn ($b) => !empty($b['kunci_sendiri'])))
    <div class="modal fade" id="bkp-kunci-file" tabindex="-1" role="dialog" aria-labelledby="bkp-kunci-judul">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="bkp-kunci-isi" autocomplete="off">
                <div class="modal-header"><h5 class="modal-title" id="bkp-kunci-judul">Kunci file ini</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <p>Kunci ini hanya membuka file tersebut, jadi boleh diberikan ke pemilik website bersama filenya. Kirim lewat jalur yang berbeda.</p>
                    <div class="tnt-kolom mb-0" id="bkp-kunci-tanya"><label for="bkp-sandi3">Password akun Anda</label><input class="tnt-isian" id="bkp-sandi3" type="password" autocomplete="current-password" required></div>
                    <code class="bkp-kunci" id="bkp-kunci-teks" hidden></code>
                </div>
                <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Tutup</button><button type="submit" class="tnt-tombol tnt-tombol--utama" id="bkp-kunci-lihat">Tampilkan</button></div>
            </form>
        </div>
    </div>
    @endif

    <div class="modal fade" id="bkp-modal" tabindex="-1" role="dialog" aria-labelledby="bkp-judul">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="bkp-pulih" autocomplete="off">
                <div class="modal-header"><h5 class="modal-title" id="bkp-judul">Pulihkan backup</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <p class="tnt-redup" id="bkp-memuat" role="status">Memeriksa backup…</p>
                    <div class="tnt-kolom" id="bkp-minta-kunci" hidden>
                        <label for="bkp-kunci-lain">Kunci backup</label>
                        <div class="tnt-gabung"><input class="tnt-isian" id="bkp-kunci-lain" type="text" autocapitalize="characters" spellcheck="false"><button type="button" class="tnt-tombol" id="bkp-coba">Buka</button></div>
                        <p class="tnt-redup">File ini dikunci dengan kunci lain, biasanya karena dibuat di server lain.</p>
                    </div>
                    <div id="bkp-rincian" hidden>
                        <div class="tnt-kolom" id="bkp-sasaran" hidden><label for="bkp-tenant">Yang dipulihkan</label><select class="tnt-isian" id="bkp-tenant"></select></div>
                        <div id="bkp-isian">
                        <p id="bkp-ringkas"></p>
                        <ul class="bkp-daftar" id="bkp-ingat"></ul>
                        <div class="tnt-izin mb-3">
                            <label class="tnt-pilih" id="bkp-media"><input type="checkbox" name="media" value="1" checked><span><b>Pulihkan media</b><span class="tnt-redup">Gambar dan file yang hilang atau berubah.</span></span></label>
                            <label class="tnt-pilih" id="bkp-kode"><input type="checkbox" name="kode" value="1"><span><b id="bkp-kode-nama">Pulihkan template dan plugin</b><span class="tnt-redup" id="bkp-kode-ket">Perubahan template setelah backup akan ditimpa.</span></span></label>
                        </div>
                        <p id="bkp-akibat"></p>
                        <div class="tnt-kolom"><label for="bkp-domain" id="bkp-ketik"></label><input class="tnt-isian" id="bkp-domain" name="domain" type="text" autocapitalize="none" spellcheck="false" required></div>
                        <div class="tnt-kolom mb-0"><label for="bkp-sandi2">Password akun Anda</label><input class="tnt-isian" id="bkp-sandi2" name="password" type="password" autocomplete="current-password" required></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol tnt-tombol--utama" id="bkp-lanjut" disabled>Pulihkan</button></div>
            </form>
        </div>
    </div>

    @if($tenant)
        <p class="tnt-redup mt-3">Lima backup terbaru per tenant disimpan di server, ditambah tiga yang dibuat tenant sendiri. Tidak dikirim ke Google Drive. Pengaturan, kunci, dan jadwal otomatis ada di <a wire:navigate href="{{ route('backup') }}">halaman Backup</a>.</p>
    @else
    <div class="bkp-dua">
        <form class="tnt-kotak bkp-isi" id="bkp-atur" autocomplete="off">
            <h2 class="tnt-kartu"><i class="fa fa-clock-o" style="background:#eaf1fe;color:#2563eb" aria-hidden="true"></i>Backup otomatis</h2>
            <div class="tnt-izin mb-3">
                <label class="tnt-pilih"><input type="checkbox" name="otomatis" value="1" @checked($atur['otomatis'])><span><b>Buat backup setiap hari</b><span class="tnt-redup">Butuh satu baris cron di server, lihat di bawah.</span></span></label>
            </div>
            <div class="tnt-dua">
                <div class="tnt-kolom"><label for="bkp-jam">Mulai pukul</label><input class="tnt-isian" id="bkp-jam" type="time" name="jam" value="{{ min($atur['jam'], $jamTerakhir) }}" max="{{ $jamTerakhir }}" required><p class="tnt-redup">Diperiksa tiap 30 menit, paling lambat {{ $jamTerakhir }}. Zona waktu {{ config('app.timezone') }}, sekarang {{ now()->format('H:i') }}.</p></div>
                <div class="tnt-kolom"><label for="bkp-harian">Simpan backup harian</label><select class="tnt-isian" id="bkp-harian" name="harian">@foreach([3, 7, 14] as $h)<option value="{{ $h }}" @selected($atur['harian'] == $h)>{{ $h }} hari</option>@endforeach</select><p class="tnt-redup">Ditambah 4 mingguan dan 3 bulanan.</p></div>
            </div>
            <div class="tnt-izin mb-3">
                <label class="tnt-pilih"><input type="checkbox" name="kode" value="1" @checked($atur['kode'])><span><b>Sertakan template dan plugin</b><span class="tnt-redup">Termasuk kode khusus di folder app, routes, config, dan database.</span></span></label>
                <label class="tnt-pilih"><input type="checkbox" name="drive" value="1" @checked($atur['drive'])><span><b>Kirim ke Google Drive</b><span class="tnt-redup">{{ $drive ? 'Sudah terhubung.' : 'Belum terhubung, jadi belum ada yang dikirim.' }}</span></span></label>
            </div>
            <div class="tnt-kolom">
                <span class="tnt-label">Baris cron</span>
                <code class="bkp-perintah">{{ $cron }}</code>
                <p class="tnt-redup">{{ isset($keadaan['cron']) ? 'Cron terakhir terlihat ' . \Carbon\Carbon::createFromTimestamp($keadaan['cron'])->locale('id')->diffForHumans() . '.' : 'Cron belum pernah terlihat berjalan.' }} Tidak perlu dipasang jika server sudah menjalankan <code>schedule:run</code>.</p>
            </div>
            <button type="submit" class="tnt-tombol tnt-tombol--utama">Simpan</button>
        </form>

        <div>
            <div class="tnt-kotak bkp-isi mb-3" id="bkp-drive">
                <h2 class="tnt-kartu"><i class="fab fa-google-drive" style="background:#e7f6ec;color:#15803d" aria-hidden="true"></i>Google Drive <span class="tnt-cap tnt-cap--{{ $drive ? 'active' : 'inactive' }}">{{ $drive ? 'Terhubung' : 'Belum terhubung' }}</span></h2>
                <form id="bkp-drive-isi" autocomplete="off">
                    <div class="tnt-kolom"><label for="bkp-drive-id">Client ID</label><input class="tnt-isian" id="bkp-drive-id" name="client_id" type="text" value="{{ $driveAtur['id'] }}" placeholder="xxxx.apps.googleusercontent.com" autocapitalize="none" spellcheck="false"></div>
                    <div class="tnt-kolom"><label for="bkp-drive-rahasia">Client Secret</label><input class="tnt-isian" id="bkp-drive-rahasia" name="client_secret" type="password" autocomplete="new-password" placeholder="{{ $driveAtur['rahasia'] ? 'Sudah tersimpan, isi hanya bila diganti' : '' }}"></div>
                    <div class="tnt-kolom"><label for="bkp-drive-folder">Folder ID (opsional)</label><input class="tnt-isian" id="bkp-drive-folder" name="folder" type="text" value="{{ $driveAtur['folder'] }}" autocapitalize="none" spellcheck="false"><p class="tnt-redup">Kosongkan agar folder <b>{{ $namaFolder }}</b> dibuat otomatis saat backup pertama dikirim. Foldernya boleh diganti nama atau dipindahkan.</p></div>
                    <div class="tnt-kolom"><span class="tnt-label">Authorized redirect URI</span><code class="bkp-perintah">{{ route('setting.gdrive.callback') }}</code><p class="tnt-redup">Daftarkan alamat ini di Google Cloud Console, pada Client ID yang sama.</p></div>
                    <div class="tnt-aksi">
                        <button type="submit" class="tnt-tombol{{ $driveAtur['rahasia'] ? '' : ' tnt-tombol--utama' }}">Simpan</button>
                        @if($drive)<button type="submit" class="tnt-tombol" form="bkp-drive-putus">Putuskan</button>
                        @elseif($driveAtur['id'] && $driveAtur['rahasia'])<a href="{{ route('setting.gdrive.auth') }}" class="tnt-tombol tnt-tombol--utama" data-no-spa><i class="fab fa-google-drive" aria-hidden="true"></i> Hubungkan</a>@endif
                    </div>
                </form>
                @if($drive)<form id="bkp-drive-putus" method="post" action="{{ route('setting.gdrive.disconnect') }}">@csrf</form>@endif
            </div>
            <div class="tnt-kotak bkp-isi mb-3" id="bkp-kunci">
                <h2 class="tnt-kartu"><i class="fa fa-key" style="background:#fdf0d5;color:#b45309" aria-hidden="true"></i>Kunci backup</h2>
                <p>Semua backup terkunci. Simpan kunci ini di luar server, misalnya di pengelola kata sandi.</p>
                <form id="bkp-lihat">
                    <div class="tnt-kolom"><label for="bkp-sandi">Password akun Anda</label><div class="tnt-gabung"><input class="tnt-isian" id="bkp-sandi" type="password" autocomplete="current-password" required><button class="tnt-tombol">Tampilkan</button></div></div>
                </form>
                <div id="bkp-hasil" hidden>
                    <code class="bkp-kunci" id="bkp-teks"></code>
                    <button type="button" class="tnt-tombol" id="bkp-disimpan">Sudah saya simpan</button>
                </div>
            </div>
            <div class="tnt-kotak bkp-isi">
                <h2 class="tnt-kartu"><i class="fa fa-life-ring" style="background:#f2ecfe;color:#7c3aed" aria-hidden="true"></i>Memulihkan</h2>
                <ul class="bkp-daftar">
                    <li>Simpan juga file <code>.env</code> secara terpisah. File itu sengaja tidak ikut di backup, tetapi dibutuhkan untuk membuka media yang dienkripsi.</li>
                    <li>Pindah server: buat backup <b>Satu file lengkap</b>, pasang CMS di server baru, unggah filenya di halaman ini, lalu tekan Pulihkan dan masukkan kuncinya.</li>
                    @if(config('modules.multisite_enabled'))
                        <li>Memindahkan satu tenant ke CMS yang terpisah: di menu Tenant, buka backup tenant itu, buat backup <b>Untuk pindah ke website sendiri</b>, lalu unggah file itu di menu Backup CMS tujuan dan tekan Pulihkan.</li>
                    @else
                        <li>Menerima satu tenant dari CMS multisite: di sana buat backup <b>Untuk pindah ke website sendiri</b>, unggah filenya di halaman ini, lalu tekan Pulihkan dan masukkan kunci file itu. Isi website ini diganti dengan isi tenant tersebut.</li>
                    @endif
                    <li>File juga bisa dibuka sendiri dengan 7-Zip atau Keka memakai kunci di atas. Isinya <code>database.sql</code> dan <code>kode.zip</code>, ditambah <code>media</code> pada satu file lengkap.</li>
                    <li>Kode khusus di folder app, routes, dan config tidak ditimpa otomatis. Ambil dari <code>kode.zip</code> bila perlu.</li>
                </ul>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.getElementById('bkp');
    if (!akar || akar.dataset.siap) return;
    akar.dataset.siap = '1';
    var el = function (id) { return document.getElementById(id); };
    var kirim = function (url, isi, cara) {
        return $.ajax({ url: url, method: cara || 'POST', data: isi || {}, headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' } });
    };
    var pesan = function (x) { return (x.responseJSON && x.responseJSON.message) || 'Server tidak menjawab. Coba lagi.'; };
    var muat = function () { window.Livewire && Livewire.navigate ? Livewire.navigate(location.pathname + location.search) : location.reload(); };

    // Sebagian server baru menjawab setelah backup selesai, jadi kemajuan dipantau tanpa menunggu jawabannya
    var gagal = 0, terlihat = akar.dataset.berjalan === '1', dijawab = terlihat;
    var pantau = function () {
        // Berhenti sendiri bila pengguna sudah pindah halaman
        if (!document.body.contains(akar)) return;
        $.getJSON('{{ route('backup.keadaan') }}').done(function (k) {
            gagal = 0;
            if (k.status === 'berjalan') {
                terlihat = true;
                el('bkp-tahap').textContent = k.tahap;
                el('bkp-bar').style.width = k.persen + '%';
                return setTimeout(pantau, 1500);
            }
            if (!document.body.contains(akar)) return;
            if (!terlihat && !dijawab) return setTimeout(pantau, 1000);
            var apa = k.proses === 'pulih' ? 'Pemulihan' : 'Backup';
            k.status === 'selesai' ? notif(apa + ' selesai.', 'success') : notif(apa + ' gagal. ' + (k.pesan || ''), 'danger');
            setTimeout(muat, 900);
        }).fail(function (x) {
            // Akun ini tidak ada di dalam backup, atau sesinya berakhir
            if (x.status === 401 || x.status === 419 || (x.status === 200 && terlihat)) return location.reload();
            if (++gagal < 20) setTimeout(pantau, 4000);
        });
    };
    if (akar.dataset.berjalan === '1') pantau();

    var mulai = function (url, isi) {
        el('bkp-tahap').textContent = 'Menyiapkan';
        el('bkp-bar').style.width = '0%';
        el('bkp-proses').hidden = false;
        kirim(url, isi).always(function () { dijawab = true; }).fail(function (x) {
            if (terlihat) return;
            terlihat = true;
            notif(pesan(x), 'danger');
        });
        setTimeout(pantau, 1000);
    };

    el('bkp-buat-isi').addEventListener('submit', function (e) {
        e.preventDefault();
        if (el('bkp-mulai').disabled) return;
        el('bkp-mulai').disabled = true;
        $('#bkp-buat').modal('hide');
        var cara = this.querySelector(':checked').value;
        mulai('{{ route('backup.jalankan') }}', { tenant: tetap, satu_file: cara === '0' ? 0 : 1, untuk: cara === 'pindah' ? 'pindah' : '' });
    });
    if (el('bkp-drive-isi')) el('bkp-drive-isi').addEventListener('submit', function (e) {
        e.preventDefault();
        kirim('{{ route('backup.drive') }}', $(this).serialize()).done(function (r) { notif(r.message, 'success'); setTimeout(muat, 700); }).fail(function (x) { notif(pesan(x), 'danger'); });
    });
    if (el('bkp-drive-putus')) el('bkp-drive-putus').addEventListener('submit', function (e) {
        var form = this;
        e.preventDefault();
        konfirmasi({ title: 'Putuskan Google Drive?', text: 'Backup berikutnya hanya tersimpan di server. Yang sudah ada di Drive tidak dihapus.', type: 'warning', showCancelButton: true, confirmButtonText: 'Putuskan', cancelButtonText: 'Batal' }, function (ya) { if (ya) HTMLFormElement.prototype.submit.call(form); });
    });
    akar.querySelectorAll('[data-tanpa-media]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            konfirmasi({ title: 'File ini tanpa media', text: 'Isinya database dan template. Medianya tersimpan terpisah di server. Untuk salinan yang bisa dipindah, buat backup "Satu file lengkap".', type: 'info', showCancelButton: true, confirmButtonText: 'Tetap unduh', cancelButtonText: 'Batal' }, function (ya) { if (ya) location.href = a.href; });
        });
    });

    // Pulihkan: periksa dulu isinya, baru boleh dilanjutkan
    var berkas = '', kunci = '', domain = '', tenant = '', tetap = '{{ $tenant?->id }}';
    var periksa = function () {
        el('bkp-memuat').hidden = false;
        el('bkp-memuat').textContent = 'Memeriksa backup…';
        if (!tenant || tetap) el('bkp-rincian').hidden = true;
        el('bkp-lanjut').disabled = true;
        kirim('{{ route('backup.periksa') }}', { nama: berkas, kunci: kunci, tenant: tenant }).done(function (r) {
            el('bkp-memuat').hidden = !r.henti;
            el('bkp-memuat').textContent = r.henti || '';
            el('bkp-minta-kunci').hidden = true;
            var pilih = el('bkp-tenant');
            el('bkp-sasaran').hidden = !!tetap || r.khusus || !r.pilihan.length;
            if (pilih.dataset.untuk !== berkas) {
                pilih.dataset.untuk = berkas;
                pilih.innerHTML = '';
                [{ id: '', domain: 'Semua website' }].concat(r.pilihan).forEach(function (t) { pilih.add(new Option(t.name ? t.name + ' (' + t.domain + ')' : t.domain, t.id)); });
            }
            el('bkp-isian').hidden = !!r.henti;
            // Pilihan tetap terlihat walaupun tenant ini tidak bisa dipulihkan
            el('bkp-rincian').hidden = !!r.henti && el('bkp-sasaran').hidden;
            if (r.henti) return;
            domain = r.domain;
            var angka = function (n) { return Number(n).toLocaleString('id-ID'); };
            el('bkp-ringkas').textContent = r.data === null ? 'Hanya data ' + r.domain + ' yang diambil dari backup penuh ini.' : 'Berisi ' + angka(r.data) + ' data dan ' + angka(r.media) + ' media dari ' + r.host + '.';
            el('bkp-ketik').textContent = 'Ketik ' + r.domain;
            el('bkp-media').hidden = r.pindahan;
            el('bkp-kode-nama').textContent = r.pindahan ? 'Timpa template ' + r.tema : (r.tenant ? 'Pulihkan template khusus tenant ini' : 'Pulihkan template dan plugin');
            el('bkp-kode-ket').textContent = r.pindahan ? 'Template ini sudah ada di sini. Tanpa dicentang, yang sudah ada dipakai.' : 'Perubahan template setelah backup akan ditimpa.';
            el('bkp-lanjut').textContent = r.pindahan ? 'Ganti isi website' : 'Pulihkan';
            if (r.pindahan) el('bkp-judul').textContent = 'Jadikan ' + r.host + ' isi website ini';
            el('bkp-akibat').textContent = r.pindahan
                ? 'Website ini akan berisi data ' + r.host + ', dan alamat lamanya di dalam artikel diganti menjadi ' + r.domain + '. Admin dan pengguna website itu masuk dengan username dan password mereka. Akun Anda tetap bisa dipakai. Keadaan sekarang disimpan dulu, dan dikembalikan otomatis bila gagal. Website masuk mode perbaikan sebentar.'
                : r.tenant
                ? 'Data ' + r.domain + ' yang dibuat setelah backup ini akan hilang. Website lain tidak terpengaruh. Langganan, pembayaran, status, domain, password akun, dan statistik pengunjung tetap seperti sekarang. Keadaan sekarang disimpan dulu, dan dikembalikan otomatis bila pemulihan gagal.'
                : 'Semua data yang dibuat setelah backup ini akan hilang. Keadaan sekarang disimpan dulu, dan dikembalikan otomatis bila pemulihan gagal. Website masuk mode perbaikan sebentar.';
            el('bkp-ingat').innerHTML = '';
            r.peringatan.forEach(function (p) { var li = document.createElement('li'); li.textContent = p; el('bkp-ingat').appendChild(li); });
            el('bkp-kode').hidden = !r.kode;
            el('bkp-rincian').hidden = false;
            el('bkp-lanjut').disabled = false;
        }).fail(function (x) {
            var perlu = /kunci/i.test(pesan(x));
            el('bkp-memuat').textContent = perlu && !kunci ? 'File ini perlu kuncinya sebelum bisa dibuka.' : pesan(x);
            el('bkp-minta-kunci').hidden = !perlu;
        });
    };
    akar.querySelectorAll('[data-pulih]').forEach(function (b) {
        b.addEventListener('click', function () {
            berkas = b.dataset.pulih;
            kunci = '';
            tenant = tetap;
            el('bkp-tenant').dataset.untuk = '';
            el('bkp-rincian').hidden = true;
            el('bkp-pulih').reset();
            el('bkp-minta-kunci').hidden = true;
            el('bkp-judul').textContent = 'Pulihkan backup ' + b.dataset.waktu;
            el('bkp-lanjut').textContent = 'Pulihkan';
            $('#bkp-modal').modal('show');
            periksa();
        });
    });
    el('bkp-tenant').addEventListener('change', function () { tenant = this.value; el('bkp-domain').value = ''; periksa(); });
    el('bkp-coba').addEventListener('click', function () { kunci = el('bkp-kunci-lain').value; periksa(); });
    el('bkp-pulih').addEventListener('submit', function (e) {
        e.preventDefault();
        var tombol = el('bkp-lanjut'), isi = $(this).serialize() + '&' + $.param({ nama: berkas, kunci: kunci, tenant: tenant });
        if (tombol.disabled) return;
        if (el('bkp-domain').value.trim().toLowerCase() !== domain.toLowerCase()) return notif('Domain yang diketik tidak cocok.', 'danger');
        tombol.disabled = true;
        terlihat = dijawab = false;
        var jawab = function () { $('#bkp-modal').modal('hide'); };
        el('bkp-mulai').disabled = true;
        kirim('{{ route('backup.pulihkan') }}', isi).always(function () { dijawab = true; }).done(jawab).fail(function (x) {
            if (terlihat) return;
            terlihat = null;
            tombol.disabled = el('bkp-mulai').disabled = false;
            notif(pesan(x), 'danger');
        });
        // Jawaban bisa tertahan sampai selesai, jadi dialog ditutup begitu prosesnya terlihat berjalan
        var tunggu = function () {
            if (terlihat === null || !document.body.contains(akar)) return;
            $.getJSON('{{ route('backup.keadaan') }}').done(function (k) {
                if (k.status === 'berjalan' || dijawab) {
                    jawab();
                    el('bkp-proses').hidden = false;
                    el('bkp-proses').scrollIntoView({ block: 'center' });
                    return pantau();
                }
                setTimeout(tunggu, 1000);
            }).fail(function () { setTimeout(tunggu, 2000); });
        };
        setTimeout(tunggu, 1000);
    });

    // Unggah sepotong demi sepotong
    el('bkp-file').addEventListener('change', function () {
        var f = this.files[0], ukuran = {{ $batasUnggah }}, info = el('bkp-unggah-info');
        this.value = '';
        if (!f) return;
        var kirimPotong = function (posisi, coba) {
            var d = new FormData();
            d.append('nama', f.name.replace(/ ?\(\d+\)(?=\.zip$)/, ''));
            d.append('posisi', posisi);
            d.append('ukuran', f.size);
            d.append('potongan', f.slice(posisi, posisi + ukuran), 'potongan');
            $.ajax({ url: '{{ route('backup.unggah') }}', method: 'POST', data: d, processData: false, contentType: false, headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' } }).done(function (r) {
                info.textContent = 'Mengunggah ' + Math.round(r.diterima / f.size * 100) + '%';
                if (r.diterima < f.size) return kirimPotong(r.diterima, 0);
                notif('Backup sudah diunggah.', 'success');
                muat();
            }).fail(function (x) {
                if (!x.status && coba < 3) return setTimeout(function () { kirimPotong(posisi, coba + 1); }, 2000);
                info.textContent = pesan(x);
                notif(pesan(x), 'danger');
            });
        };
        info.textContent = 'Mengunggah 0%';
        kirimPotong(0, 0);
    });

    var fileKunci = '';
    akar.querySelectorAll('[data-kunci]').forEach(function (b) {
        b.addEventListener('click', function () {
            fileKunci = b.dataset.kunci;
            el('bkp-kunci-isi').reset();
            el('bkp-kunci-teks').textContent = '';
            el('bkp-kunci-teks').hidden = true;
            el('bkp-kunci-tanya').hidden = el('bkp-kunci-lihat').hidden = false;
            $('#bkp-kunci-file').modal('show');
        });
    });
    if (el('bkp-kunci-isi')) el('bkp-kunci-isi').addEventListener('submit', function (e) {
        e.preventDefault();
        kirim('{{ route('backup.kunci') }}', { aksi: 'lihat', nama: fileKunci, password: el('bkp-sandi3').value }).done(function (r) {
            el('bkp-kunci-teks').textContent = r.kunci;
            el('bkp-kunci-teks').hidden = false;
            el('bkp-kunci-tanya').hidden = el('bkp-kunci-lihat').hidden = true;
            el('bkp-sandi3').value = '';
        }).fail(function (x) { notif(pesan(x), 'danger'); });
    });

    el('bkp-mulai').addEventListener('click', function () {
        $('#bkp-buat').modal('show');
    });
    akar.querySelectorAll('[data-hapus]').forEach(function (b) {
        b.addEventListener('click', function () {
            konfirmasi({ title: 'Hapus backup ini?', text: 'File di server dihapus dan tidak bisa dikembalikan.', type: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' }, function (ya) {
                if (ya) kirim(b.dataset.hapus, {}, 'DELETE').done(function (r) { notif(r.message, 'success'); muat(); }).fail(function (x) { notif(pesan(x), 'danger'); });
            });
        });
    });
    if (!el('bkp-atur')) return;
    el('bkp-atur').addEventListener('submit', function (e) {
        e.preventDefault();
        kirim('{{ route('backup.pengaturan') }}', $(this).serialize()).done(function (r) { notif(r.message, 'success'); }).fail(function (x) { notif(pesan(x), 'danger'); });
    });
    var tampil = function (aksi) {
        kirim('{{ route('backup.kunci') }}', { aksi: aksi, password: el('bkp-sandi').value }).done(function (r) {
            el('bkp-teks').textContent = r.kunci;
            el('bkp-hasil').hidden = false;
            el('bkp-lihat').hidden = true;
            el('bkp-sandi').value = '';
        }).fail(function (x) {
            if (x.responseJSON && x.responseJSON.rusak) {
                return konfirmasi({ title: 'Kunci lama tidak terbaca', text: 'APP_KEY server berubah. Backup lama tetap membutuhkan kunci lamanya. Buat kunci baru untuk backup berikutnya?', type: 'warning', showCancelButton: true, confirmButtonText: 'Buat kunci baru', cancelButtonText: 'Batal' }, function (ya) { if (ya) tampil('baru'); });
            }
            notif(pesan(x), 'danger');
        });
    };
    el('bkp-lihat').addEventListener('submit', function (e) { e.preventDefault(); tampil('lihat'); });
    el('bkp-disimpan').addEventListener('click', function () { kirim('{{ route('backup.kunci') }}', { aksi: 'disimpan' }).done(muat); });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
