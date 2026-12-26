@php
    $domainKini = get_option('parked_domain');
    $statusDomain = get_option('parked_domain_status');
    $sejak = get_option('parked_domain_verified_at');
    $hostUtama = parse_url(config('app.url'), PHP_URL_HOST);
    $catatan = [
        ['TXT', '_webprofile', 'wp-domain-verification=' . get_option('parked_domain_token'), 'Wajib. Bukti bahwa domain ini milik Anda.'],
        ['A', '@', request()->server('SERVER_ADDR') ?? (gethostbyname($hostUtama) ?: 'IP server'), 'Mengarahkan domain ke server.'],
        ['CNAME', 'www', $hostUtama, 'Mengarahkan alamat www.'],
    ];
@endphp
@if($domainKini && $statusDomain === 'verified')
    <p class="set-peringatan" style="background:#e7f6ec;color:#17683a"><i class="fa fa-check-circle" aria-hidden="true"></i> <strong>{{ $domainKini }}</strong> sudah aktif{{ $sejak ? ' sejak ' . $sejak : '' }}.</p>
@elseif($domainKini && $statusDomain === 'failed')
    <p class="set-peringatan"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Catatan TXT belum ditemukan. Periksa pengaturan DNS, lalu klik Periksa domain lagi.</p>
@endif
<div class="tnt-kolom"><label for="set-bawaan">Alamat bawaan</label><input class="tnt-isian" id="set-bawaan" value="{{ tenant()->domain ?? request()->getHost() }}" readonly style="background:#f8fafc"><p class="tnt-redup">Setelah domain sendiri aktif, pengunjung alamat ini otomatis dialihkan.</p></div>
<h3><i class="fa fa-list-ol" style="color:#0f766e" aria-hidden="true"></i>1. Tambahkan catatan DNS</h3>
<p class="tnt-redup">Buka pengaturan DNS di tempat Anda membeli domain, lalu tambahkan tiga catatan ini.</p>
<div style="overflow-x:auto" class="mb-3"><table class="set-dns"><thead><tr><th>Jenis</th><th>Nama</th><th>Isi</th><th>Kegunaan</th></tr></thead><tbody>
    @foreach($catatan as [$jenisDns, $namaDns, $isiDns, $guna])<tr><td><strong>{{ $jenisDns }}</strong></td><td><code>{{ $namaDns }}</code></td><td><code>{{ $isiDns }}</code> <button type="button" class="tnt-tautan" data-salin-teks="{{ $isiDns }}">Salin</button></td><td>{{ $guna }}</td></tr>@endforeach
</tbody></table></div>
<h3><i class="fa fa-check" style="color:#0f766e" aria-hidden="true"></i>2. Periksa domain</h3>
<div class="tnt-kolom"><label for="input_parked_domain">Domain Anda</label><div class="tnt-gabung"><input class="tnt-isian" id="input_parked_domain" name="parked_domain" value="{{ $domainKini }}" placeholder="namasekolah.sch.id" autocomplete="off"><button type="button" class="tnt-tombol" id="btn-verify-domain"><i class="fa fa-shield" style="color:#0f766e" aria-hidden="true"></i> <span>Periksa domain</span></button></div><p class="tnt-redup">Tulis tanpa https:// dan bukan subdomain dari {{ $hostUtama }}. Untuk kembali ke alamat bawaan, kosongkan lalu simpan.</p></div>
