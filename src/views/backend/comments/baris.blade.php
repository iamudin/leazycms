{{-- Satu komentar beserta balasannya. $ringkas: di jendela komentar satu tulisan, tanpa kotak pilih dan judul tulisan --}}
@php
    // Teks komentar dari pengunjung: selalu lewat e(), hanya ganti barisnya yang dipertahankan
    $isi = fn ($teks) => nl2br(e(trim(preg_replace('#<br\s*/?>\s*#i', "\n", (string) $teks))));
    $aman = fn ($url) => preg_match('#^https?://#i', (string) $url) ? $url : null;
    $ringkas = $ringkas ?? false;
    $nama = trim((string) $k->name) ?: 'Tanpa nama';
    $tampil = $k->status === 'publish';
    $meta = is_array($k->comment_meta) ? array_filter($k->comment_meta, fn ($v) => is_scalar($v) && (string) $v !== '') : [];
    $asal = $aman($k->reference);
@endphp
<article class="kmt dft-baris {{ $ringkas ? 'kmt--ringkas' : '' }}" data-baris>
    @if(!$ringkas)<input type="checkbox" class="dft-pilih" value="{{ $k->id }}" data-keadaan="{{ $k->status }}" aria-label="Pilih komentar {{ $nama }}">@endif
    <span class="kmt-foto" style="background:{{ ['#2563eb', '#0f766e', '#b45309', '#7c3aed', '#be185d', '#475569'][crc32($nama) % 6] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
    <div>
        <div class="kmt-atas"><b>{{ $nama }}</b>@if(!$sampah)<span class="tnt-cap {{ $tampil ? 'tnt-cap--active' : 'tnt-cap--suspended' }}">{{ $tampil ? 'Tampil' : 'Menunggu' }}</span>@endif<span class="tnt-redup" title="{{ $k->created_at?->translatedFormat('j F Y, H:i') }}">{{ $k->created_at?->locale('id')->diffForHumans() }}</span></div>
        <div class="kmt-info">
            @if($k->email)<a href="mailto:{{ $k->email }}"><i class="fa fa-envelope-o" aria-hidden="true"></i> {{ $k->email }}</a>@endif
            @if($aman($k->link))<a href="{{ $k->link }}" target="_blank" rel="noopener noreferrer nofollow"><i class="fa fa-link" aria-hidden="true"></i> {{ Str::limit($k->link, 50) }}</a>@endif
            @if($k->ip)<span title="Alamat IP pengirim">IP {{ $k->ip }}</span>@endif
        </div>
        @if(!$ringkas)
        <div class="kmt-info">
            <span><i class="fa fa-file-text-o" aria-hidden="true"></i> Pada @if($asal)<a href="{{ $asal }}" target="_blank" rel="noopener noreferrer"><strong>{{ $post?->title ?: Str::limit($asal, 70) }}</strong></a>@else<strong>{{ $post?->title ?: 'halaman yang sudah tidak ada' }}</strong>@endif @if($post?->deleted_at)(di Sampah)@endif</span>
            @if($website)<span><i class="fa fa-globe" aria-hidden="true"></i> {{ $k->tenant->domain ?? 'Website utama' }}</span>@endif
        </div>
        @endif
        <div class="kmt-isi">{!! $isi($k->content) !!}</div>
        @if($meta)
            <ul class="kmt-meta">@foreach($meta as $kunci => $nilai)<li><b>{{ Str::headline($kunci) }}:</b>@if(preg_match('#^/(media|storage)/#', (string) $nilai))<a href="{{ $nilai }}" target="_blank" rel="noopener"><i class="fa fa-paperclip" aria-hidden="true"></i> Buka lampiran</a>@else{{ $nilai }}@endif</li>@endforeach</ul>
        @endif
        @foreach($k->childs as $b)
            <div class="kmt-balasan">
                <div class="kmt-atas"><i class="fa fa-reply tnt-redup" aria-hidden="true"></i><b>{{ $b->name ?: 'Tanpa nama' }}</b>@if($b->user_id)<span class="tnt-cap tnt-cap--maintenance">Pengelola</span>@endif @if($b->status !== 'publish')<span class="tnt-cap tnt-cap--suspended">Belum tampil</span>@endif<span class="tnt-redup">{{ $b->created_at?->locale('id')->diffForHumans() }}</span></div>
                <div class="kmt-isi">{!! $isi($b->content) !!}</div>
                @if(!$sampah)
                    <button type="button" class="tnt-tautan" data-aksi="{{ $b->status === 'publish' ? 'draft' : 'publish' }}" data-id="{{ $b->id }}">{{ $b->status === 'publish' ? 'Sembunyikan' : 'Tampilkan' }}</button> &nbsp;
                    <button type="button" class="tnt-tautan kmt-hapus" data-aksi="hapus" data-id="{{ $b->id }}" data-tanya="Hapus balasan ini?" data-teks="Balasan tidak akan terlihat lagi di website.">Hapus</button>
                @endif
            </div>
        @endforeach
        <div class="kmt-aksi">
            @if($sampah)
                <button type="button" class="tnt-tombol" data-aksi="pulihkan" data-id="{{ $k->id }}"><i class="fa fa-undo" aria-hidden="true"></i> Pulihkan</button>
                <button type="button" class="tnt-tombol kmt-hapus" data-aksi="buang" data-id="{{ $k->id }}" data-tanya="Hapus permanen komentar ini?" data-teks="Balasannya ikut terhapus dan tidak bisa dikembalikan."><i class="fa fa-trash" aria-hidden="true"></i> Hapus permanen</button>
            @else
                <button type="button" class="tnt-tombol" data-aksi="{{ $tampil ? 'draft' : 'publish' }}" data-id="{{ $k->id }}">@if($tampil)<i class="fa fa-eye-slash" aria-hidden="true"></i> Sembunyikan @else<i class="fa fa-eye kmt-tampil" aria-hidden="true"></i> Tampilkan @endif</button>
                <button type="button" class="tnt-tombol" data-balas aria-expanded="false"><i class="fa fa-reply" style="color:#2563eb" aria-hidden="true"></i> Balas</button>
                <button type="button" class="tnt-tombol kmt-hapus" data-aksi="hapus" data-id="{{ $k->id }}" data-tanya="Pindahkan komentar ini ke Sampah?" data-teks="{{ $k->childs->isNotEmpty() ? 'Balasannya ikut dipindahkan. ' : '' }}Masih bisa dipulihkan dari tab Sampah."><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
            @endif
        </div>
        @if(!$sampah)
            <form class="kmt-tulis" action="{{ route('comments.balas', $k->id) }}" hidden>
                <textarea class="tnt-isian" name="content" maxlength="1000" placeholder="Tulis balasan untuk {{ $nama }}" aria-label="Balasan untuk {{ $nama }}"></textarea>
                <div><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-paper-plane" aria-hidden="true"></i> {{ $tampil ? 'Kirim balasan' : 'Kirim dan tampilkan' }}</button><button type="button" class="tnt-tombol" data-batal>Batal</button><span class="tnt-redup">{{ $tampil ? 'Balasan langsung tampil di website.' : 'Komentarnya ikut ditampilkan di website.' }}</span></div>
            </form>
        @endif
    </div>
</article>
