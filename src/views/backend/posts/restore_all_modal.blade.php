{{-- Pulihkan semua dari Sampah. Skripnya di massal-skrip. --}}
@if($bolehHapus)
<div class="modal fade" id="modal-restore-all" tabindex="-1" role="dialog" aria-labelledby="plh-judul" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content tnt" novalidate>
            <div class="modal-header"><h5 class="modal-title" id="plh-judul"><i class="fa fa-undo" style="color:#0f766e" aria-hidden="true"></i> Pulihkan {{ $module->title }} dari Sampah</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div data-m="isian">
                    <p class="msl-web" data-m="website" hidden></p>
                    <div class="tnt-kolom" data-m="cakupan">
                        <span class="tnt-label">Data yang dipulihkan</span>
                        <div class="tnt-izin" role="radiogroup" aria-label="Data yang dipulihkan">
                            <label class="tnt-pilih"><input type="radio" name="scope" value="filtered"><span><b>Hanya yang sedang tampil: <span data-n="filtered">…</span> data</b><span class="tnt-redup" data-m="uraian"></span></span></label>
                            <label class="tnt-pilih"><input type="radio" name="scope" value="all"><span><b>Semua yang ada di Sampah: <span data-n="all">…</span> data</b></span></label>
                        </div>
                    </div>
                    <div class="tnt-kolom">
                        <span class="tnt-label">Setelah dipulihkan</span>
                        <div class="tnt-izin" role="radiogroup" aria-label="Setelah dipulihkan">
                            <label class="tnt-pilih"><input type="radio" name="pilihan" value="draft" checked><span><b>Jadi draf</b><span class="tnt-redup">Bisa diperiksa dulu sebelum tampil di website.</span></span></label>
                            <label class="tnt-pilih"><input type="radio" name="pilihan" value="keep"><span><b>Seperti sebelum dihapus</b><span class="tnt-redup">Yang dulu terbit langsung tampil lagi, yang draf tetap draf.</span></span></label>
                            <label class="tnt-pilih"><input type="radio" name="pilihan" value="publish"><span><b>Terbitkan semua</b><span class="tnt-redup">Semuanya langsung tampil di website.</span></span></label>
                        </div>
                    </div>
                    @unless($saya->isAdmin())<p class="tnt-redup mb-0">Hanya data yang Anda buat sendiri yang ikut dipulihkan.</p>@endunless
                </div>
                @include('cms::backend.posts.massal-kemajuan')
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-m="batal" data-dismiss="modal">Batal</button><button type="button" class="tnt-tombol" data-m="henti" hidden>Hentikan</button><button type="submit" class="tnt-tombol tnt-tombol--utama" data-m="jalan" disabled>Pulihkan</button></div>
        </form>
    </div>
</div>
@endif
