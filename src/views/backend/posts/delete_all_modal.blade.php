{{-- Hapus semua. Jumlah yang terkena dihitung server dulu, dan hanya data itu yang diproses. Skripnya di massal-skrip. --}}
@if($bolehHapus)
<div class="modal fade" id="modal-delete-all" tabindex="-1" role="dialog" aria-labelledby="hps-judul" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content tnt" novalidate>
            <div class="modal-header"><h5 class="modal-title" id="hps-judul"><i class="fa fa-trash-o" style="color:#b42318" aria-hidden="true"></i> <span data-m="judul">Hapus semua {{ $module->title }}</span></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div data-m="isian">
                    <p class="msl-web" data-m="website" hidden></p>
                    <div class="tnt-kolom" data-m="cakupan">
                        <span class="tnt-label">Data yang dihapus</span>
                        <div class="tnt-izin" role="radiogroup" aria-label="Data yang dihapus">
                            <label class="tnt-pilih"><input type="radio" name="scope" value="filtered"><span><b>Hanya yang sedang tampil: <span data-n="filtered">…</span> data</b><span class="tnt-redup" data-m="uraian"></span></span></label>
                            <label class="tnt-pilih"><input type="radio" name="scope" value="all"><span><b>Semua {{ $module->title }}: <span data-n="all">…</span> data</b><span class="tnt-redup" data-m="ikut-sampah"></span></span></label>
                        </div>
                    </div>
                    <div class="tnt-kolom" data-m="cara">
                        <span class="tnt-label">Cara menghapus</span>
                        <div class="tnt-izin" role="radiogroup" aria-label="Cara menghapus">
                            <label class="tnt-pilih"><input type="radio" name="pilihan" value="trash" checked><span><b>Pindahkan ke Sampah</b><span class="tnt-redup">Hilang dari website, tetapi masih bisa dipulihkan.</span></span></label>
                            <label class="tnt-pilih msl-bahaya"><input type="radio" name="pilihan" value="permanent"><span><b>Hapus permanen</b><span class="tnt-redup">Data dan berkasnya tidak bisa dikembalikan lagi.</span></span></label>
                        </div>
                    </div>
                    @unless($saya->isAdmin())<p class="tnt-redup">Hanya data yang Anda buat sendiri yang ikut terhapus.</p>@endunless
                    <div data-m="ketik" hidden>
                        <label class="tnt-label" for="hps-ketik">Ketik HAPUS untuk melanjutkan</label>
                        <input type="text" id="hps-ketik" class="tnt-isian" data-m="kata" autocomplete="off" autocapitalize="characters" spellcheck="false">
                    </div>
                </div>
                @include('cms::backend.posts.massal-kemajuan')
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-m="batal" data-dismiss="modal">Batal</button><button type="button" class="tnt-tombol" data-m="henti" hidden>Hentikan</button><button type="submit" class="tnt-tombol msl-hapus" data-m="jalan" disabled>Hapus</button></div>
        </form>
    </div>
</div>
@endif
