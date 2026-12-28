@extends('cms::backend.layout.app', ['title' => 'IP Diblokir'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $riwayat = $saring['status'] === 'riwayat';
    $alamat = fn (string $status) => route('blocked-ip', array_filter(['status' => $status, 'cari' => $saring['cari']], fn ($v) => $v !== ''));
    $tab = [
        '' => ['Diblokir', 'fa-ban', '#b42318', 'Alamat yang sekarang tidak bisa membuka website', $jumlah['']],
        'riwayat' => ['Riwayat', 'fa-history', '#475569', 'Alamat yang pernah diblokir dan sudah dibuka lagi', $jumlah['riwayat']],
    ];
    $perangkat = ['Bot' => ['fa-bug', 'Bot'], 'Tablet' => ['fa-tablet', 'Tablet'], 'Mobile' => ['fa-mobile', 'HP'], 'Desktop' => ['fa-desktop', 'Komputer']];
    // Alasan otomatis memuat alamat yang diserang; dipisah supaya mudah dibaca
    $pecah = function ($alasan) {
        $b = explode(' pada URL: ', (string) $alasan, 2);
        $sebab = str_starts_with($b[0], 'Forbidden keyword') ? 'Berulang kali membuka alamat berisi kata terlarang' : ($b[0] === 'Auto blacklist' ? 'Diblokir otomatis' : $b[0]);

        return [$sebab ?: 'Tanpa keterangan', $b[1] ?? ''];
    };
@endphp
@push('styles')
<style>
    .dft-kepala--ip { --dft-latar: #fdebe9; --dft-warna: #b42318; }
    .blk-info { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; padding: 14px 18px; margin-bottom: 16px; }
    .blk-info > i { font-size: 20px; } .blk-info > div { flex: 1 1 260px; }
    .blk-tambah { padding: 20px; margin-bottom: 16px; } .blk-tambah[hidden] { display: none; } .blk-tambah h2 { margin: 0 0 14px; font-size: 17px; font-weight: 700; }
    .blk-tambah form { display: grid; grid-template-columns: minmax(0, 260px) minmax(0, 1fr) auto; gap: 0 14px; align-items: start; margin: 0; } .blk-tambah .tnt-kolom { margin-bottom: 0; } .blk-tambah form > .tnt-tombol { margin-top: 27px; }
    .blk { display: grid; grid-template-columns: auto auto minmax(170px, 1fr) minmax(0, 2.4fr) auto; gap: 6px 16px; align-items: center; padding: 14px 16px; border-top: 1px solid #eef2f6; }
    .blk-ikon { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: #fdebe9; color: #b42318; font-size: 17px; } .blk--buka .blk-ikon { background: #eef2f6; color: #475569; }
    .blk-ip { font: 700 15px ui-monospace, Menlo, Consolas, monospace; overflow-wrap: anywhere; }
    .blk small { display: block; color: var(--tnt-redup); font-size: 13px; }
    .blk-url { display: block; overflow: hidden; margin-top: 3px; color: #475569; font: 12px ui-monospace, Menlo, Consolas, monospace; text-overflow: ellipsis; white-space: nowrap; }
    .blk details { margin-top: 4px; font-size: 13px; } .blk summary { color: var(--tnt-utama); cursor: pointer; } .blk details div { margin-top: 4px; overflow-wrap: anywhere; color: #475569; }
    .blk .tnt-aksi { flex-wrap: nowrap; }
    @media (max-width: 991px) { .blk { grid-template-columns: auto minmax(0, 1fr); } .blk-ikon { display: none; } .blk > div { grid-column: 2; } .blk-tambah form { grid-template-columns: minmax(0, 1fr); gap: 14px; } .blk-tambah form > .tnt-tombol { margin-top: 0; } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('blocked-ip.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--ip"><i class="fa fa-ban" aria-hidden="true"></i><div><h1>IP Diblokir</h1><div class="tnt-redup">Alamat yang ditolak saat membuka website{{ config('modules.multisite_enabled') ? ', berlaku untuk semua tenant' : '' }}</div></div></div>
        <div class="tnt-aksi"><button type="button" class="tnt-tombol tnt-tombol--utama" id="blk-buka" aria-expanded="false" aria-controls="blk-tambah"><i class="fa fa-plus" aria-hidden="true"></i> Blokir alamat IP</button></div>
    </div>
    @include('cms::backend.layout.error')
    <div class="tnt-kotak blk-info">
        <i class="fa {{ $otomatis ? 'fa-shield' : 'fa-exclamation-triangle' }}" style="color:{{ $otomatis ? '#15803d' : '#b45309' }}" aria-hidden="true"></i>
        <div><b>Pemblokiran otomatis {{ $otomatis ? 'menyala' : 'mati' }}</b><div class="tnt-redup">{{ $otomatis ? 'Pengunjung yang berulang kali membuka alamat berisi kata terlarang diblokir sendiri oleh sistem.' : 'Saat ini hanya alamat di daftar ini yang ditolak. Serangan baru tidak diblokir otomatis.' }}</div></div>
        <a wire:navigate href="{{ route('setting') }}#keamanan" class="tnt-tombol"><i class="fa fa-gear" aria-hidden="true"></i> Atur di Pengaturan</a>
    </div>
    <section class="tnt-kotak blk-tambah" id="blk-tambah" hidden>
        <h2>Blokir alamat IP</h2>
        <form action="{{ route('blocked-ip.store') }}" method="post" data-kirim novalidate>
            @csrf
            <div class="tnt-kolom"><label for="blk-ip">Alamat IP</label><input type="text" class="tnt-isian" id="blk-ip" name="ip" placeholder="203.0.113.10" autocomplete="off" spellcheck="false"><p class="tnt-redup">IP Anda sekarang: {{ $ipSaya }}</p></div>
            <div class="tnt-kolom"><label for="blk-alasan">Alasan <span class="tnt-redup">(boleh kosong)</span></label><input type="text" class="tnt-isian" id="blk-alasan" name="alasan" maxlength="300" placeholder="Misalnya: mengirim spam lewat formulir"></div>
            <button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-ban" aria-hidden="true"></i> Blokir</button>
        </form>
    </section>
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('blocked-ip') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari IP, negara, atau alasan" aria-label="Cari alamat IP" autocomplete="off"></div>
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])<a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>@endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($daftar->isEmpty())
                <div class="tnt-kosong"><i class="fa {{ $riwayat ? 'fa-history' : 'fa-check-circle' }} dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '')<p>Tidak ada alamat IP yang cocok.</p><a data-muat data-bersihkan href="{{ route('blocked-ip') }}" class="tnt-tombol">Hapus pencarian</a>
                    @else<p class="m-0">{{ $riwayat ? 'Belum ada alamat IP yang pernah dibuka lagi.' : 'Tidak ada alamat IP yang diblokir.' }}</p>@endif
                </div>
            @else
                <label class="dft-semua" style="padding-top:12px"><input type="checkbox" class="dft-pilih" data-pilih-semua> Pilih semua di halaman ini</label>
                <div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih"><b></b>
                    @if($riwayat)<button type="button" class="tnt-tombol" data-aksi="blokir" data-tanya="Blokir lagi :n alamat IP?" data-teks="Alamat ini tidak bisa membuka website." data-ya="Ya, blokir"><i class="fa fa-ban" style="color:#b42318" aria-hidden="true"></i> Blokir lagi</button>
                    @else<button type="button" class="tnt-tombol" data-aksi="buka" data-tanya="Buka blokir :n alamat IP?" data-teks="Alamat ini bisa membuka website lagi." data-ya="Ya, buka"><i class="fa fa-unlock" style="color:#15803d" aria-hidden="true"></i> Buka blokir</button>@endif
                </div>
                @foreach($daftar as $b)
                    @php
                        [$sebab, $url] = $pecah($b->reason);
                        [$ikonAlat, $namaAlat] = $perangkat[$b->device] ?? ['fa-question', 'Perangkat tidak diketahui'];
                        $lokasi = collect([$b->region, $b->country])->filter()->implode(', ');
                        $waktu = $riwayat ? $b->unblocked_at : $b->blocked_at;
                    @endphp
                    <article class="blk dft-baris {{ $riwayat ? 'blk--buka' : '' }}" data-baris>
                        <input type="checkbox" class="dft-pilih" value="{{ $b->id }}" aria-label="Pilih {{ $b->ip }}">
                        <span class="blk-ikon" data-toggle="tooltip" title="{{ $namaAlat }}"><i class="fa {{ $ikonAlat }}" aria-hidden="true"></i></span>
                        <div><span class="blk-ip">{{ $b->ip }}</span> @if($b->ip === $ipSaya)<span class="tnt-cap tnt-cap--maintenance">IP Anda</span>@endif<small>{{ $lokasi ?: 'Lokasi tidak diketahui' }}</small></div>
                        <div style="min-width:0"><b>{{ $sebab }}</b>@if($url !== '')<span class="blk-url" title="{{ $url }}">{{ $url }}</span>@endif
                            <small title="{{ $waktu?->translatedFormat('j F Y, H:i') }}">{{ $riwayat ? 'Dibuka' : 'Diblokir' }} {{ $waktu?->locale('id')->diffForHumans() ?? 'tanpa catatan waktu' }}@if($riwayat && $pembuka->get($b->unblocked_by)) oleh {{ $pembuka->get($b->unblocked_by) }}@endif</small>
                            @if($b->user_agent || $url !== '')<details><summary>Rincian</summary>@if($url !== '')<div><b>Alamat dibuka:</b> {{ $url }}</div>@endif @if($b->user_agent)<div><b>Browser:</b> {{ $b->user_agent }}</div>@endif</details>@endif
                        </div>
                        <div class="tnt-aksi">
                            <button type="button" class="tnt-tombol tnt-tombol--ikon" data-salin="{{ $b->ip }}" title="Salin alamat IP" aria-label="Salin {{ $b->ip }}"><i class="fa fa-copy" aria-hidden="true"></i></button>
                            @if($riwayat)<button type="button" class="tnt-tombol" data-aksi="blokir" data-id="{{ $b->id }}" data-tanya="Blokir lagi {{ $b->ip }}?" data-teks="Alamat ini tidak bisa membuka website." data-ya="Ya, blokir"><i class="fa fa-ban" style="color:#b42318" aria-hidden="true"></i> Blokir lagi</button>
                            @else<button type="button" class="tnt-tombol" data-aksi="buka" data-id="{{ $b->id }}" data-tanya="Buka blokir {{ $b->ip }}?" data-teks="Alamat ini bisa membuka website lagi." data-ya="Ya, buka"><i class="fa fa-unlock" style="color:#15803d" aria-hidden="true"></i> Buka blokir</button>@endif
                        </div>
                    </article>
                @endforeach
                @if($daftar->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }}</span>{{ $daftar->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft'), tombol = document.getElementById('blk-buka'), panel = document.getElementById('blk-tambah');
    if (!akar || !tombol || akar.dataset.siapBlokir) return;
    akar.dataset.siapBlokir = '1';
    var buka = function (ya) { panel.hidden = !ya; tombol.setAttribute('aria-expanded', ya); if (ya) panel.querySelector('[name=ip]').focus(); };
    tombol.addEventListener('click', function () { buka(panel.hidden); });
    panel.querySelector('form').addEventListener('tersimpan', function () { this.reset(); buka(false); akar.muat('{{ route('blocked-ip') }}'); });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
