{{-- Isi panel "Kondisi platform", dimuat menyusul setelah dashboard terbuka. Data dari PlatformPulse. --}}
@php
    $angkaId = fn ($n) => number_format((float) $n, 0, ',', '.');
    $kapan = fn ($w) => \Carbon\Carbon::parse($w)->locale('id');
    $beda = fn ($kini, $lalu) => $kini === $lalu ? 'Sama dengan minggu lalu' : $angkaId(abs($kini - $lalu)) . ($kini > $lalu ? ' lebih banyak' : ' lebih sedikit') . ' dari minggu lalu';
    $rupa = [
        'serangan' => ['fa-bolt', '#b42318', '#fdecea'],
        'bahaya' => ['fa-bug', '#b42318', '#fdecea'], 'negara' => ['fa-globe', '#b42318', '#fdecea'], 'akun' => ['fa-user-secret', '#b42318', '#fdecea'], 'masuk' => ['fa-key', '#b42318', '#fdecea'], 'ditolak' => ['fa-ban', '#b42318', '#fdecea'],
        'konten' => ['fa-file-text-o', '#b45309', '#fef3e0'], 'tinjau' => ['fa-clock-o', '#b45309', '#fef3e0'], 'penuh' => ['fa-hdd-o', '#0369a1', '#e4f4fd'],
        'belum' => ['fa-moon-o', '#475569', '#eef2f6'], 'lama' => ['fa-moon-o', '#475569', '#eef2f6'],
    ];
    $mendesak = collect($temuan)->where('tingkat', 1)->count();
@endphp
<div class="dsb-kepala">
    <div class="dsb-nama dsb-w7"><i class="fa fa-heartbeat" aria-hidden="true"></i><div><h2>Kondisi platform</h2><span class="tnt-redup">7 hari terakhir, tanpa akun demo. Diperbarui pukul {{ $kapan($waktu)->format('H:i') }}</span></div></div>
    <button type="button" class="tnt-tombol" data-segar><i class="fa fa-refresh" aria-hidden="true"></i> Perbarui</button>
</div>
<div class="plf-angka">
    <div><span class="tnt-redup">Tenant aktif</span><b>{{ $angkaId($angka['aktif']) }}</b><span class="tnt-redup">dari {{ $angkaId($angka['tenant']) }} tenant</span></div>
    <div><span class="tnt-redup">Tenant baru</span><b>{{ $angkaId($angka['baru']) }}</b><span class="tnt-redup">{{ $beda($angka['baru'], $angka['baruLalu']) }}</span></div>
    <div><span class="tnt-redup">Konten baru</span><b>{{ $angkaId($angka['konten']) }}</b><span class="tnt-redup">{{ $beda($angka['konten'], $angka['kontenLalu']) }}</span></div>
    <div><span class="tnt-redup">Perlu perhatian</span><b @if($mendesak) style="color:#b42318" @endif>{{ count($temuan) }}</b><span class="tnt-redup">{{ $mendesak ? $mendesak . ' mencurigakan' : 'Tidak ada yang mencurigakan' }}</span></div>
</div>
<div class="plf-dua">
    <div class="plf-kiri">
        <h3>Perlu perhatian</h3>
        @forelse($temuan as $t)
            @if($loop->index === 6)<details class="plf-sisa"><summary>{{ $loop->count - 6 }} lagi</summary>@endif
            <div class="plf-temuan">
                <i class="fa {{ $rupa[$t['jenis']][0] }}" style="color:{{ $rupa[$t['jenis']][1] }};background:{{ $rupa[$t['jenis']][2] }}" aria-hidden="true"></i>
                <div>@if($t['tenant'] !== null)<b>{{ $t['tenant'] }}</b> @endif<span>{{ $t['teks'] }}</span>
                    @if($t['daftar'])<details><summary>Lihat daftarnya</summary>@foreach($t['daftar'] as [$n, $u])<a wire:navigate href="{{ $u }}">{{ $n }}</a>@endforeach</details>@endif
                </div>
                <a wire:navigate href="{{ $t['url'] }}" class="tnt-tombol" aria-label="Periksa: {{ $t['tenant'] ?? $t['teks'] }}">Periksa</a>
            </div>
            @if($loop->last && $loop->count > 6)</details>@endif
        @empty
            <p class="plf-kosong"><i class="fa fa-check-circle" aria-hidden="true"></i> Semua baik. Tidak ada yang perlu ditangani.</p>
        @endforelse
    </div>
    <div class="plf-kanan">
        <div class="tnt-tab" role="tablist">
            @foreach(['terbaru' => 'Aktivitas', 'ancaman' => 'Ancaman luar', 'teratas' => 'Paling aktif', 'pendaftar' => 'Pendaftar baru', 'akun' => 'Perubahan akun'] as $k => $n)<button type="button" role="tab" data-tab="{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $n }}@if($k === 'ancaman' && $ancaman['mendesak'])<span class="plf-titik" title="Ada yang mendesak"></span>@endif</button>@endforeach
        </div>
        <div role="tabpanel" data-panel="terbaru">
            @forelse($terbaru as $a)
                <div class="plf-baris"><div><a wire:navigate href="{{ route('tenant.edit', $a['id']) }}#akun"><b>{{ $a['tenant'] }}</b></a> <span>{{ $a['aksi'] }}@if($a['data'] !== ''): {{ $a['data'] }}@endif</span><span class="d-block tnt-redup">{{ implode(' · ', array_filter([$a['siapa'], $a['lokasi'] ?? null, $a['ip'] ? 'IP ' . $a['ip'] : null])) }}</span></div><time class="tnt-redup" title="{{ $kapan($a['waktu'])->translatedFormat('j F Y, H:i') }}">{{ $kapan($a['waktu'])->diffForHumans() }}</time></div>
            @empty <p class="plf-kosong">Belum ada aktivitas tenant dalam 7 hari terakhir.</p> @endforelse
        </div>
        <div role="tabpanel" data-panel="teratas" hidden>
            @forelse($teratas as $t)
                <div class="plf-baris"><div><a wire:navigate href="{{ route('tenant.edit', $t['id']) }}#akun"><b>{{ $t['nama'] }}</b></a><span class="d-block tnt-redup">{{ implode(' · ', array_filter([$t['domain'], $t['lokasi']])) }}</span></div><div class="plf-hitung"><b>{{ $angkaId($t['aksi']) }}</b> tindakan<span class="d-block tnt-redup">{{ $angkaId($t['konten']) }} konten, {{ $angkaId($t['orang']) }} pengunjung</span></div></div>
            @empty <p class="plf-kosong">Belum ada tenant yang aktif dalam 7 hari terakhir.</p> @endforelse
        </div>
        <div role="tabpanel" data-panel="pendaftar" hidden>
            @forelse($pendaftar as $p)
                <div class="plf-baris"><div><a wire:navigate href="{{ route('tenant.edit', $p['id']) }}#akun"><b>{{ $p['nama'] }}</b></a> <span class="tnt-redup">{{ $p['domain'] }}</span>@include('cms::backend.tenants.asal', ['asal' => $p['asal']])</div><time class="tnt-redup" title="{{ $kapan($p['waktu'])->translatedFormat('j F Y, H:i') }}">{{ $kapan($p['waktu'])->diffForHumans() }}</time></div>
            @empty <p class="plf-kosong">Belum ada tenant.</p> @endforelse
        </div>
        <div role="tabpanel" data-panel="akun" hidden>
            @forelse($akun as $a)
                <div class="plf-baris"><div>@if($a['id'])<a wire:navigate href="{{ route('tenant.edit', $a['id']) }}#akun"><b>{{ $a['tenant'] }}</b></a>@else<b>Akun tidak ditemukan</b>@endif <span>{{ $a['aksi'] }}</span><span class="d-block tnt-redup">{{ implode(' · ', array_filter([$a['akun'] ? 'Akun ' . $a['akun'] : null, $a['lokasi'], $a['ip'] ? 'IP ' . $a['ip'] : null])) }}</span>@if($a['peta'])<a href="{{ $a['peta'] }}" target="_blank" rel="noopener noreferrer"><i class="fa fa-map-marker" aria-hidden="true"></i> Lihat lokasi GPS</a>@elseif($a['gps'])<span class="d-block tnt-redup">GPS: {{ lcfirst($a['gps']) }}</span>@endif</div><time class="tnt-redup" title="{{ $kapan($a['waktu'])->translatedFormat('j F Y, H:i') }}">{{ $kapan($a['waktu'])->diffForHumans() }}</time></div>
            @empty <p class="plf-kosong">Tidak ada reset password atau perubahan akun dalam 7 hari terakhir.</p> @endforelse
            <a wire:navigate href="{{ route('panel.logs', ['hari' => 'semua', 'status' => 'akun']) }}" class="d-inline-block mt-2">Lihat semua di Log</a>
        </div>
        <div role="tabpanel" data-panel="ancaman" hidden>@include('cms::backend.dashboard-ancaman')</div>
    </div>
</div>
