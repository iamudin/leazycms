{{-- Daftar menu navigasi: kartu berisi susunan tautan, berbeda dari daftar konten biasa. --}}
@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@include('cms::backend.posts.style')
@push('styles')
<style>
    .mnu-kartu { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 16px; align-items: start; }
    .mnu { display: flex; flex-direction: column; overflow: hidden; }
    .mnu-atas { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; padding: 16px 18px 12px; }
    .mnu-atas h2 { margin: 0; font-size: 17px; font-weight: 700; overflow-wrap: anywhere; }
    .mnu-atas h2 a { color: inherit; }
    .mnu-catatan { margin: 0 18px 12px; padding: 9px 12px; border-radius: 8px; background: #fdf0d5; color: #7a4a00; font-size: 13px; }
    .mnu-isi { max-height: 330px; overflow-y: auto; margin: 0; padding: 6px 18px; border-block: 1px solid var(--tnt-garis); background: #fbfcfe; }
    .mnu-isi ul { margin: 0 0 4px 9px; padding: 0 0 0 14px; border-left: 2px solid var(--tnt-garis); }
    .mnu-isi, .mnu-isi ul { list-style: none; }
    .mnu-isi div { display: flex; gap: 12px; align-items: baseline; justify-content: space-between; padding: 6px 0; }
    .mnu-isi div b { font-weight: 600; overflow-wrap: anywhere; }
    .mnu-isi ul div b { font-weight: 400; }
    .mnu-isi div span { flex: 0 1 auto; max-width: 55%; overflow: hidden; color: var(--tnt-redup); font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
    .mnu-isi div .kosong { color: #a15c00; }
    .mnu-bawah { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 12px 18px; }
    .mnu.mati h2, .mnu.mati .mnu-isi { opacity: .65; }
</style>
@endpush
@section('content')
  <div class="tnt pos" id="menu-daftar">
    <div class="tnt-atas">
      <div class="pos-kepala">
        <i class="fa {{ $module->icon }}" aria-hidden="true"></i>
        <div>
          <h1>Menu navigasi</h1>
          <span class="tnt-redup">Susunan tautan yang tampil di website, misalnya di bagian atas dan bawah halaman.</span>
        </div>
      </div>
      <div class="tnt-aksi">
        @if($websites->count() > 1)
          <select class="tnt-isian" style="width:auto;max-width:100%" aria-label="Website" id="menu-website">
            @foreach($websites as $w)<option value="{{ $w->id }}" @selected($w->id === $website)>{{ $w->domain }}</option>@endforeach
          </select>
        @endif
        @if($module->form->category && (auth()->user()->isAdmin() || !auth()->user()->hasRole('categorymenu', 'index', true)))<a wire:navigate href="{{ route('menu.category') }}" class="tnt-tombol"><i class="fa fa-folder-o" aria-hidden="true"></i> Posisi menu</a>@endif
        @if($boleh['create'])<a wire:navigate href="{{ route('menu.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah menu</a>@endif
      </div>
    </div>
    @include('cms::backend.layout.error')

    @if($menus->isEmpty())
      <div class="tnt-kotak tnt-kosong"><p>Belum ada menu di website ini.</p>@if($boleh['create'])<a wire:navigate href="{{ route('menu.create') }}" class="tnt-tombol tnt-tombol--utama">Buat menu pertama</a>@endif</div>
    @endif
    <div class="mnu-kartu">
      @foreach($menus as $m)
        <section class="tnt-kotak mnu {{ $m->terbit ? '' : 'mati' }}">
          <div class="mnu-atas">
            <div>
              <h2>@if($boleh['update'])<a wire:navigate href="{{ route('menu.edit', $m->id) }}">{{ $m->judul ?: 'Menu tanpa nama' }}</a>@else{{ $m->judul ?: 'Menu tanpa nama' }}@endif</h2>
              <span class="tnt-redup">{{ $m->jumlah }} tautan @if($m->posisi)· posisi <code>{{ $m->posisi }}</code>@endif</span>
            </div>
            @if($boleh['update'] && $m->judul)
              <label class="pos-saklar"><input type="checkbox" data-status-menu="{{ $m->id }}" aria-label="Tampilkan menu {{ $m->judul }}" @checked($m->terbit)><span></span><b>{{ $m->terbit ? 'Tampil' : 'Disembunyikan' }}</b></label>
            @else
              <span class="tnt-cap {{ $m->terbit ? 'tnt-cap--active' : '' }}">{{ $m->terbit ? 'Tampil' : 'Disembunyikan' }}</span>
            @endif
          </div>
          @if($m->terbit && $kembar->contains($m->posisi))<p class="mnu-catatan">Ada menu lain yang tampil di posisi <b>{{ $m->posisi }}</b>. Website hanya memakai salah satunya, jadi sembunyikan yang tidak dipakai.</p>@endif
          @if($m->jumlah)
            <ul class="mnu-isi" tabindex="0" aria-label="Susunan menu {{ $m->judul }}">@include('cms::backend.posts.menu-cabang', ['tautan' => $m->tautan, 'induk' => '0', 'tingkat' => 1])</ul>
          @else
            <p class="mnu-isi tnt-redup mb-0 py-3">Menu ini belum punya tautan.</p>
          @endif
          <div class="mnu-bawah">
            <span class="tnt-redup" title="{{ $m->diubah?->locale('id')->translatedFormat('j F Y, H:i') }}">Diubah {{ $m->diubah?->locale('id')->diffForHumans() ?? '–' }}</span>
            <div class="tnt-aksi">
              @if($boleh['delete'])<button type="button" class="pos-aksi bahaya border-0 bg-transparent" data-hapus-menu="{{ route('menu.destroyer', $m->id) }}" data-nama="{{ $m->judul ?: 'Menu tanpa nama' }}" aria-label="Hapus menu {{ $m->judul }}" title="Hapus"><i class="fa fa-trash-o" aria-hidden="true"></i></button>@endif
              @if($boleh['update'])<a wire:navigate href="{{ route('menu.edit', $m->id) }}" class="tnt-tombol"><i class="fa fa-list-ul" aria-hidden="true"></i> Atur tautan</a>@endif
            </div>
          </div>
        </section>
      @endforeach
    </div>

    @if($sampah->isNotEmpty() && auth()->user()->isAdmin())
      <details class="tnt-kotak mt-3" style="padding:14px 18px">
        <summary style="cursor:pointer;font-weight:600">Sampah ({{ $sampah->count() }})</summary>
        @foreach($sampah as $m)
          <div class="d-flex align-items-center justify-content-between mt-3" style="gap:12px">
            <span>{{ $m->judul ?: 'Menu tanpa nama' }} <span class="tnt-redup">{{ $m->jumlah }} tautan</span></span>
            <span class="tnt-aksi">
              <a href="{{ route('menu.restore', $m->id) }}" class="tnt-tombol">Pulihkan</a>
              @if($boleh['delete'])<button type="button" class="tnt-tombol" style="color:#b42318" data-hapus-menu="{{ route('menu.destroyer', $m->id) }}" data-permanen data-nama="{{ $m->judul ?: 'Menu tanpa nama' }}">Hapus permanen</button>@endif
            </span>
          </div>
        @endforeach
      </details>
    @endif
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var wadah = document.getElementById('menu-daftar');
      if (!wadah || wadah.dataset.siap) return;
      wadah.dataset.siap = '1';
      var token = '{{ csrf_token() }}';
      wadah.addEventListener('change', function (e) {
        if (e.target.id === 'menu-website') { location.search = '?website=' + e.target.value; return; }
        var kotak = e.target.closest('[data-status-menu]');
        if (!kotak) return;
        kotak.disabled = true;
        $.post('{{ route('post.status') }}', { _token: token, id: kotak.dataset.statusMenu, status: kotak.checked ? 'publish' : 'draft' }).done(function () { location.reload(); }).fail(function () {
          kotak.disabled = false; kotak.checked = !kotak.checked;
          notif('Status menu gagal diubah.', 'danger');
        });
      });
      wadah.addEventListener('click', function (e) {
        var tombol = e.target.closest('[data-hapus-menu]');
        if (!tombol) return;
        var permanen = 'permanen' in tombol.dataset;
        swal({
          title: (permanen ? 'Hapus permanen ' : 'Hapus menu ') + tombol.dataset.nama + '?',
          text: permanen ? 'Menu ini tidak bisa dikembalikan lagi.' : 'Menu langsung hilang dari website, tetapi masih bisa dipulihkan dari Sampah.',
          type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', closeOnConfirm: true
        }, function (ya) {
          if (!ya) return;
          $.post(tombol.dataset.hapusMenu, { _token: token, _method: 'delete' }).done(function () { location.reload(); }).fail(function (x) {
            notif(x.status === 403 ? 'Anda tidak punya izin menghapus menu.' : 'Menu gagal dihapus.', 'danger');
          });
        });
      });
    });
  </script>
@endsection
@push('scripts')
  @include('cms::backend.layout.js')
@endpush
