@extends('cms::backend.layout.app', ['title' => 'Logs'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    use Leazycms\Web\Support\LogReader;
    $alamat = fn (array $ganti) => route('panel.logs', array_filter(array_merge(['hari' => $hari, 'status' => $saring['jenis'], 'tingkat' => $saring['tingkat'], 'cari' => $saring['cari']], $ganti), fn ($v) => $v !== ''));
    $kini = $berkas[$hari] ?? null;
    $lama = collect($berkas)->where('harian', false);
    $mb = fn (int $b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int) round($b / 1024)) . ' KB';
    $menyaring = $saring['cari'] !== '' || $saring['tingkat'] !== '' || $saring['jenis'] !== '';
    $tingkat = ['parah' => ['Kesalahan', 'tnt-cap--inactive'], 'warning' => ['Peringatan', 'tnt-cap--suspended'], 'info' => ['Informasi', '']];
    $tanggal = null;
@endphp
@push('styles')
<style>
    .log-info { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; padding: 14px 18px; margin: 16px 0; border-color: #f5d38a; background: #fffaf0; }
    .log-info > i { font-size: 20px; color: #b45309; } .log-info > div { flex: 1 1 260px; }
    .log-hari { padding: 9px 16px; border-top: 1px solid #eef2f6; background: #f8fafc; color: var(--tnt-redup); font-size: 13px; font-weight: 600; }
    .log { display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; gap: 4px 14px; padding: 14px 16px; border-top: 1px solid #eef2f6; }
    .log-ikon { display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; background: color-mix(in srgb, var(--log) 11%, #fff); color: var(--log); font-size: 16px; }
    .log-judul { display: flex; flex-wrap: wrap; gap: 4px 8px; align-items: center; font-weight: 600; overflow-wrap: anywhere; }
    .log-uraian { margin-top: 2px; color: #3b475a; font-size: 13px; overflow-wrap: anywhere; }
    .log-oleh { display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 4px; color: var(--tnt-redup); font-size: 13px; }
    .log-oleh i { margin-right: 5px; }
    .log-waktu { color: var(--tnt-redup); font-size: 13px; text-align: right; white-space: nowrap; }
    .log details { grid-column: 2 / -1; font-size: 13px; } .log summary { display: inline-block; color: var(--tnt-utama); cursor: pointer; }
    .log dl { display: grid; grid-template-columns: minmax(110px, auto) minmax(0, 1fr); gap: 6px 16px; margin: 10px 0 0; padding: 12px 14px; border-radius: 10px; background: #f8fafc; }
    .log dt { color: var(--tnt-redup); font-weight: 600; } .log dd { margin: 0; overflow-wrap: anywhere; }
    .log ol { margin: 8px 0 0; padding: 12px 14px 12px 34px; border-radius: 10px; background: #f8fafc; color: #3b475a; font: 12px/1.7 ui-monospace, Menlo, Consolas, monospace; overflow-wrap: anywhere; }
    @media (max-width: 767px) { .log { grid-template-columns: minmax(0, 1fr) auto; } .log-ikon { display: none; } .log details { grid-column: 1 / -1; } .log dl { grid-template-columns: minmax(0, 1fr); gap: 2px; } .log dd + dt { margin-top: 8px; } }
</style>
@endpush
<div class="tnt pos usr dft" id="log">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala"><i class="fa fa-history" aria-hidden="true"></i><div><h1>Logs</h1><div class="tnt-redup">Catatan kejadian{{ config('modules.multisite_enabled') ? ' di semua website' : ' di website ini' }}, terhapus sendiri setelah {{ $simpan }} hari</div></div></div>
        @if($berkas)<div class="tnt-aksi"><button type="button" class="tnt-tombol" data-hapus-log="semua" data-tanya="Hapus semua catatan?" data-teks="Semua catatan dari setiap hari ({{ $mb(array_sum(array_column($berkas, 'ukuran'))) }}) dihapus dan tidak bisa dikembalikan."><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Hapus semua</button></div>@endif
    </div>
    @include('cms::backend.layout.error')
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('panel.logs') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari alamat, pengguna, IP, browser, atau kode laporan" aria-label="Cari catatan" autocomplete="off"></div>
            <select name="hari" class="tnt-isian" aria-label="Pilih hari">
                @foreach($berkas as $b)<option value="{{ $b['nama'] }}" @selected($hari === $b['nama'])>{{ $b['label'] }}, {{ $mb($b['ukuran']) }}</option>@endforeach
                @if(count($berkas) > 1)<option value="semua" @selected($hari === 'semua')>Semua hari</option>@endif
                @if(!$berkas)<option value="">Belum ada catatan</option>@endif
            </select>
            <select name="tingkat" class="tnt-isian" aria-label="Pilih tingkat"><option value="">Semua tingkat</option>@foreach(LogReader::TINGKAT as $k => $nama)<option value="{{ $k }}" @selected($saring['tingkat'] === $k)>{{ $nama }}</option>@endforeach</select>
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut jenis">
                <a data-muat href="{{ $alamat(['status' => '']) }}" class="{{ $saring['jenis'] === '' ? 'kini' : '' }}"><i class="fa fa-list" style="color:#475569" aria-hidden="true"></i>Semua<b>{{ number_format($jumlah[''], 0, ',', '.') }}</b></a>
                @foreach(LogReader::JENIS as $k => [$nama, $ikon, $warna, $maksud])@if($jumlah[$k] || $saring['jenis'] === $k)<a data-muat href="{{ $alamat(['status' => $k]) }}" class="{{ $saring['jenis'] === $k ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ number_format($jumlah[$k], 0, ',', '.') }}</b></a>@endif @endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $saring['jenis'] !== '' ? LogReader::JENIS[$saring['jenis']][3] : 'Semua jenis catatan, yang terbaru di atas' }}.{{ $terpotong ? ' Catatannya sangat banyak, jadi hanya 64 MB terbaru yang dibaca.' : '' }}</p>
            @if($lama->isNotEmpty())
                <div class="tnt-kotak log-info" style="margin:14px 16px"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                    <div><b>Masih ada catatan lama berukuran {{ $mb($lama->sum('ukuran')) }}</b><div class="tnt-redup">Ditulis sebelum password dan kunci disaring, dan tidak terhapus sendiri. Sebaiknya dihapus.</div></div>
                    @if($lama->count() === 1)<button type="button" class="tnt-tombol" data-hapus-log="{{ $lama->first()['nama'] }}" data-tanya="Hapus catatan lama?" data-teks="Berkas {{ $lama->first()['nama'] }} dihapus dan tidak bisa dikembalikan."><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Hapus catatan lama</button>@endif
                </div>
            @endif
            @if($daftar->isEmpty())
                <div class="tnt-kosong"><i class="fa {{ $menyaring ? 'fa-search' : 'fa-check-circle' }} dft-kosong-ikon" aria-hidden="true"></i>
                    @if($menyaring)<p>Tidak ada catatan yang cocok.</p><a data-muat data-bersihkan href="{{ route('panel.logs') }}" class="tnt-tombol">Hapus saringan</a>
                    @else<p class="m-0">Belum ada catatan.</p>@endif
                </div>
            @else
                @foreach($daftar as $b)
                    @if($hari === 'semua' || !($kini['harian'] ?? false))@if($tanggal !== ($t = $b['waktu']->locale('id')->translatedFormat('l, j F Y')))<div class="log-hari">{{ $tanggal = $t }}</div>@endif @endif
                    <article class="log dft-baris" style="--log:{{ LogReader::JENIS[$b['jenis']][2] }}">
                        <span class="log-ikon" title="{{ LogReader::JENIS[$b['jenis']][0] }}"><i class="fa {{ LogReader::JENIS[$b['jenis']][1] }}" aria-hidden="true"></i></span>
                        <div style="min-width:0">
                            <div class="log-judul">{{ $b['judul'] }}@if($b['tingkat'] !== 'info')<span class="tnt-cap {{ $tingkat[$b['tingkat']][1] }}">{{ $tingkat[$b['tingkat']][0] }}</span>@endif @if($b['kali'] > 1)<span class="tnt-cap" title="Terjadi {{ $b['kali'] }} kali berturut-turut">{{ $b['kali'] }} kali</span>@endif</div>
                            @if($b['uraian'] !== '')<div class="log-uraian">{{ $b['uraian'] }}</div>@endif
                            @if($b['siapa'] . $b['ip'] . $b['situs'] . $b['perangkat'] !== '')<div class="log-oleh">@if($b['siapa'] !== '')<span><i class="fa fa-user-o" aria-hidden="true"></i>{{ $b['siapa'] }}</span>@endif @if($b['ip'] !== '')<span><i class="fa fa-map-marker" aria-hidden="true"></i>{{ $b['ip'] }}@isset($lokasi[$b['ip']]), {{ $lokasi[$b['ip']]['teks'] }}@endisset</span>@endif @if($b['peta'])<span><a href="{{ $b['peta'] }}" target="_blank" rel="noopener noreferrer"><i class="fa fa-location-arrow" aria-hidden="true"></i>Lihat lokasi GPS</a></span>@endif @if($b['perangkat'] !== '')<span><i class="fa fa-desktop" aria-hidden="true"></i>{{ $b['perangkat'] }}</span>@if(isset($mesin[$b['ip']]) && preg_match('/google|bing|msnbot|adidx/i', $b['perangkat']))@if($mesin[$b['ip']] === 'asli')<span title="Dipastikan lewat DNS mesin pencarinya" style="color:#15803d"><i class="fa fa-check-circle" style="color:inherit" aria-hidden="true"></i>Asli</span>@else<span title="Namanya mesin pencari, tetapi IP-nya bukan miliknya" style="color:#b42318"><i class="fa fa-exclamation-circle" style="color:inherit" aria-hidden="true"></i>Hanya mengaku</span>@endif @endif @endif @if($b['situs'] !== '')<span><i class="fa fa-globe" aria-hidden="true"></i>{{ $b['situs'] }}</span>@endif</div>@endif
                        </div>
                        <time class="log-waktu" datetime="{{ $b['waktu']->toIso8601String() }}" title="{{ $b['waktu']->locale('id')->translatedFormat('j F Y, H:i:s') }}">{{ $b['sejak'] ? $b['sejak']->format('H:i') . '–' : '' }}{{ $b['waktu']->format('H:i') }}</time>
                        @if($b['rincian'] || $b['jejak'])
                            <details><summary>Rincian</summary>
                                @if($b['rincian'])<dl>@foreach($b['rincian'] as $nama => $nilai)<dt>{{ $nama }}</dt><dd>{{ $nilai }}</dd>@endforeach</dl>@endif
                                @if($b['jejak'])<ol aria-label="Langkah sebelum gagal">@foreach($b['jejak'] as $l)<li>{{ $l }}</li>@endforeach</ol>@endif
                            </details>
                        @endif
                    </article>
                @endforeach
            @endif
            @if($daftar->hasPages() || $kini)
                <div class="tnt-kaki">
                    <span class="tnt-redup">{{ number_format($daftar->total(), 0, ',', '.') }} catatan</span>
                    {{ $daftar->hasPages() ? $daftar->appends(array_filter(['hari' => $hari, 'status' => $saring['jenis'], 'tingkat' => $saring['tingkat'], 'cari' => $saring['cari']]))->onEachSide(1)->links('pagination::bootstrap-4') : '' }}
                    @if($kini)<div class="tnt-aksi">
                        <a href="{{ route('panel.logs.unduh', $hari) }}" class="tnt-tombol" title="Password dan data pribadi tetap disembunyikan"><i class="fa fa-download" aria-hidden="true"></i> Unduh</a>
                        <button type="button" class="tnt-tombol" data-hapus-log="{{ $hari }}" data-tanya="Hapus catatan ini?" data-teks="{{ $kini['label'] }}, {{ $mb($kini['ukuran']) }}, dihapus dan tidak bisa dikembalikan."><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Hapus</button>
                    </div>@endif
                </div>
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.getElementById('log');
    if (!akar || akar.dataset.siapLog) return;
    akar.dataset.siapLog = '1';
    $(akar).on('click', '[data-hapus-log]', function () {
        var b = this;
        konfirmasi({ title: b.dataset.tanya, text: b.dataset.teks, type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' }, function (ya) {
            if (!ya) return;
            b.disabled = true;
            akar.kirim('{{ route('panel.logs.hapus') }}', { berkas: b.dataset.hapusLog }).done(function (r) {
                notif(r.message, 'success');
                location.assign('{{ route('panel.logs') }}');
            }).fail(function (x) { b.disabled = false; akar.gagal(x); });
        });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
