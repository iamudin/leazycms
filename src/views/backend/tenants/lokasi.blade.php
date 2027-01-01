{{-- Dimuat menyusul di formulir tenant, bagian Akun admin --}}
@php $kapan = fn ($w) => \Carbon\Carbon::parse($w)->locale('id'); @endphp
<div class="mb-3"><b class="d-block">Saat mendaftar</b>@include('cms::backend.tenants.asal')</div>
<b class="d-block">Saat memakai panel</b>
@forelse($akses as $a)
    <div class="tnt-lokasi-baris"><span><b>{{ $a['lokasi'] ?? 'Lokasi belum diketahui' }}</b> <span class="tnt-redup">IP {{ $a['ip'] }}</span><span class="d-block tnt-redup">{{ implode(', ', $a['siapa']) }}{{ $a['siapa'] ? ': ' : '' }}{{ implode(', ', array_filter([$a['masuk'] ? $a['masuk'] . ' kali masuk' : null, $a['aksi'] ? $a['aksi'] . ' tindakan' : null])) }}</span></span><time class="tnt-redup" title="{{ $kapan($a['akhir'])->translatedFormat('j F Y, H:i') }}">{{ $kapan($a['akhir'])->diffForHumans() }}</time></div>
@empty
    <p class="tnt-redup m-0">Belum ada kegiatan di panel dalam {{ \Leazycms\Web\Support\LogReader::hari() }} hari terakhir.</p>
@endforelse
@if($jumlah > count($akses))<p class="tnt-redup mb-0 mt-2">{{ count($akses) }} IP terbaru dari {{ $jumlah }}.</p>@endif
<p class="tnt-redup mb-0 mt-3">Lokasi dari IP hanya perkiraan. Jaringan seluler dan VPN bisa tercatat di kota lain, jadi jangan dijadikan satu-satunya alasan memblokir.</p>
