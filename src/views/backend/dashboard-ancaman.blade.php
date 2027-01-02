{{-- Tab "Ancaman luar" pada panel Kondisi platform. Data dari ThreatReport. --}}
@php
    $namaJenis = ['celah' => 'mencari celah', 'sandi' => 'menebak password', 'kode' => 'mengirim kode berbahaya'];
    $tingkatan = [['Wajar', 'background:#eef2f6;color:#334155'], ['Perlu dilihat', 'background:#fef3e0;color:#8a4b05'], ['Mendesak', 'background:#fdecea;color:#b42318']];
    $terblokir = getBlacklistIps();
    $ipSaya = get_client_ip();
    $sebut = fn (array $n, int $maks = 3) => implode(', ', array_slice($n, 0, $maks)) . (count($n) > $maks ? ' dan ' . (count($n) - $maks) . ' lagi' : '');
@endphp
@if(!$ancaman['situs'])
    <p class="plf-kosong"><i class="fa fa-check-circle" aria-hidden="true"></i> Tidak ada percobaan dari luar yang tercatat dalam 7 hari terakhir.</p>
@else
    <p class="plf-pengantar">{{ $angkaId($ancaman['jumlah']['baru']) }} percobaan ke {{ $angkaId($ancaman['jumlah']['situs']) }} website sudah ditolak.@if($ancaman['jumlah']['tertahan']) {{ $angkaId($ancaman['jumlah']['tertahan']) }} kunjungan lain tertahan karena IP atau sesinya sudah diblokir.@endif</p>
    @if($ancaman['ip'])
        <h4>IP yang paling mengganggu</h4>
        @foreach($ancaman['ip'] as $i)
            @php $diblokir = in_array($i['ip'], $terblokir, true); @endphp
            <div class="plf-baris"><div><b>{{ $i['ip'] }}</b> <span>{{ $angkaId($i['n']) }} kali ke {{ count($i['situs']) > 1 ? count($i['situs']) . ' website' : $i['situs'][0] }}</span>
                <span class="d-block tnt-redup">{{ implode(' · ', array_filter([$i['lokasi'], ucfirst(implode(', ', array_map(fn ($j) => $namaJenis[$j], $i['jenis']))), 'terakhir ' . $kapan($i['akhir'])->diffForHumans()])) }}</span>
                @if(count($i['situs']) > 1)<span class="d-block tnt-redup">{{ $sebut($i['situs']) }}</span>@endif
                @if($i['pernahMasuk'])<span class="d-block" style="color:#8a4b05">Pernah berhasil masuk ke {{ $sebut($i['pernahMasuk']) }}. Pastikan dulu apakah ini pemiliknya.</span>@endif</div>
                <div class="plf-hitung">@if($diblokir)<span class="tnt-cap" style="background:#e7f6ec;color:#17683a">Sudah diblokir</span>@elseif($i['ip'] === $ipSaya)<span class="tnt-redup">IP Anda</span>@else<button type="button" class="tnt-tombol" data-blokir="{{ $i['ip'] }}" data-url="{{ route('blocked-ip.store') }}" data-alasan="Percobaan berulang ke {{ count($i['situs']) }} website, diblokir dari dashboard" data-teks="IP ini tidak bisa lagi membuka website mana pun di platform.{{ $i['pernahMasuk'] ? ' IP ini pernah dipakai masuk ke ' . $sebut($i['pernahMasuk']) . ', jadi pemiliknya bisa ikut tertahan.' : ' Satu IP kadang dipakai banyak orang, misalnya jaringan seluler.' }}"><i class="fa fa-ban" style="color:#b42318" aria-hidden="true"></i> Blokir</button>@endif</div>
            </div>
        @endforeach
    @endif
    <h4>Website yang paling sering disasar</h4>
    @foreach($ancaman['situs'] as $s)
        <div class="plf-baris"><div><a wire:navigate href="{{ route('panel.logs', ['hari' => 'semua', 'status' => $s['sandi'] > $s['celah'] + $s['kode'] + $s['tertahan'] ? 'masuk' : 'keamanan', 'cari' => $s['domain']]) }}"><b>{{ $s['nama'] }}</b></a> <span class="tnt-cap" style="{{ $tingkatan[$s['tingkat']][1] }}">{{ $tingkatan[$s['tingkat']][0] }}</span>
            @foreach($s['sebab'] as $x)<span class="d-block" style="color:#b42318">{{ $x }}.</span>@endforeach
            <span class="d-block tnt-redup">{{ implode(', ', array_filter(array_map(fn ($j, $n) => $s[$j] ? $angkaId($s[$j]) . ' kali ' . $n : null, array_keys($namaJenis), $namaJenis))) ?: 'Semua dari IP atau sesi yang sudah diblokir' }}</span>
            @if($s['n'])<span class="d-block tnt-redup">{{ $angkaId($s['jumlahIp']) }} IP{{ $s['lokasi'] ? ', terbanyak dari ' . $s['lokasi'] : '' }}</span>@endif</div>
            <div class="plf-hitung"><b>{{ $angkaId($s['n']) }}</b> percobaan @if($s['tertahan'])<span class="d-block tnt-redup">{{ $angkaId($s['tertahan']) }} tertahan</span>@endif</div>
        </div>
    @endforeach
    <p class="plf-pengantar" style="margin-top:10px">Percobaan yang ditolak berarti perlindungannya bekerja, bukan websitenya bobol. Alamat yang sama dari satu IP dicatat sekali tiap 10 menit. Website utama dan akun demo ikut dihitung; Googlebot dan Bingbot asli tidak.</p>
@endif
