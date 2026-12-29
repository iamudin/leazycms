@extends('cms::backend.layout.app', ['title' => 'Polling'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $alamat = fn (string $status) => route('polling', array_filter(['status' => $status, 'cari' => $saring['cari'], 'website' => $saring['website']], fn ($v) => $v !== ''));
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $tab = [
        '' => ['Semua', 'fa-bar-chart', '#475569', 'Semua polling', $jumlah->sum()],
        'publish' => ['Tampil', 'fa-check-circle', '#15803d', 'Pengunjung bisa memilih', $jumlah->get('publish', 0)],
        'draft' => ['Draf', 'fa-pencil', '#b45309', 'Tidak terlihat oleh pengunjung', $jumlah->get('draft', 0)],
    ];
@endphp
@push('styles')
<style>
    .dft-kepala--polling { --dft-latar: #fff1e0; --dft-warna: #c2570c; }
    .pol-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 360px), 1fr)); gap: 16px; padding: 16px; }
    .pol { display: flex; flex-direction: column; padding: 18px; border: 1px solid var(--tnt-garis); border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
    .pol:hover { border-color: #94a3b8; box-shadow: 0 8px 22px rgba(15, 23, 42, .08); }
    .pol h2 { flex: 1; min-width: 0; margin: 0; font-size: 16px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; }
    .pol h2 a { color: inherit; } .pol h2 a:hover { color: var(--tnt-utama); }
    .pol-atas { display: flex; gap: 12px; align-items: flex-start; }
    .pol-suara { margin: 10px 0 14px; color: var(--tnt-redup); font-size: 13px; }
    .pol-suara strong { color: var(--tnt-teks); font-size: 22px; font-variant-numeric: tabular-nums; }
    .pol-tengah { flex: 1; margin-bottom: 16px; }
    .pol-kaki { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding-top: 14px; border-top: 1px solid #eef2f6; }
    .pol-kunci { min-width: 0; font-size: 13px; color: var(--tnt-redup); overflow-wrap: anywhere; }
    .pol-kunci code { color: #475569; }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('polling.tindak') }}">
    @include('cms::backend.layout.error')
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--polling"><i class="fa fa-bar-chart" aria-hidden="true"></i><div><h1>Polling</h1><div class="tnt-redup">Tanya pendapat pengunjung dan lihat hasilnya</div></div></div>
        <div class="tnt-aksi">
            @if($bawaan)<form method="post" action="{{ route('polling.generate_default') }}" class="m-0">@csrf<button type="submit" class="tnt-tombol" title="Template ini menyediakan {{ $bawaan }} polling siap pakai yang belum dibuat"><i class="fa fa-magic" style="color:#7c3aed" aria-hidden="true"></i> Buat polling bawaan template</button></form>@endif
            <a wire:navigate href="{{ route('polling.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Buat polling</a>
        </div>
    </div>
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('polling') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari pertanyaan atau kata kunci" aria-label="Cari polling" autocomplete="off"></div>
            @if($website)<select name="website" class="tnt-isian" aria-label="Website"><option value="">Semua website</option>@foreach($website as $id => $domain)<option value="{{ $id }}" @selected($saring['website'] === (string) $id)>{{ $domain }}</option>@endforeach</select>@endif
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])
                    <a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>
                @endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($polling->isEmpty())
                <div class="tnt-kosong"><i class="fa fa-bar-chart dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '' || $saring['website'] !== '')<p>Tidak ada polling yang cocok.</p><a data-muat data-bersihkan href="{{ route('polling') }}" class="tnt-tombol">Hapus saringan</a>
                    @elseif($saring['status'] !== '')<p>Tidak ada polling di sini.</p>
                    @else<p>Belum ada polling. Buat satu pertanyaan dengan beberapa pilihan jawaban.</p><a wire:navigate href="{{ route('polling.create') }}" class="tnt-tombol tnt-tombol--utama">Buat polling</a>@endif
                </div>
            @else
                <div class="pol-kisi">
                @foreach($polling as $p)
                    @php
                        $total = $p->options->sum('responses_count');
                        $kode = '{' . "{ polling_form('{$p->keyword}') }" . '}';
                        $akhir = $p->options->max('responses_max_created_at');
                        $letak = \Leazycms\Web\Support\PollingPlacement::class;
                        $tampil = $letak::untuk($p);
                    @endphp
                    <article class="pol" data-baris>
                        <div class="pol-atas"><h2><a wire:navigate href="{{ route('polling.edit', $p->id) }}">{{ $p->title }}</a></h2>
                            <label class="pos-saklar" title="Klik untuk mengubah status"><input type="checkbox" data-id="{{ $p->id }}" @checked($p->status === 'publish') aria-label="Tampilkan polling {{ $p->title }}"><span></span><b>{{ $p->status === 'publish' ? 'Tampil' : 'Draf' }}</b></label></div>
                        <div class="pol-suara"><strong>{{ $angka($total) }}</strong> suara @if($akhir)· terakhir {{ \Carbon\Carbon::parse($akhir)->locale('id')->diffForHumans() }}@endif @if($website)<br><i class="fa fa-globe" aria-hidden="true"></i> {{ $p->tenant->domain ?? 'Website utama' }}@endif</div>
                        <div class="pol-tengah">@include('cms::backend.polling.hasil')</div>
                        <div class="pol-kaki">
                            <div class="pol-kunci">@if($p->status === 'publish')Tampil di: <strong>{{ $letak::TEMPAT[$tampil] ?? 'Diatur template' }}</strong>@else Belum tampil @endif</div>
                            <div class="tnt-aksi">
                                <a wire:navigate href="{{ route('polling.edit', $p->id) }}" class="tnt-tombol"><i class="fa fa-pencil" style="color:#2563eb" aria-hidden="true"></i> Ubah</a>
                                <div class="dropdown">
                                    <button type="button" class="tnt-tombol tnt-tombol--ikon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Aksi lain untuk {{ $p->title }}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if($p->status === 'publish')
                                            <a class="dropdown-item" href="{{ $letak::lihat($p) }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i> Lihat di website</a>
                                            <button type="button" class="dropdown-item" data-salin="{{ $letak::alamat($p) }}"><i class="fa fa-link" aria-hidden="true"></i> Salin tautan</button>
                                        @endif
                                        <button type="button" class="dropdown-item" data-salin="{{ $kode }}"><i class="fa fa-code" aria-hidden="true"></i> Salin kode untuk template</button>
                                        @if($total)<button type="button" class="dropdown-item bahaya" data-aksi="nol" data-id="{{ $p->id }}" data-tanya="Kosongkan semua suara?" data-teks="{{ $angka($total) }} suara dihapus permanen. Pertanyaan dan pilihannya tetap ada." data-ya="Ya, kosongkan"><i class="fa fa-eraser" aria-hidden="true"></i> Kosongkan suara</button>@endif
                                        <button type="button" class="dropdown-item bahaya" data-aksi="hapus" data-id="{{ $p->id }}" data-tanya="Hapus polling ini?" data-teks="Pertanyaan, pilihan, dan {{ $angka($total) }} suaranya dihapus permanen."><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
                </div>
                @if($polling->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $polling->firstItem() }}–{{ $polling->lastItem() }} dari {{ $polling->total() }}</span>{{ $polling->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
