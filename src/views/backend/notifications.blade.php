@extends('cms::backend.layout.app', ['title' => 'Pemberitahuan'])
@php
    $tabs = ['' => 'Semua', 'baru' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca'];
    $tabUrl = fn ($status) => route('notifications.index', array_filter(['status' => $status] + $filter, fn ($v) => $v !== ''));
    $hari = fn ($waktu) => match (true) {
        !$waktu => 'Tanpa tanggal',
        $waktu->isToday() => 'Hari ini',
        $waktu->isYesterday() => 'Kemarin',
        default => $waktu->translatedFormat('l, d F Y'),
    };
    $info = \Leazycms\Web\Http\Controllers\NotificationController::class;
    $sebelumnya = null;
@endphp
@section('content')
<style>
    .rn-kepala { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px 20px; flex-wrap: wrap; margin-bottom: 14px; }
    .rn-kepala h1 { font-size: 1.5rem; font-weight: 700; margin: 0 0 2px; color: #0f172a; }
    .rn-kepala p { margin: 0; color: #64748b; font-size: .92rem; }
    .rn-tab { display: flex; gap: 4px; overflow-x: auto; border-bottom: 1px solid #cbd5e1; margin-bottom: 16px; }
    .rn-tab a { padding: 10px 14px; font-weight: 600; color: #475569; white-space: nowrap; border-bottom: 3px solid transparent; text-decoration: none; }
    .rn-tab a:hover { color: #0f172a; }
    .rn-tab a.aktif { color: var(--primary, #2563eb); border-bottom-color: var(--primary, #2563eb); }
    .rn-tab span { margin-left: 4px; padding: 1px 8px; border-radius: 999px; background: #e2e8f0; color: #475569; font-size: .78rem; }
    .rn-cari { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
    .rn-cari input { flex: 1 1 220px; max-width: 380px; }
    .rn-cari select { flex: 0 1 200px; width: auto; }
    .rn-hari { margin: 18px 0 8px; font-size: .82rem; font-weight: 700; color: #64748b; }
    .rn-daftar { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
    .rn-item { display: flex; gap: 14px; align-items: flex-start; padding: 14px 16px; border-bottom: 1px solid #f1f5f9; }
    .rn-item:last-child { border-bottom: 0; }
    .rn-item--baru { background: #f0f7ff; }
    .rn-ikon { flex: 0 0 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #e2e8f0; color: #475569; }
    .rn-item--baru .rn-ikon { background: #dbeafe; color: #1d4ed8; }
    .rn-teks { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .rn-teks a { font-weight: 500; color: #334155; }
    .rn-item--baru .rn-teks a { font-weight: 700; color: #0f172a; }
    .rn-teks p { margin: 2px 0 4px; color: #475569; font-size: .92rem; }
    .rn-teks .rn-hilang { color: #b45309; font-size: .85rem; }
    .rn-teks small { color: #64748b; }
    .rn-item form { margin: 0; flex: none; }
    /* Tautan judul melebar menutupi seluruh baris; tombol tetap berada di atasnya */
    .rn-item { position: relative; transition: background-color .15s, box-shadow .15s; }
    .rn-teks a::after { content: ""; position: absolute; inset: 0; }
    .rn-item form { position: relative; z-index: 1; }
    .rn-ikon { transition: background-color .15s, color .15s, transform .15s; }
    .rn-item:hover, .rn-item:focus-within { background: #f1f5f9; box-shadow: inset 3px 0 0 var(--primary, #2563eb); }
    .rn-item--baru:hover, .rn-item--baru:focus-within { background: #dfeeff; }
    .rn-item:hover .rn-ikon { background: var(--primary, #2563eb); color: #fff; transform: scale(1.06); }
    .rn-item:hover .rn-teks a { color: var(--primary, #2563eb); text-decoration: none; }
    .rn-item .btn { transition: background-color .15s, border-color .15s, color .15s; }
    .rn-item .btn:hover { background: var(--primary, #2563eb); border-color: var(--primary, #2563eb) !important; color: #fff; }
    .rn-tab a { transition: color .15s, border-color .15s; }
    .rn-tab a:not(.aktif):hover { border-bottom-color: #94a3b8; }
    @media (prefers-reduced-motion: reduce) { .rn-item, .rn-ikon, .rn-item .btn, .rn-tab a { transition: none; } .rn-item:hover .rn-ikon { transform: none; } }
    .rn-kosong { padding: 48px 16px; text-align: center; color: #64748b; }
    .rn-kosong i { font-size: 2rem; margin-bottom: 10px; display: block; color: #94a3b8; }
    .rn-halaman { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; color: #64748b; font-size: .9rem; }
    @media (max-width: 576px) { .rn-item { flex-wrap: wrap; } .rn-teks { flex: 1 1 calc(100% - 52px); } .rn-item form { margin-left: 52px; } .rn-cari input { max-width: none; } }
</style>
<div class="rn-kepala">
    <div>
        <h1>Pemberitahuan</h1>
        <p>Riwayat semua pemberitahuan yang masuk ke akun ini.</p>
    </div>
    @if($counts['baru'])
        <form method="POST" action="{{ route('notifications.read_all') }}" data-notif-form>
            @csrf
            <button type="submit" class="btn btn-light border btn-sm"><i class="fa fa-check"></i> Tandai semua dibaca</button>
        </form>
    @endif
</div>
@if(session('notif_tujuan_hilang'))
    <div class="alert alert-warning" role="alert">Halaman tujuan "{{ session('notif_tujuan_hilang') }}" tidak tersedia. Modulnya tidak aktif di template yang sekarang dipakai.</div>
@endif
<nav class="rn-tab" aria-label="Status pemberitahuan">
    @foreach($tabs as $key => $label)
        <a wire:navigate href="{{ $tabUrl($key) }}" class="{{ $filter['status'] === $key ? 'aktif' : '' }}" @if($filter['status'] === $key) aria-current="page" @endif>{{ $label }} <span>{{ number_format($counts[$key], 0, ',', '.') }}</span></a>
    @endforeach
</nav>
<form class="rn-cari" method="GET" action="{{ route('notifications.index') }}" data-notif-cari>
    @if($filter['status'])<input type="hidden" name="status" value="{{ $filter['status'] }}">@endif
    <input type="search" name="cari" value="{{ $filter['cari'] }}" class="form-control" placeholder="Cari judul atau isi, lalu tekan Enter" aria-label="Cari pemberitahuan">
    @if($types->count() > 1 || $filter['jenis'] !== '')
        <select name="jenis" class="form-control" aria-label="Jenis pemberitahuan">
            <option value="">Semua jenis</option>
            @foreach($types as $key => $label)
                <option value="{{ $key }}" @selected($filter['jenis'] === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    @endif
</form>

@forelse($items as $item)
    @php $grup = $hari($item->created_at); @endphp
    @if($grup !== $sebelumnya)
        @if($sebelumnya !== null)</div>@endif
        <h2 class="rn-hari">{{ $grup }}</h2>
        <div class="rn-daftar">
        @php $sebelumnya = $grup; @endphp
    @endif
    <div class="rn-item {{ $item->is_read ? '' : 'rn-item--baru' }}">
        <span class="rn-ikon" aria-hidden="true"><i class="fa {{ $info::typeIcon($item->type) }}"></i></span>
        <div class="rn-teks">
            <a @if($item->opensInPanel()) wire:navigate @endif href="{{ route('notifreader', $item->id) }}">{{ $item->title }}</a>
            <p>{{ $item->message }}</p>
            @if($item->targetMissing())<p class="rn-hilang"><i class="fa fa-chain-broken" aria-hidden="true"></i> Halaman tujuan tidak tersedia di template ini</p>@endif
            <small>{{ $info::typeLabel($item->type) }} &middot; <span title="{{ $item->created_at?->translatedFormat('d F Y H:i') }}">{{ $item->created_at?->isToday() ? $item->created_at->diffForHumans() : $item->created_at?->format('H:i') }}</span></small>
        </div>
        <form method="POST" action="{{ route('notifications.read', $item->id) }}" data-notif-form>
            @csrf
            <input type="hidden" name="dibaca" value="{{ $item->is_read ? 0 : 1 }}">
            <button type="submit" class="btn btn-light border btn-sm">{{ $item->is_read ? 'Tandai belum dibaca' : 'Tandai dibaca' }}</button>
        </form>
    </div>
    @if($loop->last)</div>@endif
@empty
    <div class="rn-daftar rn-kosong">
        <i class="fa fa-bell-o" aria-hidden="true"></i>
        {{ $filter['cari'] !== '' || $filter['jenis'] !== '' ? 'Tidak ada pemberitahuan yang cocok.' : ($filter['status'] === 'baru' ? 'Semua pemberitahuan sudah dibaca.' : 'Belum ada pemberitahuan.') }}
    </div>
@endforelse

@if($items->hasPages())
    <nav class="rn-halaman" aria-label="Halaman">
        <span>{{ $items->firstItem() }} sampai {{ $items->lastItem() }} dari {{ number_format($items->total(), 0, ',', '.') }}</span>
        <span>
            @if(!$items->onFirstPage())<a wire:navigate class="btn btn-light border btn-sm" href="{{ $items->previousPageUrl() }}">Lebih baru</a>@endif
            @if($items->hasMorePages())<a wire:navigate class="btn btn-light border btn-sm" href="{{ $items->nextPageUrl() }}">Lebih lama</a>@endif
        </span>
    </nav>
@endif
@endsection
