{{-- Panel berkas di sisi kiri editor template. Perilakunya: public/backend/js/template-explorer.js --}}
<nav class="lz-files" id="lz-files" data-lz-files aria-label="Berkas template">
    <div class="lz-files__head">
        <label class="lz-files__search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <span class="sr-only">Cari nama berkas</span>
            <input type="search" data-lz-file-search placeholder="Cari nama berkas" autocomplete="off" spellcheck="false">
        </label>
        <p class="lz-files__result" data-lz-file-result role="status" hidden></p>
    </div>
    <div class="lz-files__body" data-lz-file-body>
        @foreach($sections as $section)
            <section class="lz-files__section" @if($section['writable']) data-lz-dir="" @endif>
                <div class="lz-files__title">
                    <h6>{{ $section['title'] }}</h6>
                    @if($section['writable'])
                        <span class="lz-row__actions">
                            <button type="button" data-lz-create="file" title="Berkas baru" aria-label="Berkas baru"><i class="fa fa-file-circle-plus" aria-hidden="true"></i></button>
                            <button type="button" data-lz-create="dir" title="Folder baru" aria-label="Folder baru"><i class="fa fa-folder-plus" aria-hidden="true"></i></button>
                            <button type="button" data-lz-toggle-all title="Buka atau tutup semua folder" aria-label="Buka atau tutup semua folder"><i class="fa fa-layer-group" aria-hidden="true"></i></button>
                        </span>
                    @endif
                </div>
                <ul class="lz-nodes">
                    @foreach($section['nodes'] as $node)
                        @include('cms::backend.layout.template-explorer-node', ['node' => $node])
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</nav>
