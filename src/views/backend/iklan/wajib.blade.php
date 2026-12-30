@php
    use Leazycms\Web\Support\AdsensePages;
    $kurang = AdsensePages::kurang($wajib);
    $jumlahWajib = count(array_filter($wajib, fn ($h) => $h['wajib']));
    $belumAda = array_filter($wajib, fn ($h) => $h['keadaan'] === 'belum');
    $cap = ['siap' => ['Sudah terbit', 'active'], 'draf' => ['Draf, belum terbit', 'suspended'], 'isian' => ['Belum lengkap', 'suspended'], 'pendek' => ['Isinya terlalu pendek', 'suspended'], 'tertutup' => ['Tidak bisa dibaca umum', 'suspended'], 'belum' => ['Belum ada', 'inactive']];
    $saran = ['isian' => 'Ganti bagian yang bertanda [Isi …] dengan data Anda.', 'pendek' => 'Tambahkan penjelasannya, minimal beberapa kalimat.', 'tertutup' => 'Hapus PIN atau pengalihan alamatnya.', 'draf' => 'Baca dulu isinya, lalu terbitkan.'];
@endphp
<div class="ads-wajib" data-siap="{{ $kurang ? 0 : 1 }}">
    <h2><i class="fa fa-file-text" style="color:#15803d" aria-hidden="true"></i> Halaman wajib <span class="tnt-cap tnt-cap--{{ $kurang ? 'inactive' : 'active' }}">{{ $jumlahWajib - count($kurang) }} dari {{ $jumlahWajib }} siap</span></h2>
    <p class="tnt-redup">Google memeriksa halaman ini saat meninjau website. Iklan baru bisa dinyalakan setelah semua yang wajib terbit.</p>
    @if($mati)
        <p class="set-peringatan">Menu Halaman dimatikan untuk website ini, jadi halamannya belum bisa dibuat. Hubungi admin utama.</p>
    @endif
    @if($belumAda && $identitas && !$mati)
        <p class="set-peringatan">Isi dulu {{ collect($identitas)->join(', ', ' dan ') }} di <a wire:navigate href="{{ route('profile') }}">Identitas Website</a> supaya draf yang dibuat langsung lengkap.</p>
    @endif
    <ul class="ads-hal">
        @foreach($wajib as $k => $h)
            <li>
                <div class="ads-hal-teks">
                    <b>{{ $h['judul'] }}</b>@unless($h['wajib']) <span class="tnt-redup">(disarankan)</span>@endunless
                    <span class="tnt-cap tnt-cap--{{ !$h['wajib'] && $h['keadaan'] === 'belum' ? 'biasa' : $cap[$h['keadaan']][1] }}">{{ $cap[$h['keadaan']][0] }}</span>
                    <small class="tnt-redup">@if($h['post'] && \Illuminate\Support\Str::lower($h['post']->title) !== \Illuminate\Support\Str::lower($h['judul']))Memakai halaman “{{ $h['post']->title }}”. @endif{{ $saran[$h['keadaan']] ?? $h['ket'] . '.' }}</small>
                </div>
                @unless($mati)
                    <div class="tnt-aksi">
                        @if($h['post'])
                            @if($h['keadaan'] === 'siap')<a class="tnt-tombol" href="{{ url($h['post']->url) }}" target="_blank" rel="noopener"><i class="fa fa-eye" style="color:#0f766e" aria-hidden="true"></i> Lihat</a>@endif
                            <a class="tnt-tombol" wire:navigate href="{{ route('page.edit', $h['post']->id) }}"><i class="fa fa-pencil" style="color:#2563eb" aria-hidden="true"></i> {{ $h['keadaan'] === 'siap' ? 'Ubah' : 'Periksa isi' }}</a>
                            @if($h['keadaan'] === 'draf')<button type="button" class="tnt-tombol tnt-tombol--utama" data-hal="terbitkan" data-kunci="{{ $k }}" data-judul="{{ $h['judul'] }}">Terbitkan</button>@endif
                        @else
                            <button type="button" class="tnt-tombol" data-hal="buat" data-kunci="{{ $k }}"><i class="fa fa-plus" style="color:#15803d" aria-hidden="true"></i> Buatkan draf</button>
                        @endif
                        @if($h['keadaan'] !== 'siap' && $pilihan->isNotEmpty())<button type="button" class="tnt-tombol" data-hal="buka-pilihan" aria-expanded="false">Pilih yang sudah ada</button>@endif
                    </div>
                    @if($h['keadaan'] !== 'siap' && $pilihan->isNotEmpty())
                        <div class="ads-hal-pilih" hidden>
                            <select class="tnt-isian" data-abaikan data-kunci="{{ $k }}" aria-label="Halaman untuk {{ $h['judul'] }}"><option value="">Pilih halaman…</option>@foreach($pilihan as $p)<option value="{{ $p->id }}" >{{ $p->title }}{{ $p->status === 'publish' ? '' : ' (draf)' }}</option>@endforeach</select>
                        </div>
                    @endif
                @endunless
            </li>
        @endforeach
    </ul>
    @if(count($belumAda) > 1 && !$mati)
        <button type="button" class="tnt-tombol tnt-tombol--utama" data-hal="buat" data-kunci=""><i class="fa fa-magic" aria-hidden="true"></i> Buatkan draf {{ count($belumAda) }} halaman</button>
        <p class="tnt-redup mb-0" style="margin-top:8px">Drafnya diisi dari Identitas Website dan belum terlihat pengunjung sampai Anda menerbitkannya.</p>
    @endif
</div>
