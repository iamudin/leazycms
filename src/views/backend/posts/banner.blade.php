{{-- Daftar banner: dikelompokkan menurut tempat tampilnya, dengan urutan yang sama seperti di website. --}}
@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@include('cms::backend.posts.style')
@push('styles')
<style>
    .bnr-kelompok { margin-bottom: 16px; padding: 18px; }
    .bnr-kelompok > header { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: flex-start; justify-content: space-between; margin-bottom: 14px; }
    .bnr-kelompok > header > div { flex: 1 1 260px; min-width: 0; }
    .bnr-kelompok h2 { margin: 0 0 2px; font-size: 17px; font-weight: 700; }
    .bnr-catatan { margin: 0 0 14px; padding: 9px 12px; border-radius: 8px; background: #fdf0d5; color: #7a4a00; font-size: 13px; }
    .bnr-kosong { margin: 0; padding: 18px; border: 1px dashed #cbd5e1; border-radius: 10px; color: #526076; text-align: center; }
    .bnr-deret { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 250px), 1fr)); gap: 14px; margin: 0; padding: 0; list-style: none; }
    .bnr-kartu { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; }
    .bnr-gambar { position: relative; display: flex; align-items: center; justify-content: center; aspect-ratio: 16 / 9; background: #eef2f6; color: #526076; font-size: 13px; text-align: center; }
    .bnr-gambar img { width: 100%; height: 100%; object-fit: contain; }
    .bnr-kartu.mati .bnr-gambar img { opacity: .45; }
    .bnr-nomor { position: absolute; top: 8px; left: 8px; min-width: 26px; padding: 2px 8px; border-radius: 99px; background: #0f172a; color: #fff; font-size: 13px; font-weight: 700; }
    .bnr-isi { flex: 1; padding: 12px 14px 8px; }
    .bnr-isi b { display: block; overflow-wrap: anywhere; } .bnr-isi a { color: inherit; }
    .bnr-isi small { display: block; margin-top: 4px; overflow: hidden; color: #526076; font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
    .bnr-isi small.awas { color: #8a4b00; white-space: normal; }
    .bnr-bawah { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; justify-content: space-between; padding: 6px 8px 10px 14px; }
    .bnr-bawah button { border: 0; background: transparent; } .bnr-bawah button:disabled { opacity: .3; pointer-events: none; }
    .bnr-cara { margin-bottom: 16px; padding: 14px 18px; }
    .bnr-cara summary { font-weight: 600; cursor: pointer; }
    .bnr-cara ol { margin: 10px 0 0; padding-left: 20px; } .bnr-cara li { margin-bottom: 6px; }
</style>
@endpush
@section('content')
  <div class="tnt pos" id="banner-daftar">
    <div class="tnt-atas">
      <div class="pos-kepala">
        <i class="fa {{ $module->icon }}" aria-hidden="true"></i>
        <div>
          <h1>Banner</h1>
          <span class="tnt-redup">Gambar promosi atau pengumuman di website, dikelompokkan menurut tempat tampilnya.</span>
        </div>
      </div>
      <div class="tnt-aksi">
        @if($websites->count() > 1)
          <select class="tnt-isian" style="width:auto;max-width:100%" aria-label="Website" id="banner-website">
            @foreach($websites as $w)<option value="{{ $w->id }}" @selected($w->id === $website)>{{ $w->domain }}</option>@endforeach
          </select>
        @endif
        @if($boleh['create'])<a wire:navigate href="{{ route('banner.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah banner</a>@endif
      </div>
    </div>
    @include('cms::backend.layout.error')

    <div id="banner-isi">
      <details class="tnt-kotak bnr-cara" @if(!$ada) open @endif>
        <summary>Cara memakai banner</summary>
        <ol>
          <li><b>Pilih tempatnya.</b> Setiap kotak di bawah adalah satu tempat di website Anda. Daftarnya mengikuti template yang dipakai.</li>
          <li><b>Tambahkan gambarnya</b>, lalu tentukan halaman yang terbuka saat gambar diklik.</li>
          <li><b>Klik Tampilkan.</b> Banner bisa disembunyikan kapan saja lewat sakelarnya tanpa perlu dihapus.</li>
        </ol>
      </details>

      @foreach($kelompok as $k)
        @php $tampil = $k->isi->where('status', 'publish'); $nomor = 0; $banyak = $k->isi->count(); @endphp
        <section class="tnt-kotak bnr-kelompok" data-posisi="{{ $k->posisi }}">
          <header>
            <div>
              <h2>{{ $k->label }}</h2>
              @if($k->keterangan)<span class="tnt-redup">{{ $k->keterangan }}</span>@endif
            </div>
            @if($boleh['create'] && $k->dipakai && $website === ($websites->first()?->id))<a wire:navigate href="{{ route('banner.create', ['posisi' => $k->posisi]) }}" class="tnt-tombol"><i class="fa fa-plus" aria-hidden="true"></i> Tambah di sini</a>@endif
          </header>
          @if($k->posisi === '')
            <p class="bnr-catatan">Banner di kotak ini belum tampil di website. Buka bannernya, lalu pilih posisinya.</p>
          @elseif(!$k->dipakai)
            <p class="bnr-catatan">Template yang dipakai sekarang tampaknya tidak menampilkan posisi <b>{{ $k->posisi }}</b>. Buka bannernya, lalu pindahkan ke posisi lain.</p>
          @elseif($k->jumlah && $tampil->count() > $k->jumlah)
            <p class="bnr-catatan">Ada {{ $tampil->count() }} banner aktif, tetapi tempat ini hanya memuat {{ $k->jumlah }}. Yang terlihat adalah urutan terdepan.</p>
          @endif
          @if(!$banyak)
            <p class="bnr-kosong">Belum ada banner di sini.</p>
          @else
            <ul class="bnr-deret">
              @foreach($k->isi as $b)
                @php
                  $terbit = $b->status === 'publish';
                  $urut = $terbit ? ++$nomor : null;
                  $kurang = \Leazycms\Web\Support\BannerPosition::kurang($b);
                  $nama = $b->title ?: 'Banner tanpa nama';
                  $foto = $b->media ? $b->thumbnail : null;
                  $hilang = $foto && str_contains($foto, 'noimage');
                  $tautan = \Leazycms\Web\Support\BannerPosition::tautan($b->redirect_to);
                @endphp
                <li class="bnr-kartu {{ $terbit ? '' : 'mati' }}" data-id="{{ $b->id }}">
                  <div class="bnr-gambar">
                    @if($foto && !$hilang)<img src="{{ $foto }}" alt="" loading="lazy">@else<span>{{ $hilang ? 'Berkas gambar tidak ditemukan' : 'Belum ada gambar' }}</span>@endif
                    @if($urut && $k->dipakai)<span class="bnr-nomor" title="Urutan tampil">{{ $urut }}</span>@endif
                  </div>
                  <div class="bnr-isi">
                    <b>@if($boleh['update'])<a wire:navigate href="{{ route('banner.edit', $b->id) }}">{{ $nama }}</a>@else{{ $nama }}@endif</b>
                    <small title="{{ $tautan }}">{{ $tautan ? 'Diklik: buka ' . $tautan : 'Diklik: tidak membuka apa-apa' }}</small>
                    @if($hilang)<small class="awas">Unggah ulang gambarnya supaya banner terlihat.</small>@endif
                    @if($urut && $k->jumlah && $urut > $k->jumlah)<small class="awas">Belum terlihat karena tempatnya penuh. Majukan urutannya.</small>@endif
                  </div>
                  <div class="bnr-bawah">
                    @if($kurang && !$terbit)
                      <span class="tnt-cap">{{ $kurang }}</span>
                    @elseif($boleh['update'])
                      <label class="pos-saklar"><input type="checkbox" data-status-banner="{{ $b->id }}" aria-label="Tampilkan banner {{ $nama }}" @checked($terbit)><span></span><b>{{ $terbit ? 'Tampil' : 'Disembunyikan' }}</b></label>
                    @else
                      <span class="tnt-cap {{ $terbit ? 'tnt-cap--active' : '' }}">{{ $terbit ? 'Tampil' : 'Disembunyikan' }}</span>
                    @endif
                    <span class="d-inline-flex">
                      @if($bolehUrut && $boleh['update'] && $k->dipakai && $banyak > 1)
                        <button type="button" class="pos-aksi" data-geser="-1" @disabled($loop->first) aria-label="Majukan urutan {{ $nama }}" title="Majukan urutan"><i class="fa fa-arrow-left" aria-hidden="true"></i></button>
                        <button type="button" class="pos-aksi" data-geser="1" @disabled($loop->last) aria-label="Mundurkan urutan {{ $nama }}" title="Mundurkan urutan"><i class="fa fa-arrow-right" aria-hidden="true"></i></button>
                      @endif
                      @if($boleh['update'])<a wire:navigate href="{{ route('banner.edit', $b->id) }}" class="pos-aksi" aria-label="Edit banner {{ $nama }}" title="Edit"><i class="fa fa-pencil" aria-hidden="true"></i></a>@endif
                      @if($boleh['delete'])<button type="button" class="pos-aksi bahaya" data-hapus-banner="{{ route('banner.destroyer', $b->id) }}" data-nama="{{ $nama }}" aria-label="Hapus banner {{ $nama }}" title="Hapus"><i class="fa fa-trash-o" aria-hidden="true"></i></button>@endif
                    </span>
                  </div>
                </li>
              @endforeach
            </ul>
          @endif
        </section>
      @endforeach

      @if($sampah->isNotEmpty() && auth()->user()->isAdmin())
        <details class="tnt-kotak" style="padding:14px 18px">
          <summary style="cursor:pointer;font-weight:600">Sampah ({{ $sampah->count() }})</summary>
          @foreach($sampah as $b)
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-3" style="gap:12px">
              <span>{{ $b->title ?: 'Banner tanpa nama' }}</span>
              <span class="tnt-aksi">
                <a href="{{ route('banner.restore', $b->id) }}" class="tnt-tombol">Pulihkan</a>
                @if($boleh['delete'])<button type="button" class="tnt-tombol" style="color:#b42318" data-hapus-banner="{{ route('banner.destroyer', $b->id) }}" data-permanen data-nama="{{ $b->title ?: 'Banner tanpa nama' }}">Hapus permanen</button>@endif
              </span>
            </div>
          @endforeach
        </details>
      @endif
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var wadah = document.getElementById('banner-daftar');
      if (!wadah || wadah.dataset.siap) return;
      wadah.dataset.siap = '1';
      var token = '{{ csrf_token() }}', sibuk = false;
      // Hanya isi daftarnya yang diganti, supaya letak gulirannya tidak berubah
      function muatUlang() {
        return $.get(location.href).done(function (h) {
          var baru = new DOMParser().parseFromString(h, 'text/html').getElementById('banner-isi');
          if (!baru) { location.reload(); return; }
          var cara = document.querySelector('.bnr-cara').open;
          document.getElementById('banner-isi').innerHTML = baru.innerHTML;
          document.querySelector('.bnr-cara').open = cara;
        }).fail(function () { location.reload(); });
      }
      function gagal(x, pesan) {
        var r = x.responseJSON || {};
        notif(x.status === 422 && r.message ? $('<i>').text(r.message).html() : x.status === 403 ? 'Anda tidak punya izin melakukan ini.' : pesan, 'danger');
      }
      wadah.addEventListener('change', function (e) {
        if (e.target.id === 'banner-website') { location.search = '?website=' + e.target.value; return; }
        var kotak = e.target.closest('[data-status-banner]');
        if (!kotak) return;
        kotak.disabled = true;
        $.post('{{ route('post.status') }}', { _token: token, id: kotak.dataset.statusBanner, status: kotak.checked ? 'publish' : 'draft' }).done(muatUlang).fail(function (x) {
          kotak.disabled = false; kotak.checked = !kotak.checked;
          gagal(x, 'Banner gagal diubah. Coba lagi.');
        });
      });
      wadah.addEventListener('click', function (e) {
        var geser = e.target.closest('[data-geser]');
        if (geser) {
          if (sibuk) return;
          var kartu = geser.closest('[data-id]'), arah = Number(geser.dataset.geser), tetangga = arah < 0 ? kartu.previousElementSibling : kartu.nextElementSibling;
          if (!tetangga) return;
          sibuk = true;
          if (arah < 0) tetangga.before(kartu); else tetangga.after(kartu);
          var id = kartu.dataset.id, urutan = Array.prototype.map.call(kartu.parentNode.children, function (k) { return k.dataset.id; });
          $.post('{{ route('banner.reorder') }}', { _token: token, order: urutan }).done(function () {
            muatUlang().always(function () {
              sibuk = false;
              var k = wadah.querySelector('[data-id="' + id + '"]'), t = k && (k.querySelector('[data-geser="' + arah + '"]:not(:disabled)') || k.querySelector('[data-geser]:not(:disabled)'));
              if (t) t.focus({ preventScroll: true });
            });
          }).fail(function (x) { sibuk = false; if (arah < 0) tetangga.after(kartu); else tetangga.before(kartu); gagal(x, 'Urutan gagal disimpan. Coba lagi.'); });
          return;
        }
        var tombol = e.target.closest('[data-hapus-banner]');
        if (!tombol) return;
        var permanen = 'permanen' in tombol.dataset;
        konfirmasi({
          title: (permanen ? 'Hapus permanen ' : 'Hapus banner ') + tombol.dataset.nama + '?',
          text: permanen ? 'Banner dan gambarnya tidak bisa dikembalikan lagi.' : 'Banner langsung hilang dari website, tetapi masih bisa dipulihkan dari Sampah.',
          type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal'
        }, function (ya) {
          if (ya) $.post(tombol.dataset.hapusBanner, { _token: token, _method: 'delete' }).done(muatUlang).fail(function (x) { gagal(x, 'Banner gagal dihapus. Coba lagi.'); });
        });
      });
    });
  </script>
@endsection
@push('scripts')
  @include('cms::backend.layout.js')
@endpush
