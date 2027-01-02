{{-- Dimuat lewat AJAX ke dalam kotak statistik di dashboard; gayanya ada di dashboard.blade.php. --}}
@php
    $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
    $skema = request()->secure() ? 'https://' : 'http://';
    $namaPerangkat = ['mobile' => 'Ponsel', 'desktop' => 'Komputer', 'tablet' => 'Tablet'];
    $ikonSistem = fn ($n) => ['Windows' => 'fab fa-windows', 'macOS' => 'fab fa-apple', 'iOS' => 'fab fa-apple', 'Android' => 'fab fa-android', 'Linux' => 'fab fa-linux', 'ChromeOS' => 'fab fa-chrome', 'Smart TV' => 'fa fa-tv'][$n] ?? 'fa fa-question-circle';
    $ikonBrowser = fn ($n) => ['Chrome' => 'fab fa-chrome', 'Safari' => 'fab fa-safari', 'Firefox' => 'fab fa-firefox-browser', 'Edge' => 'fab fa-edge', 'Opera' => 'fab fa-opera', 'Yandex' => 'fab fa-yandex', 'Internet Explorer' => 'fab fa-internet-explorer', 'Facebook' => 'fab fa-facebook', 'Instagram' => 'fab fa-instagram', 'TikTok' => 'fab fa-tiktok', 'Lainnya' => 'fa fa-question-circle'][$n] ?? 'fa fa-globe';
    $tercatat = ['Sistem operasi' => [$ikonSistem, $sistemSejak], 'Browser' => [$ikonBrowser, $browserSejak]];
    $tab = array_filter([
        'halaman' => ['Halaman terpopuler', null],
        'sumber' => ['Sumber kunjungan', null],
        'kata' => ['Kata pencarian', null],
        'website' => $perDomain ? ['Per website', null] : null,
        'hilang' => ['Tidak ditemukan', $jumlahHilang],
        'online' => ['Sedang online', $jumlahOnline],
        'bot' => ['Bot', $bot->sum()],
        'harian' => [$bulanan ? 'Per bulan' : 'Per hari', null],
    ]);
@endphp
<div class="dsb-kepala">
    <div class="dsb-nama dsb-w1">
        <i class="fa fa-line-chart" aria-hidden="true"></i>
        <div>
            <h2>Statistik pengunjung</h2>
            <span class="tnt-redup">{{ $rentang }}@if($dihitung) · <span title="Rincian diperbarui otomatis tiap 10 menit. Pengunjung hari ini dan yang sedang online selalu terbaru.">rincian per pukul {{ $dihitung->format('H.i') }}</span>@endif</span>
        </div>
    </div>
    <form class="dsb-saring" id="visitor-filter-form">
        <select name="periode" class="tnt-isian" aria-label="Periode">
            @foreach(['7' => '7 hari terakhir', '30' => '30 hari terakhir', '90' => '90 hari terakhir'] as $k => $n)<option value="{{ $k }}" @selected($periode === (string) $k)>{{ $n }}</option>@endforeach
            @foreach($pilihanBulan as $tahun => $bulan)
                <optgroup label="{{ $tahun }}">
                    <option value="{{ $tahun }}" @selected($periode === (string) $tahun)>Sepanjang {{ $tahun }}</option>
                    @foreach($bulan as $k => $n)<option value="{{ $k }}" @selected($periode === $k)>{{ $n }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
        @if(count($domains) > 1)
            <div class="dsb-situs">
                <input type="hidden" name="domain" value="{{ $domain }}">
                <input type="text" class="tnt-isian" data-cari-situs value="{{ $domain }}" data-semula="{{ $domain }}" placeholder="Semua website" role="combobox" aria-label="Cari website" aria-expanded="false" aria-autocomplete="list" aria-controls="dsb-situs-daftar" autocomplete="off" autocapitalize="none" spellcheck="false">
                <i class="fa fa-search" aria-hidden="true"></i>
                <ul id="dsb-situs-daftar" role="listbox" aria-label="Website" hidden>
                    <li role="option" id="dsb-situs-semua" data-nilai="" aria-selected="{{ $domain === '' ? 'true' : 'false' }}">Semua website</li>
                    @foreach($domains as $d)<li role="option" id="dsb-situs-{{ $loop->index }}" data-nilai="{{ $d }}" aria-selected="{{ $domain === $d ? 'true' : 'false' }}">{{ $d }}</li>@endforeach
                    <li class="tnt-redup" data-kosong role="presentation" hidden>Tidak ada website yang cocok.</li>
                </ul>
            </div>
        @endif
        <button type="button" class="tnt-tombol tnt-tombol--ikon" data-muat aria-label="Perbarui statistik" title="Perbarui"><i class="fa fa-refresh" aria-hidden="true"></i></button>
    </form>
</div>

<div class="dsb-angka">
    @foreach([['Tayangan halaman', $tayang, $ubahTayang], ['Pengunjung', $orang, $ubahOrang]] as [$nama, $n, $ubah])
        <div>
            <span class="tnt-redup">{{ $nama }}</span>
            <b>{{ $angka($n) }}</b>
            <span class="tnt-redup">
                @if($ubah === null)
                    Belum ada pembanding
                @elseif($ubah === 0)
                    Sama dengan {{ $pembanding }}
                @else
                    <span class="{{ $ubah > 0 ? 'dsb-naik' : 'dsb-turun' }}">{{ $ubah > 0 ? 'Naik' : 'Turun' }} {{ $angka(abs($ubah)) }}%</span> dari {{ $pembanding }}
                @endif
            </span>
        </div>
    @endforeach
    <div><span class="tnt-redup">Halaman per pengunjung</span><b>{{ number_format($perOrang, 1, ',', '.') }}</b><span class="tnt-redup">Rata-rata yang dibuka</span></div>
    <div><span class="tnt-redup">Pengunjung hari ini</span><b>{{ $angka($hariIni) }}</b><span class="tnt-redup">Kemarin {{ $angka($kemarin) }}</span></div>
    <div><span class="tnt-redup"><span class="dsb-titik {{ $jumlahOnline ? 'nyala' : '' }}"></span>Sedang online</span><b>{{ $angka($jumlahOnline) }}</b><button type="button" class="tnt-tautan" data-buka="online">Lihat rinciannya</button></div>
    <div><span class="tnt-redup"><i class="fas fa-robot mr-1" aria-hidden="true"></i>Kunjungan bot</span><b>{{ $angka($bot->sum()) }}</b><button type="button" class="tnt-tautan" data-buka="bot">Tidak ikut dihitung</button></div>
</div>

<div class="dsb-grafik">
    <div>
        <div class="dsb-judul">
            <h3 class="dsb-sub">{{ $bulanan ? 'Kunjungan per bulan' : 'Kunjungan per hari' }}</h3>
            <div class="dsb-legenda"><span style="--w:#2a78d6">Tayangan</span><span style="--w:#eb6834">Pengunjung</span></div>
        </div>
        <div class="dsb-kanvas"><canvas id="pageChart" role="img" aria-label="Grafik tayangan dan pengunjung, {{ $judul }}. Angkanya ada di tab {{ $bulanan ? 'Per bulan' : 'Per hari' }}."></canvas></div>
    </div>
    <div>
        @foreach(['Perangkat' => $perangkat, 'Sistem operasi' => $sistem, 'Browser' => $browser, 'Negara' => $negara] as $nama => $daftar)
            <div>
                <h3 class="dsb-sub mb-1">{{ $nama }}</h3>
                @php
                    $total = max(1, $nama === 'Negara' ? $orang : $daftar->sum('total'));
                @endphp
                @forelse($daftar->take(6) as $r)
                    <div class="dsb-baris"><span>@if(isset($tercatat[$nama]))<i class="{{ $tercatat[$nama][0]($r->nama) }} fa-fw mr-1" aria-hidden="true"></i>@endif{{ $nama === 'Perangkat' ? ($namaPerangkat[$r->nama] ?? Str::headline($r->nama)) : $r->nama }}</span><span class="n">{{ $angka(min(100, round($r->total / $total * 100))) }}%</span><span class="dsb-pita"><i style="width:{{ min(100, $r->total / $total * 100) }}%"></i></span></div>
                @empty
                    <p class="tnt-redup mb-0">{{ isset($tercatat[$nama]) ? 'Belum tercatat pada periode ini.' : 'Belum ada data.' }}</p>
                @endforelse
                @if(($tercatat[$nama][1] ?? null) && $daftar->isNotEmpty())<p class="tnt-redup mb-0 mt-1">Dicatat sejak {{ $tercatat[$nama][1] }}</p>@endif
            </div>
        @endforeach
    </div>
</div>

<div class="tnt-tab" role="tablist" aria-label="Rincian statistik">
    @foreach($tab as $k => [$nama, $n])<button type="button" role="tab" id="dsb-t-{{ $k }}" data-tab="{{ $k }}" aria-controls="dsb-p-{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $nama }}@if($n)<b>{{ $angka($n) }}</b>@endif</button>@endforeach
</div>
@foreach($tab as $k => $t)
    <div class="dsb-panel" role="tabpanel" id="dsb-p-{{ $k }}" data-panel="{{ $k }}" aria-labelledby="dsb-t-{{ $k }}" @if(!$loop->first) hidden @endif>
        @if($k === 'online')
            @if($online->isEmpty())
                <div class="tnt-kosong"><p class="mb-0">Tidak ada pengunjung dalam 5 menit terakhir.</p></div>
            @else
                <div class="dsb-sedang">
                    @foreach(['Browser' => [$browserOnline, $ikonBrowser], 'Sistem operasi' => [$sistemOnline, $ikonSistem]] as $nama => [$daftar, $ikon])
                        <div class="dsb-sistem"><b class="judul">{{ $nama }}</b>@foreach($daftar as $r)<span title="{{ $angka($r->total) }} dari {{ $angka($jumlahOnline) }} pengunjung"><i class="{{ $ikon($r->nama) }}" aria-hidden="true"></i>{{ $r->nama }} <b>{{ round($r->total / $jumlahOnline * 100) ?: '<1' }}%</b></span>@endforeach</div>
                    @endforeach
                </div>
                <div class="dsb-gulung"><table class="tnt-tabel">
                    <thead><tr><th>Halaman yang dibuka</th><th>Lokasi</th><th>Perangkat</th><th>Browser dan sistem</th><th>Datang dari</th><th>Terlihat</th></tr></thead>
                    <tbody>
                    @foreach($online as $v)
                        <tr>
                            <td><div>{{ $v->current_page === '/' ? 'Beranda' : $v->current_page }}</div>@if($perDomain)<span class="tnt-redup">{{ $v->domain }}</span>@endif</td>
                            <td data-label="Lokasi"><div>{{ implode(', ', array_filter([$v->region, $v->country])) ?: 'Tidak diketahui' }}<div class="tnt-redup">{{ $v->ip }}</div></div></td>
                            <td data-label="Perangkat"><div title="{{ $v->user_agent }}">{{ $namaPerangkat[$v->device] ?? Str::headline((string) $v->device) }}</div></td>
                            <td data-label="Browser dan sistem"><div>@php [$br, $os] = [\Leazycms\Web\Support\DeviceDetector::browser($v->user_agent), \Leazycms\Web\Support\DeviceDetector::os($v->user_agent)]; @endphp<i class="{{ $ikonBrowser($br) }} fa-fw mr-1" aria-hidden="true"></i>{{ $br }}<div class="tnt-redup"><i class="{{ $ikonSistem($os) }} fa-fw mr-1" aria-hidden="true"></i>{{ $os }}</div></div></td>
                            <td data-label="Datang dari"><div>{{ !$v->referrer ? 'Langsung' : (($asal = parse_url($v->referrer, PHP_URL_HOST) ?: $v->referrer) === $v->domain ? 'Halaman lain di website ini' : $asal) }}</div></td>
                            <td data-label="Terlihat"><div>{{ \Carbon\Carbon::parse($v->last_seen_at)->locale('id')->diffForHumans() }}</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        @elseif($k === 'bot')
            <p class="tnt-redup mt-2 mb-1">Kunjungan otomatis dipisahkan supaya tayangan, pengunjung, dan yang sedang online lebih mendekati orang sungguhan. Bot hanya dihitung, tidak diblokir.@if($botSejak) Dipisahkan sejak {{ $botSejak }}; angka sebelum tanggal itu masih bercampur dengan bot.@endif</p>
            <div class="dsb-dua">
                @foreach(['dikenal' => ['Bot dikenal', 'Mesin pencari dan alat yang menyebut dirinya bot'], 'menyamar' => ['Diduga bot', 'Mengaku browser biasa, tetapi datang serempak atau tidak bertingkah seperti browser']] as $jenis => [$nama, $arti])
                    <div class="dsb-baris"><span>{{ $nama }}<span class="tnt-redup d-block">{{ $arti }}</span></span><span class="n">{{ $angka($bot->get($jenis, 0)) }}</span><span class="dsb-pita"><i style="width:{{ $bot->get($jenis, 0) / max(1, $bot->sum()) * 100 }}%"></i></span></div>
                @endforeach
            </div>
            @if($botOnline->isNotEmpty())
                <h3 class="dsb-sub mt-3 mb-2">Diduga bot dalam 5 menit terakhir</h3>
                <div class="dsb-gulung"><table class="tnt-tabel">
                    <thead><tr><th>Mengaku sebagai</th><th>Website</th><th>Kunjungan</th><th>Alamat IP</th><th>Halaman berbeda</th><th>Terakhir</th></tr></thead>
                    <tbody>@foreach($botOnline as $b)
                        @php $os = \Leazycms\Web\Support\DeviceDetector::os($b->user_agent); @endphp
                        <tr><td><div title="{{ $b->user_agent }}"><i class="{{ $ikonSistem($os) }} fa-fw mr-1" aria-hidden="true"></i>{{ preg_match('/(Chrome|Firefox|Version)\/(\d+)/', $b->user_agent, $m) ? ($m[1] === 'Version' ? 'Safari' : $m[1]) . ' ' . $m[2] . ' di ' : '' }}{{ $os }}</div></td><td data-label="Website"><div>{{ $b->domain }}</div></td><td data-label="Kunjungan"><div>{{ $angka($b->total) }}</div></td><td data-label="Alamat IP"><div>{{ $angka($b->ip) }}</div></td><td data-label="Halaman berbeda"><div>{{ $angka($b->halaman) }}</div></td><td data-label="Terakhir"><div>{{ \Carbon\Carbon::parse($b->terakhir)->locale('id')->diffForHumans() }}</div></td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        @elseif($k === 'harian')
            <div class="dsb-gulung" style="max-height:420px;overflow-y:auto"><table class="tnt-tabel">
                <thead><tr><th>{{ $bulanan ? 'Bulan' : 'Tanggal' }}</th><th>Tayangan</th><th>Pengunjung</th></tr></thead>
                <tbody>@foreach(array_reverse($deret) as $r)<tr><td>{{ $r['lengkap'] }}</td><td data-label="Tayangan"><div>{{ $angka($r['tayang']) }}</div></td><td data-label="Pengunjung"><div>{{ $angka($r['orang']) }}</div></td></tr>@endforeach</tbody>
            </table></div>
        @else
            @php
                $daftar = ['halaman' => $halaman, 'sumber' => $sumber, 'kata' => $kata, 'website' => $website, 'hilang' => $hilang][$k];
                $puncak = max(1, (int) $daftar->max('total'));
            @endphp
            @if($k === 'hilang' && $daftar->isNotEmpty())<p class="tnt-redup mt-2 mb-1">Alamat yang dibuka pengunjung tetapi tidak ada halamannya. Periksa tautan yang salah atau konten yang sudah dihapus.</p>@endif
            @if($daftar->isNotEmpty())<div class="dsb-dua">@endif
            @forelse($daftar as $r)
                @php
                    $url = match ($k) { 'halaman', 'hilang' => $skema . ($r->domain ?? ($domain ?: request()->getHttpHost())) . '/' . ltrim($r->nama, '/'), 'website' => $skema . $r->nama, default => null };
                    $keterangan = array_filter([($r->judul ?? null) && $r->nama !== '/' ? $r->nama : null, $k !== 'website' && $perDomain ? ($r->domain ?? null) : null, isset($r->orang) ? $angka($r->orang) . ' pengunjung' : null]);
                @endphp
                <div class="dsb-baris">
                    <span>@if($url)<a href="{{ $url }}" target="_blank" rel="noopener" style="color:inherit">{{ $r->judul ?? $r->nama }}</a>@else{{ $r->nama }}@endif @if($keterangan)<span class="tnt-redup d-block">{{ implode(' · ', $keterangan) }}</span>@endif</span>
                    <span class="n">{{ $angka($r->total) }}</span>
                    <span class="dsb-pita"><i style="width:{{ $r->total / $puncak * 100 }}%"></i></span>
                </div>
            @empty
                <div class="tnt-kosong"><p class="mb-0">{{ ['sumber' => 'Belum ada pengunjung yang datang dari website lain.', 'kata' => 'Belum ada pencarian di website ini.', 'hilang' => 'Tidak ada halaman yang hilang pada periode ini.'][$k] ?? 'Belum ada kunjungan pada periode ini.' }}</p></div>
            @endforelse
            @if($daftar->isNotEmpty())</div>@endif
        @endif
    </div>
@endforeach

<script>
(function () {
    var deret = {{ Js::from($deret) }}, percobaan = 0;
    var gambar = function () {
        var el = document.getElementById('pageChart');
        if (!el) return;
        if (typeof Chart === 'undefined') { if (++percobaan < 100) setTimeout(gambar, 100); return; }
        var lama = Chart.getChart(el);
        if (lama) lama.destroy();
        var angka = function (n) { return Number(n).toLocaleString('id-ID'); };
        var garis = function (nama, kunci, warna) {
            return { label: nama, data: deret.map(function (d) { return d[kunci]; }), borderColor: warna, backgroundColor: warna, borderWidth: 2, pointRadius: deret.length === 1 ? 4 : 0, pointHoverRadius: 5, pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2, tension: 0 };
        };
        new Chart(el, {
            type: 'line',
            data: { labels: deret.map(function (d) { return d.label; }), datasets: [garis('Tayangan', 'tayang', '#2a78d6'), garis('Pengunjung', 'orang', '#eb6834')] },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: { callbacks: { title: function (i) { return deret[i[0].dataIndex].lengkap; }, label: function (i) { return ' ' + i.dataset.label + ': ' + angka(i.parsed.y); } } } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#526076', maxRotation: 0, autoSkipPadding: 16 } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#eef2f6' }, ticks: { color: '#526076', precision: 0, maxTicksLimit: 6, callback: angka } }
                }
            }
        });
    };
    gambar();
})();
</script>
