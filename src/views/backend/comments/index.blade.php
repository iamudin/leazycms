@extends('cms::backend.layout.app', ['title' => 'Komentar'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $alamat = fn (string $status) => route('comments', array_filter(['status' => $status, 'cari' => $saring['cari'], 'website' => $saring['website']], fn ($v) => $v !== ''));
    // Teks komentar dari pengunjung: selalu lewat e(), hanya ganti barisnya yang dipertahankan
    $isi = fn ($teks) => nl2br(e(trim(preg_replace('#<br\s*/?>\s*#i', "\n", (string) $teks))));
    $aman = fn ($url) => preg_match('#^https?://#i', (string) $url) ? $url : null;
    $sampah = $saring['status'] === 'sampah';
    $jenis = (new \Leazycms\Web\Models\Post())->getMorphClass();
    $tab = [
        '' => ['Semua', 'fa-comments', '#475569', 'Semua komentar pengunjung, kecuali yang di Sampah', $jumlah->get('publish', 0) + $jumlah->get('draft', 0)],
        'draft' => ['Menunggu', 'fa-clock-o', '#b45309', 'Belum tampil di website. Periksa dulu, lalu tampilkan', $jumlah->get('draft', 0)],
        'publish' => ['Tampil', 'fa-check-circle', '#15803d', 'Sudah terlihat oleh pengunjung', $jumlah->get('publish', 0)],
        'sampah' => ['Sampah', 'fa-trash', '#b42318', 'Komentar yang dihapus. Masih bisa dipulihkan', $jumlah->get('sampah', 0)],
    ];
@endphp
@push('styles')
<style>
    .dft-kepala--komentar { --dft-latar: #e6f6f4; --dft-warna: #0f766e; }
    .kmt { display: grid; grid-template-columns: auto auto minmax(0, 1fr); gap: 0 12px; padding: 16px; border-top: 1px solid #eef2f6; }
    .kmt > .dft-pilih { margin-top: 12px; }
    .kmt-foto { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%; color: #fff; font-weight: 700; }
    .kmt-atas { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: center; }
    .kmt-atas b { font-size: 15px; overflow-wrap: anywhere; }
    .kmt-info { display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 2px; color: var(--tnt-redup); font-size: 13px; overflow-wrap: anywhere; }
    .kmt-info a { color: inherit; } .kmt-info a:hover { color: var(--tnt-utama); }
    .kmt-isi { margin: 10px 0; line-height: 1.6; overflow-wrap: anywhere; max-width: 90ch; }
    .kmt-meta { display: flex; flex-wrap: wrap; gap: 4px 18px; margin: 0 0 10px; padding: 0; list-style: none; font-size: 13px; }
    .kmt-meta b { margin-right: 4px; color: var(--tnt-redup); font-weight: 600; }
    .kmt-balasan { margin: 0 0 10px; padding: 10px 14px; border-radius: 10px; background: #f1f5f9; }
    .kmt-balasan .kmt-isi { margin: 4px 0; }
    .kmt-aksi { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .kmt-aksi .tnt-tombol { min-height: 34px; padding: 6px 12px; font-size: 13px; }
    .kmt-tulis { margin-top: 12px; max-width: 720px; }
    .kmt-tulis > div { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 8px; }
    .kmt-tampil { color: #15803d; } .kmt-hapus { color: #b42318; }
    @media (max-width: 767px) { .kmt { grid-template-columns: auto minmax(0, 1fr); } .kmt-foto { display: none; } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('comments.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--komentar"><i class="fa fa-comments" aria-hidden="true"></i><div><h1>Komentar</h1><div class="tnt-redup">Periksa, balas, dan atur komentar pengunjung</div></div></div>
    </div>
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('comments') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari nama, email, atau isi komentar" aria-label="Cari komentar" autocomplete="off"></div>
            @if($website)
                <select name="website" class="tnt-isian" aria-label="Website"><option value="">Semua website</option>@foreach($website as $id => $domain)<option value="{{ $id }}" @selected($saring['website'] === (string) $id)>{{ $domain }}</option>@endforeach</select>
            @endif
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])
                    <a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>
                @endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($komentar->isEmpty())
                <div class="tnt-kosong"><i class="fa {{ $tab[$saring['status']][1] }} dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '' || $saring['website'] !== '')<p>Tidak ada komentar yang cocok.</p><a data-muat data-bersihkan href="{{ route('comments') }}" class="tnt-tombol">Hapus saringan</a>
                    @else<p>{{ ['' => 'Belum ada komentar.', 'draft' => 'Tidak ada komentar yang menunggu diperiksa.', 'publish' => 'Belum ada komentar yang tampil.', 'sampah' => 'Sampah kosong.'][$saring['status']] }}</p>@endif
                </div>
            @else
                <label class="dft-semua" style="padding-top:12px"><input type="checkbox" class="dft-pilih" data-pilih-semua> Pilih semua di halaman ini</label>
                <div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih"><b></b>
                    @if($sampah)
                        <button type="button" class="tnt-tombol" data-aksi="pulihkan"><i class="fa fa-undo" aria-hidden="true"></i> Pulihkan</button>
                        <button type="button" class="tnt-tombol kmt-hapus" data-aksi="buang" data-tanya="Hapus permanen :n komentar?" data-teks="Balasannya ikut terhapus dan tidak bisa dikembalikan."><i class="fa fa-trash" aria-hidden="true"></i> Hapus permanen</button>
                    @else
                        <button type="button" class="tnt-tombol" data-aksi="publish" data-untuk="draft" data-alasan="Semua yang dipilih sudah tampil"><i class="fa fa-eye kmt-tampil" aria-hidden="true"></i> Tampilkan</button>
                        <button type="button" class="tnt-tombol" data-aksi="draft" data-untuk="publish" data-alasan="Semua yang dipilih sudah disembunyikan"><i class="fa fa-eye-slash" aria-hidden="true"></i> Sembunyikan</button>
                        <button type="button" class="tnt-tombol kmt-hapus" data-aksi="hapus" data-tanya="Pindahkan :n komentar ke Sampah?" data-teks="Balasannya ikut dipindahkan. Masih bisa dipulihkan dari tab Sampah."><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
                    @endif
                </div>
                @foreach($komentar as $k)
                    @php
                        $post = $k->commentable_type === $jenis ? $konten->get($k->commentable_id) : null;
                        $nama = trim((string) $k->name) ?: 'Tanpa nama';
                        $tampil = $k->status === 'publish';
                        $meta = is_array($k->comment_meta) ? array_filter($k->comment_meta, fn ($v) => is_scalar($v) && (string) $v !== '') : [];
                        $asal = $aman($k->reference);
                    @endphp
                    <article class="kmt dft-baris" data-baris>
                        <input type="checkbox" class="dft-pilih" value="{{ $k->id }}" data-keadaan="{{ $k->status }}" aria-label="Pilih komentar {{ $nama }}">
                        <span class="kmt-foto" style="background:{{ ['#2563eb', '#0f766e', '#b45309', '#7c3aed', '#be185d', '#475569'][crc32($nama) % 6] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
                        <div>
                            <div class="kmt-atas"><b>{{ $nama }}</b>@if(!$sampah)<span class="tnt-cap {{ $tampil ? 'tnt-cap--active' : 'tnt-cap--suspended' }}">{{ $tampil ? 'Tampil' : 'Menunggu' }}</span>@endif<span class="tnt-redup" title="{{ $k->created_at?->translatedFormat('j F Y, H:i') }}">{{ $k->created_at?->locale('id')->diffForHumans() }}</span></div>
                            <div class="kmt-info">
                                @if($k->email)<a href="mailto:{{ $k->email }}"><i class="fa fa-envelope-o" aria-hidden="true"></i> {{ $k->email }}</a>@endif
                                @if($aman($k->link))<a href="{{ $k->link }}" target="_blank" rel="noopener noreferrer nofollow"><i class="fa fa-link" aria-hidden="true"></i> {{ Str::limit($k->link, 50) }}</a>@endif
                                @if($k->ip)<span title="Alamat IP pengirim">IP {{ $k->ip }}</span>@endif
                            </div>
                            <div class="kmt-info">
                                <span><i class="fa fa-file-text-o" aria-hidden="true"></i> Pada @if($asal)<a href="{{ $asal }}" target="_blank" rel="noopener noreferrer"><strong>{{ $post?->title ?: Str::limit($asal, 70) }}</strong></a>@else<strong>{{ $post?->title ?: 'halaman yang sudah tidak ada' }}</strong>@endif @if($post?->deleted_at)(di Sampah)@endif</span>
                                @if($website)<span><i class="fa fa-globe" aria-hidden="true"></i> {{ $k->tenant->domain ?? 'Website utama' }}</span>@endif
                            </div>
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
                @endforeach
                @if($komentar->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $komentar->firstItem() }}–{{ $komentar->lastItem() }} dari {{ $komentar->total() }}</span>{{ $komentar->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft');
    if (!akar || akar.dataset.siapKomentar) return;
    akar.dataset.siapKomentar = '1';
    var buka = function (baris, ya) {
        var f = baris.querySelector('.kmt-tulis');
        f.hidden = !ya;
        baris.querySelector('[data-balas]').setAttribute('aria-expanded', ya);
        if (ya) f.elements.content.focus();
    };
    $(akar).on('click', '[data-balas]', function () { var b = this.closest('.kmt'); buka(b, b.querySelector('.kmt-tulis').hidden); });
    $(akar).on('click', '[data-batal]', function () { buka(this.closest('.kmt'), false); });
    $(akar).on('submit', '.kmt-tulis', function (e) {
        e.preventDefault();
        var f = this, t = f.querySelector('[type=submit]');
        if (t.disabled) return;
        t.disabled = true;
        akar.kirim(f.action, { content: f.elements.content.value }).done(function (r) { notif(r.message, 'success'); akar.muat(); }).fail(akar.gagal).always(function () { t.disabled = false; });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
