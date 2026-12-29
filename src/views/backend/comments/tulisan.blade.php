{{-- Isi jendela komentar satu tulisan --}}
@php
    $alamat = fn (string $s) => route('comments.get', ['post' => $post->id, 'status' => $s]);
    $sampah = $status === 'sampah';
    $tab = [
        'draft' => ['Menunggu', 'fa-clock-o', '#b45309', $jumlah->get('draft', 0)],
        'publish' => ['Tampil', 'fa-check-circle', '#15803d', $jumlah->get('publish', 0)],
        'semua' => ['Semua', 'fa-comments', '#475569', $jumlah->get('publish', 0) + $jumlah->get('draft', 0)],
        'sampah' => ['Sampah', 'fa-trash', '#b42318', $jumlah->get('sampah', 0)],
    ];
@endphp
<div data-judul="{{ $post->title ?: 'Tanpa judul' }}">
    <div class="tnt-tab" role="group" aria-label="Saring komentar">
        @foreach($tab as $kunci => [$nama, $ikon, $warna, $n])
            <button type="button" data-buka="{{ $alamat($kunci) }}" aria-pressed="{{ $status === $kunci ? 'true' : 'false' }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></button>
        @endforeach
    </div>
    <div data-isi>
        @if($status === 'draft' && count($menunggu) > 1)
            <div class="kmd-massal"><span>{{ count($menunggu) }} komentar belum terlihat pengunjung</span><button type="button" class="tnt-tombol" data-aksi="publish" data-ids="{{ implode(',', $menunggu) }}"><i class="fa fa-eye kmt-tampil" aria-hidden="true"></i> Tampilkan semua</button></div>
        @endif
        @forelse($komentar as $k)
            @include('cms::backend.comments.baris', ['ringkas' => true])
        @empty
            <div class="tnt-kosong"><p>{{ ['draft' => 'Semua komentar sudah diperiksa.', 'publish' => 'Belum ada komentar yang tampil.', 'semua' => 'Belum ada komentar di tulisan ini.', 'sampah' => 'Sampah kosong.'][$status] }}</p></div>
        @endforelse
        @if($komentar->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $komentar->firstItem() }}–{{ $komentar->lastItem() }} dari {{ $komentar->total() }}</span>{{ $komentar->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
    </div>
</div>
