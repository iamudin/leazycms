<style>
    #globalMediaModal .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 24px 60px -12px rgba(15, 23, 42, .4); }
    /* Modal tidak pernah melebihi layar: hanya daftar di tengah yang bergulir */
    #globalMediaModal .modal-content { max-height: calc(100vh - 56px); }
    #globalMediaModal .modal-body, #globalMediaTabContent, #g-library.active { display: flex; flex-direction: column; flex: 0 1 auto; min-height: 0; }
    #globalMediaModal .gm-kepala, #globalMediaModal .gm-kaki, .gm-alat { flex-shrink: 0; }
    #globalMediaModal .gm-kepala { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 14px 20px; border-bottom: 1px solid #e8edf3; background: #fff; }
    .gm-ikon { width: 40px; height: 40px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 17px; color: #fff; background: linear-gradient(135deg, #3b82f6, #0ea5e9); flex-shrink: 0; }
    .gm-kepala .modal-title { font-size: 16px; font-weight: 700; color: #0f172a; line-height: 1.3; }
    .gm-kepala small { color: #64748b; font-size: 12px; }
    #globalMediaTab { border: 0; background: #eef2f7; border-radius: 10px; padding: 3px; margin-left: auto; flex-wrap: nowrap; }
    #globalMediaTab .nav-link { border: 0; border-radius: 8px; padding: 6px 14px; font-size: 13px; font-weight: 600; color: #475569; background: none; white-space: nowrap; transition: all .15s; }
    #globalMediaTab .nav-link:hover { color: #0f172a; }
    #globalMediaTab .nav-link.active { background: #fff; color: #2563eb; box-shadow: 0 1px 3px rgba(15, 23, 42, .16); }
    .gm-tutup { width: 34px; height: 34px; border: 0; border-radius: 9px; background: #f1f5f9; color: #475569; transition: all .15s; }
    .gm-tutup:hover { background: #fee2e2; color: #dc2626; }
    #globalMediaModal .modal-body { padding: 14px 20px 0; }
    .gm-alat { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 12px; }
    .gm-cari { position: relative; flex: 1 1 220px; }
    .gm-cari .fa-search { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; pointer-events: none; }
    .gm-cari input { padding-left: 34px; padding-right: 40px; height: 36px; border-radius: 10px; font-size: 13px; }
    .gm-cari button { position: absolute; right: 4px; top: 4px; height: 28px; width: 30px; border: 0; border-radius: 7px; background: #eef2f7; color: #475569; font-size: 12px; }
    .gm-cari button:hover { background: #2563eb; color: #fff; }
    .gm-jenis { display: flex; flex-wrap: wrap; gap: 6px; }
    .gm-jenis button { border: 1px solid #dbe2ea; background: #fff; color: #475569; font-size: 12px; font-weight: 600; border-radius: 50px; padding: 5px 12px; transition: all .15s; }
    .gm-jenis button:hover { border-color: #93c5fd; color: #2563eb; }
    .gm-jenis button[aria-pressed="true"] { background: #2563eb; border-color: #2563eb; color: #fff; }
    .gm-terima { font-size: 12px; color: #475569; background: #eff6ff; border-radius: 8px; padding: 6px 10px; }
    .gm-tampilan { display: inline-flex; background: #eef2f7; border-radius: 9px; padding: 3px; }
    .gm-tampilan button { border: 0; background: none; color: #64748b; width: 34px; height: 30px; border-radius: 7px; font-size: 13px; }
    .gm-tampilan button[aria-pressed="true"] { background: #fff; color: #2563eb; box-shadow: 0 1px 3px rgba(15, 23, 42, .16); }
    .gm-gulir { flex: 0 1 52vh; min-height: 120px; overflow-y: auto; overflow-x: hidden; margin: 0 -20px; padding: 14px 20px; background: #f8fafc; border-top: 1px solid #e8edf3; }
    #global-media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 12px; }
    .gm-penuh { grid-column: 1 / -1; }

    .media-grid-item { position: relative; height: 100%; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; }
    .media-grid-item:hover { border-color: #93c5fd; box-shadow: 0 8px 18px -8px rgba(15, 23, 42, .3); transform: translateY(-2px); }
    .media-grid-item:focus { outline: 2px solid #60a5fa; outline-offset: 1px; }
    .media-grid-item.selected-media { border-color: #2563eb; box-shadow: 0 0 0 2px #2563eb; }
    .gm-centang { position: absolute; left: 8px; top: 8px; z-index: 3; width: 22px; height: 22px; border-radius: 50%; background: #2563eb; color: #fff; font-size: 11px; display: flex; align-items: center; justify-content: center; opacity: 0; transform: scale(.6); transition: all .15s; }
    .selected-media .gm-centang { opacity: 1; transform: none; }
    .gm-gambar { height: 104px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .gm-gambar img { width: 100%; height: 100%; object-fit: cover; }
    .gm-gambar .fa { font-size: 36px; }
    .gm-isi { padding: 8px 10px; min-width: 0; }
    .gm-nama { font-size: 12px; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .gm-ket { font-size: 11px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .gm-kolom, .gm-judul { display: none; }
    .gm-aksi { position: absolute; right: 6px; top: 6px; z-index: 3; display: flex; gap: 4px; opacity: 0; transition: opacity .15s; }
    .media-grid-item:hover .gm-aksi, .media-grid-item:focus-within .gm-aksi { opacity: 1; }
    @media (hover: none) { .gm-aksi { opacity: 1; } }
    .gm-aksi .btn { width: 28px; height: 28px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; border: 0; border-radius: 8px; background: rgba(255, 255, 255, .95); color: #475569; box-shadow: 0 1px 4px rgba(15, 23, 42, .25); }
    .gm-aksi .btn:hover { background: #2563eb; color: #fff; }
    .gm-aksi .btn-delete-media:hover { background: #dc2626; }

    /* Tampilan daftar rinci */
    .gm-daftar #global-media-grid { display: block; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
    .gm-daftar .gm-judul, .gm-daftar .media-grid-item { display: grid; grid-template-columns: 24px 44px minmax(0, 1fr) 60px 80px 130px 130px 98px; align-items: center; column-gap: 12px; padding: 7px 14px; }
    .gm-daftar .gm-judul { font-size: 12px; font-weight: 600; color: #475569; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
    .gm-daftar .media-grid-item { border: 0; border-radius: 0; box-shadow: none; transform: none; }
    .gm-daftar .media-grid-col + .media-grid-col .media-grid-item { border-top: 1px solid #eef2f7; }
    .gm-daftar .media-grid-item:hover { background: #f0f7ff; }
    .gm-daftar .media-grid-item:focus { outline-offset: -2px; }
    .gm-daftar .selected-media, .gm-daftar .selected-media:hover { background: #dbeafe; }
    .gm-daftar .gm-centang { position: static; opacity: 1; transform: none; background: #fff; color: transparent; border: 2px solid #cbd5e1; }
    .gm-daftar .selected-media .gm-centang { background: #2563eb; border-color: #2563eb; color: #fff; }
    .gm-daftar .gm-gambar { width: 44px; height: 44px; border-radius: 8px; }
    .gm-daftar .gm-gambar .fa { font-size: 22px; }
    .gm-daftar .gm-isi { padding: 0; }
    .gm-daftar .gm-nama { font-size: 13px; }
    .gm-daftar .gm-ket { display: none; }
    .gm-daftar .gm-kolom { display: block; font-size: 12px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .gm-daftar .gm-aksi { position: static; opacity: 1; justify-content: flex-end; }
    .gm-daftar .gm-aksi .btn { box-shadow: none; border: 1px solid #dbe2ea; }

    /* Kolom disk, hanya untuk admin website utama */
    .gm-ada-disk.gm-daftar .gm-judul, .gm-ada-disk.gm-daftar .media-grid-item { grid-template-columns: 24px 44px minmax(0, 1fr) 54px 74px 110px 112px 122px 98px; }
    .gm-gulir:not(.gm-ada-disk) .gm-k-disk { display: none !important; }
    .gm-ket-disk { font-size: 11px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .gm-daftar .gm-ket-disk { display: none; }

    /* Bilah bawah */
    .gm-kaki { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 14px; padding: 12px 20px; border-top: 1px solid #e8edf3; background: #fff; font-size: 13px; }
    .gm-terpilih { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1 1 200px; }
    .gm-terpilih img, .gm-terpilih > .fa { width: 36px; height: 36px; border-radius: 8px; object-fit: cover; flex-shrink: 0; background: #f1f5f9; }
    .gm-terpilih > .fa { display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16px; }
    .gm-terpilih div { min-width: 0; line-height: 1.35; }
    .gm-terpilih b, .gm-terpilih small { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .gm-kaki .btn { border-radius: 9px; font-size: 13px; font-weight: 600; padding: 7px 16px; }

    .upload-dropzone { border: 2px dashed #bfdbfe; border-radius: 16px; background: linear-gradient(180deg, #f8fbff, #eff6ff); padding: 44px 20px; cursor: pointer; transition: all .2s; max-width: 620px; margin: 0 auto; }
    .upload-dropzone:hover, .upload-dropzone.dragover { border-color: #2563eb; background: #e6f0ff; }
    .upload-dropzone.dragover { box-shadow: 0 0 0 4px rgba(37, 99, 235, .18); }
    .upload-dropzone .dropzone-icon { width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #2563eb; background: #fff; box-shadow: 0 6px 16px -6px rgba(37, 99, 235, .45); transition: transform .2s; }
    .upload-dropzone:hover .dropzone-icon, .upload-dropzone.dragover .dropzone-icon { transform: translateY(-3px); }
    .upload-dropzone .dropzone-title { font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 4px; }
    .upload-dropzone .dropzone-desc { font-size: 13px; color: #64748b; margin-bottom: 16px; }
    #g-upload.active { display: flex; flex-direction: column; flex: 0 1 calc(52vh + 48px); min-height: 0; overflow-y: auto; }
    #g-upload::before, #g-upload::after { content: ''; margin: auto; }
    #g-upload > div { width: 100%; }
    #g-pre-upload-list { max-height: 34vh; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 12px; padding: 4px 14px; margin-bottom: 14px; background: #fff; }
    #g-pre-upload-list > :last-child { border-bottom: 0 !important; }

    /* Editor gambar menggantikan isi modal selama dipakai */
    .gm-mode-edit > :not(#gm-edit) { display: none !important; }
    .modal-content:not(.gm-mode-edit) > #gm-edit { display: none; }

    @media (max-width: 991px) {
        .gm-daftar .gm-judul, .gm-daftar .media-grid-item { grid-template-columns: 24px 44px minmax(0, 1fr) 56px 76px 126px 98px; }
        .gm-ada-disk.gm-daftar .gm-judul, .gm-ada-disk.gm-daftar .media-grid-item { grid-template-columns: 24px 44px minmax(0, 1fr) 54px 74px 104px 122px 98px; }
        .gm-k-oleh { display: none !important; }
    }
    @media (max-width: 767px) {
        #globalMediaModal .modal-dialog { margin: 8px; }
        #globalMediaModal .gm-kepala { padding: 12px 14px; gap: 10px; }
        #globalMediaTab { order: 5; margin: 0; width: 100%; }
        #globalMediaTab .nav-item { flex: 1; text-align: center; }
        .gm-tutup { margin-left: auto; }
        .gm-kepala small { display: none; }
        #globalMediaModal .modal-body { padding: 12px 14px 0; }
        #globalMediaModal .modal-content { max-height: calc(100vh - 16px); }
        .gm-gulir { margin: 0 -14px; padding: 12px 14px; flex-basis: 60vh; }
        .gm-cari { flex-basis: 100%; }
        .gm-jenis { flex: 1 1 0; min-width: 0; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .gm-jenis button { white-space: nowrap; flex-shrink: 0; }
        .gm-terima { flex: 1 1 0; min-width: 0; }
        #gm-total { font-size: 12px; }
        .gm-kaki { padding: 10px 14px; }
        #global-media-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .gm-daftar .gm-judul, .gm-daftar .gm-kolom { display: none; }
        .gm-daftar .gm-ket, .gm-daftar .gm-ket-disk { display: block; }
        .gm-daftar .media-grid-item, .gm-ada-disk.gm-daftar .media-grid-item { grid-template-columns: 22px 44px minmax(0, 1fr) 62px; column-gap: 10px; padding: 8px 10px; }
        .gm-daftar .gm-aksi { flex-wrap: wrap; }
    }
</style>
<div class="modal fade" id="globalMediaModal" tabindex="-1" role="dialog" aria-labelledby="globalMediaModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            @include('cms::backend.layout.image_editor')
            <div class="gm-kepala">
                <span class="gm-ikon"><i class="fa fa-picture-o"></i></span>
                <div>
                    <h5 class="modal-title" id="globalMediaModalLabel">Pilih Media</h5>
                    <small>Ambil dari pustaka atau unggah berkas baru</small>
                </div>
                <ul class="nav" id="globalMediaTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="g-library-tab" data-toggle="tab" href="#g-library" role="tab"
                            aria-controls="g-library" aria-selected="true"><i class="fa fa-folder-open mr-1"></i> Pustaka</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="g-upload-tab" data-toggle="tab" href="#g-upload" role="tab"
                            aria-controls="g-upload" aria-selected="false"><i class="fa fa-cloud-upload mr-1"></i> Unggah Baru</a>
                    </li>
                </ul>
                <button type="button" class="gm-tutup" data-dismiss="modal" aria-label="Tutup"><i class="fa fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="tab-content" id="globalMediaTabContent">
                    <div class="tab-pane fade show active" id="g-library" role="tabpanel"
                        aria-labelledby="g-library-tab">
                        <div class="gm-alat">
                            <div class="gm-cari">
                                <i class="fa fa-search"></i>
                                <input type="text" id="g-library-search" class="form-control" placeholder="Cari nama berkas, lalu tekan Enter" aria-label="Cari nama berkas">
                                <button type="button" id="g-library-search-btn" title="Cari" aria-label="Cari"><i class="fa fa-arrow-right"></i></button>
                            </div>
                            <div class="gm-jenis" role="group" aria-label="Jenis berkas">
                                <button type="button" data-ext="" aria-pressed="true">Semua</button>
                                <button type="button" data-ext="jpg,jpeg,png,webp,gif,svg,ico" aria-pressed="false">Gambar</button>
                                <button type="button" data-ext="pdf,doc,docx,xls,xlsx,ppt,pptx,txt,rtf,csv" aria-pressed="false">Dokumen</button>
                                <button type="button" data-ext="mp4,mkv,avi,mov,webm,mp3,wav,ogg" aria-pressed="false">Video &amp; Audio</button>
                                <button type="button" data-ext="zip,rar,7z,tar,gz" aria-pressed="false">Arsip</button>
                            </div>
                            <div class="gm-terima" style="display:none"></div>
                            <div class="gm-tampilan ml-auto" role="group" aria-label="Tampilan media">
                                <button type="button" data-tampilan="kotak" aria-pressed="true" title="Tampilan kotak" aria-label="Tampilan kotak"><i class="fa fa-th-large"></i></button>
                                <button type="button" data-tampilan="daftar" aria-pressed="false" title="Tampilan daftar rinci" aria-label="Tampilan daftar rinci"><i class="fa fa-list"></i></button>
                            </div>
                        </div>
                        <div id="g-library-search-info" class="text-muted mb-2" style="display:none; font-size: 12px;"></div>
                        <input type="hidden" id="global-library-select" value="">
                        <div class="gm-gulir {{ auth()->user()?->isAdmin() && (!config('modules.multisite_enabled') || is_main_domain()) ? 'gm-ada-disk' : '' }}">
                            <div id="global-media-grid">
                                <div class="gm-judul"><span></span><span></span><span>Nama</span><span>Jenis</span><span>Ukuran</span><span class="gm-k-oleh">Pengunggah</span><span class="gm-k-disk">Disk</span><span>Tanggal</span><span></span></div>
                                <div class="gm-penuh text-center py-5" id="global-media-loading" style="display:none;">
                                    <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                                    <p class="mt-2 mb-0 text-muted">Memuat media...</p>
                                </div>
                                <div class="gm-penuh text-center text-muted py-5" id="global-media-empty" style="display:none;">
                                    <i class="fa fa-folder-open-o fa-3x mb-2" style="opacity:.45"></i>
                                    <p class="mb-0">Belum ada media di pustaka.</p>
                                </div>
                            </div>
                            <div class="text-center mt-3">
                                <button type="button" class="btn btn-sm btn-outline-primary px-3" id="btn-load-more-media"
                                    style="display:none; border-radius: 9px;">Muat Lebih Banyak</button>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade text-center py-4" id="g-upload" role="tabpanel"
                        aria-labelledby="g-upload-tab">
                        <input type="file" id="g-ajax-upload-input" class="initialized-gmedia" style="display:none;"
                            multiple>

                        <div id="g-upload-alert" class="alert alert-danger"
                            style="display:none; max-width: 620px; margin: 0 auto 15px; text-align: left; border-radius: 12px;"></div>

                        <div id="g-upload-ui">
                            <div class="upload-dropzone" id="g-dropzone">
                                <div class="dropzone-icon">
                                    <i class="fa fa-cloud-upload"></i>
                                </div>
                                <div class="dropzone-title">Tarik &amp; lepaskan berkas di sini</div>
                                <div class="dropzone-desc">Maksimal {{ size_as_kb(\Leazycms\Web\Support\MediaQuota::maxBytes()) }} per berkas, bisa beberapa sekaligus</div>
                                <button type="button" class="btn btn-primary px-4" id="btn-trigger-upload" style="border-radius: 10px;">
                                    <i class="fa fa-folder-open mr-1"></i> Pilih Berkas
                                </button>
                            </div>
                        </div>

                        <div id="g-pre-upload-preview"
                            style="display:none; max-width: 620px; margin: 0 auto; text-align: left;">
                            <h6 class="mb-2 font-weight-bold" style="color:#0f172a">Berkas siap diunggah</h6>
                            <div id="g-pre-upload-list">
                            </div>
                            <div class="text-right">
                                <button type="button" class="btn btn-light border mr-2" style="border-radius: 9px;"
                                    id="btn-cancel-upload">Batal</button>
                                <button type="button" class="btn btn-primary" id="btn-start-upload" style="border-radius: 9px;"><i
                                        class="fa fa-upload mr-1"></i> Mulai Unggah</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="gm-kaki">
                @php
                    $tenantFilesQuery = \Leazycms\FLC\Models\File::query();
                    if (config('modules.multisite_enabled') && !is_main_domain()) {
                        if (app()->has('tenant') && function_exists('tenant') && tenant()) {
                            $tenantData = tenant();
                            $parkedDomain = \Illuminate\Support\Facades\Cache::rememberForever("tenant:{$tenantData->id}:parked_domain", function () use ($tenantData) {
                                return \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                                    ->where('tenant_id', $tenantData->id)
                                    ->where('name', 'parked_domain')
                                    ->value('value') ?: '';
                            });
                            if ($parkedDomain === '') $parkedDomain = null;
                            $allowedHosts = array_values(array_filter([
                                $tenantData->domain,
                                $parkedDomain,
                                $tenantData->getAttribute('matched_parked_domain'),
                                request()->getHttpHost(),
                                request()->getHost()
                            ]));
                            $tenantFilesQuery->whereIn('host', $allowedHosts);
                        } else {
                            $tenantFilesQuery->where('host', request()->getHttpHost());
                        }
                    }

                    $totalFiles = $tenantFilesQuery->count();
                    $totalSizeBytes = $tenantFilesQuery->sum('file_size');

                    $formattedSize = '0 B';
                    if ($totalSizeBytes > 0) {
                        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                        $power = $totalSizeBytes > 0 ? floor(log($totalSizeBytes, 1024)) : 0;
                        $formattedSize = number_format($totalSizeBytes / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
                    }
                @endphp
                <div class="gm-terpilih" id="gm-terpilih" aria-live="polite" style="display:none"></div>
                <div class="text-muted" id="gm-total" style="flex: 1 1 200px">
                    <i class="fa fa-hdd-o text-info mr-1"></i> Total: <b class="text-dark"
                        id="g-total-media-count">{{ number_format($totalFiles, 0, ',', '.') }}</b> file (<b
                        class="text-dark" id="g-total-media-size">{{ $formattedSize }}</b>)
                    @if (auth()->user()?->isAdmin() && (!config('modules.multisite_enabled') || is_main_domain()))
                        <span class="ml-2" title="Berkas baru disimpan di disk ini"><i class="fa fa-database text-info mr-1"></i>Disk: <b class="text-dark">{{ \Leazycms\Web\Support\MediaQuota::diskLabel(null) }} ({{ config('filesystems.default') }})</b></span>
                    @endif
                </div>

                @if(config('modules.multisite_enabled') && !is_main_domain())
                    @php
                        $tenantData = tenant();
                        $diskSpaceMB = $tenantData ? ($tenantData->disk_space ?? 0) : 0;
                        $diskSpaceBytes = $diskSpaceMB * 1024 * 1024;
                        $percentUsed = 0;
                        if ($diskSpaceBytes > 0) {
                            $percentUsed = min(100, round(($totalSizeBytes / $diskSpaceBytes) * 100, 1));
                        }
                    @endphp
                    @if($diskSpaceMB > 0)
                        @php
                            $sisaBytes = max(0, $diskSpaceBytes - $totalSizeBytes);
                            $sisaMB = round($sisaBytes / 1024 / 1024, 2);
                        @endphp
                        <div class="d-flex align-items-center" style="flex: 0 1 280px;" id="g-disk-space-container">
                            <div class="mr-2 text-right" style="line-height: 1.2;">
                                <div class="text-muted" style="font-size: 10px;">{{ $diskSpaceMB }} MB</div>
                                <div class="font-weight-bold g-disk-sisa-text {{ $sisaMB <= ($diskSpaceMB * 0.1) ? 'text-danger' : 'text-success' }}"
                                    style="font-size: 11px;">Sisa: {{ $sisaMB }} MB</div>
                            </div>
                            <div class="progress flex-grow-1" style="height: 12px; border-radius: 6px;"
                                title="{{ $formattedSize }} terpakai dari {{ $diskSpaceMB }} MB (Sisa: {{ $sisaMB }} MB)">
                                <div class="progress-bar g-disk-progress-bar {{ $percentUsed >= 90 ? 'bg-danger' : ($percentUsed >= 70 ? 'bg-warning' : 'bg-success') }}"
                                    role="progressbar" style="width: {{ $percentUsed }}%;" aria-valuenow="{{ $percentUsed }}"
                                    aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <span
                                class="ml-2 font-weight-bold g-disk-percent-text {{ $percentUsed >= 90 ? 'text-danger' : 'text-muted' }}"
                                style="font-size: 11px;">{{ $percentUsed }}%</span>
                        </div>
                    @else
                        <div class="text-muted"><i class="fa fa-infinity text-primary"></i> Kapasitas Unmetered</div>
                    @endif
                @endif
                <div class="ml-auto text-nowrap">
                    <button type="button" class="btn btn-light border mr-1" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btn-use-selected-media" disabled><i class="fa fa-check mr-1"></i> Gunakan</button>
                </div>
                <script>
                    window.tenantDiskSpaceBytes = {{ (config('modules.multisite_enabled') && !is_main_domain() && isset($diskSpaceBytes) && $diskSpaceBytes > 0) ? $diskSpaceBytes : 'null' }};
                    window.tenantUsedSpaceBytes = {{ isset($totalSizeBytes) ? $totalSizeBytes : 0 }};
                </script>
            </div>
        </div>
    </div>
</div>

<script>
    var currentFileInput = null;
    var currentFileWrapper = null;
    var currentTextInput = null;
    window.currentSummernoteObj = null;
    window.gmediaTags = window.gmediaTags || {};

    function gmediaMd5(string) {
        function rotateLeft(lValue, iShiftBits) {
            return (lValue << iShiftBits) | (lValue >>> (32 - iShiftBits));
        }
        function addUnsigned(lX, lY) {
            var lX4 = (lX & 0x40000000), lY4 = (lY & 0x40000000);
            var lX8 = (lX & 0x80000000), lY8 = (lY & 0x80000000);
            var lResult = (lX & 0x3FFFFFFF) + (lY & 0x3FFFFFFF);
            if (lX4 & lY4) return (lResult ^ 0x80000000 ^ lX8 ^ lY8);
            if (lX4 | lY4) {
                if (lResult & 0x40000000) return (lResult ^ 0xC0000000 ^ lX8 ^ lY8);
                else return (lResult ^ 0x40000000 ^ lX8 ^ lY8);
            } else {
                return (lResult ^ lX8 ^ lY8);
            }
        }
        function F(x, y, z) { return (x & y) | ((~x) & z); }
        function G(x, y, z) { return (x & z) | (y & (~z)); }
        function H(x, y, z) { return (x ^ y ^ z); }
        function I(x, y, z) { return (y ^ (x | (~z))); }
        function FF(a, b, c, d, x, s, ac) {
            a = addUnsigned(a, addUnsigned(addUnsigned(F(b, c, d), x), ac));
            return addUnsigned(rotateLeft(a, s), b);
        }
        function GG(a, b, c, d, x, s, ac) {
            a = addUnsigned(a, addUnsigned(addUnsigned(G(b, c, d), x), ac));
            return addUnsigned(rotateLeft(a, s), b);
        }
        function HH(a, b, c, d, x, s, ac) {
            a = addUnsigned(a, addUnsigned(addUnsigned(H(b, c, d), x), ac));
            return addUnsigned(rotateLeft(a, s), b);
        }
        function II(a, b, c, d, x, s, ac) {
            a = addUnsigned(a, addUnsigned(addUnsigned(I(b, c, d), x), ac));
            return addUnsigned(rotateLeft(a, s), b);
        }
        function convertToWordArray(str) {
            var lWordCount;
            var lMessageLength = str.length;
            var lNumberOfWords_temp1 = lMessageLength + 8;
            var lNumberOfWords_temp2 = (lNumberOfWords_temp1 - (lNumberOfWords_temp1 % 64)) / 64;
            var lNumberOfWords = (lNumberOfWords_temp2 + 1) * 16;
            var lWordArray = Array(lNumberOfWords - 1);
            var lBytePosition = 0;
            var lByteCount = 0;
            while (lByteCount < lMessageLength) {
                lWordCount = (lByteCount - (lByteCount % 4)) / 4;
                lBytePosition = (lByteCount % 4) * 8;
                lWordArray[lWordCount] = (lWordArray[lWordCount] | (str.charCodeAt(lByteCount) << lBytePosition));
                lByteCount++;
            }
            lWordCount = (lByteCount - (lByteCount % 4)) / 4;
            lBytePosition = (lByteCount % 4) * 8;
            lWordArray[lWordCount] = lWordArray[lWordCount] | (0x80 << lBytePosition);
            lWordArray[lNumberOfWords - 2] = lMessageLength << 3;
            lWordArray[lNumberOfWords - 1] = lMessageLength >>> 29;
            return lWordArray;
        }
        function wordToHex(lValue) {
            var WordToHexValue = "", WordToHexValue_temp = "", lByte, lCount;
            for (lCount = 0; lCount <= 3; lCount++) {
                lByte = (lValue >>> (lCount * 8)) & 255;
                WordToHexValue_temp = "0" + lByte.toString(16);
                WordToHexValue = WordToHexValue + WordToHexValue_temp.substr(WordToHexValue_temp.length - 2, 2);
            }
            return WordToHexValue;
        }
        var x = Array();
        var k, AA, BB, CC, DD, a, b, c, d;
        var S11 = 7, S12 = 12, S13 = 17, S14 = 22;
        var S21 = 5, S22 = 9, S23 = 14, S24 = 20;
        var S31 = 4, S32 = 11, S33 = 16, S34 = 23;
        var S41 = 6, S42 = 10, S43 = 15, S44 = 21;

        string = String(string);
        x = convertToWordArray(string);
        a = 0x67452301; b = 0xEFCDAB89; c = 0x98BADCFE; d = 0x10325476;

        for (k = 0; k < x.length; k += 16) {
            AA = a; BB = b; CC = c; DD = d;
            a = FF(a, b, c, d, x[k + 0], S11, 0xD76AA478);
            d = FF(d, a, b, c, x[k + 1], S12, 0xE8C7B756);
            c = FF(c, d, a, b, x[k + 2], S13, 0x242070DB);
            b = FF(b, c, d, a, x[k + 3], S14, 0xC1BDCEEE);
            a = FF(a, b, c, d, x[k + 4], S11, 0xF57C0FAF);
            d = FF(d, a, b, c, x[k + 5], S12, 0x4787C62A);
            c = FF(c, d, a, b, x[k + 6], S13, 0xA8304613);
            b = FF(b, c, d, a, x[k + 7], S14, 0xFD469501);
            a = FF(a, b, c, d, x[k + 8], S11, 0x698098D8);
            d = FF(d, a, b, c, x[k + 9], S12, 0x8B44F7AF);
            c = FF(c, d, a, b, x[k + 10], S13, 0xFFFF5BB1);
            b = FF(b, c, d, a, x[k + 11], S14, 0x895CD7BE);
            a = FF(a, b, c, d, x[k + 12], S11, 0x6B901122);
            d = FF(d, a, b, c, x[k + 13], S12, 0xFD987193);
            c = FF(c, d, a, b, x[k + 14], S13, 0xA679438E);
            b = FF(b, c, d, a, x[k + 15], S14, 0x49B40821);
            a = GG(a, b, c, d, x[k + 1], S21, 0xF61E2562);
            d = GG(d, a, b, c, x[k + 6], S22, 0xC040B340);
            c = GG(c, d, a, b, x[k + 11], S23, 0x265E5A51);
            b = GG(b, c, d, a, x[k + 0], S24, 0xE9B6C7AA);
            a = GG(a, b, c, d, x[k + 5], S21, 0xD62F105D);
            d = GG(d, a, b, c, x[k + 10], S22, 0x2441453);
            c = GG(c, d, a, b, x[k + 15], S23, 0xD8A1E681);
            b = GG(b, c, d, a, x[k + 4], S24, 0xE7D3FBC8);
            a = GG(a, b, c, d, x[k + 9], S21, 0x21E1CDE6);
            d = GG(d, a, b, c, x[k + 14], S22, 0xC33707D6);
            c = GG(c, d, a, b, x[k + 3], S23, 0xF4D50D87);
            b = GG(b, c, d, a, x[k + 8], S24, 0x455A14ED);
            a = GG(a, b, c, d, x[k + 13], S21, 0xA9E3E905);
            d = GG(d, a, b, c, x[k + 2], S22, 0xFCEFA3F8);
            c = GG(c, d, a, b, x[k + 7], S23, 0x676F02D9);
            b = GG(b, c, d, a, x[k + 12], S24, 0x8D2A4C8A);
            a = HH(a, b, c, d, x[k + 5], S31, 0xFFFA3942);
            d = HH(d, a, b, c, x[k + 8], S32, 0x8771F681);
            c = HH(c, d, a, b, x[k + 11], S33, 0x6D9D6122);
            b = HH(b, c, d, a, x[k + 14], S34, 0xFDE5380C);
            a = HH(a, b, c, d, x[k + 1], S31, 0xA4BEEA44);
            d = HH(d, a, b, c, x[k + 4], S32, 0x4BDECFA9);
            c = HH(c, d, a, b, x[k + 7], S33, 0xF6BB4B60);
            b = HH(b, c, d, a, x[k + 10], S34, 0xBEBFBC70);
            a = HH(a, b, c, d, x[k + 13], S31, 0x289B7EC6);
            d = HH(d, a, b, c, x[k + 0], S32, 0xEAA127FA);
            c = HH(c, d, a, b, x[k + 3], S33, 0xD4EF3085);
            b = HH(b, c, d, a, x[k + 6], S34, 0x4881D05);
            a = HH(a, b, c, d, x[k + 9], S31, 0xD9D4D039);
            d = HH(d, a, b, c, x[k + 12], S32, 0xE6DB99E5);
            c = HH(c, d, a, b, x[k + 15], S33, 0x1FA27CF8);
            b = HH(b, c, d, a, x[k + 2], S34, 0xC4AC5665);
            a = II(a, b, c, d, x[k + 0], S41, 0xF4292244);
            d = II(d, a, b, c, x[k + 7], S42, 0x432AFF97);
            c = II(c, d, a, b, x[k + 14], S43, 0xAB9423A7);
            b = II(b, c, d, a, x[k + 5], S44, 0xFC93A039);
            a = II(a, b, c, d, x[k + 12], S41, 0x655B59C3);
            d = II(d, a, b, c, x[k + 3], S42, 0x8F0CCC92);
            c = II(c, d, a, b, x[k + 10], S43, 0xFFEFF47D);
            b = II(b, c, d, a, x[k + 1], S44, 0x85845DD1);
            a = II(a, b, c, d, x[k + 8], S41, 0x6FA87E4F);
            d = II(d, a, b, c, x[k + 15], S42, 0xFE2CE6E0);
            c = II(c, d, a, b, x[k + 6], S43, 0xA3014314);
            b = II(b, c, d, a, x[k + 13], S44, 0x4E0811A1);
            a = II(a, b, c, d, x[k + 4], S41, 0xF7537E82);
            d = II(d, a, b, c, x[k + 11], S42, 0xBD3AF235);
            c = II(c, d, a, b, x[k + 2], S43, 0x2AD7D2BB);
            b = II(b, c, d, a, x[k + 9], S44, 0xEB86D391);
            a = addUnsigned(a, AA);
            b = addUnsigned(b, BB);
            c = addUnsigned(c, CC);
            d = addUnsigned(d, DD);
        }
        return (wordToHex(a) + wordToHex(b) + wordToHex(c) + wordToHex(d)).toLowerCase();
    }
    window.gmediaMd5 = gmediaMd5;

    function selectMediaGridItem(elem, event) {
        if (event && $(event.target).closest('.btn-view-media').length > 0) return;
        if (event && $(event.target).closest('.btn-delete-media, .btn-edit-media').length > 0) return;
        if (event && $(event.target).closest('.btn-download-media').length > 0) {
            event.stopPropagation();
            return;
        }

        let isMultiple = currentFileInput && currentFileInput.prop('multiple');

        if (isMultiple) {
            $(elem).toggleClass('selected-media');

            let selectedVals = [];
            $('.media-grid-item.selected-media').each(function () {
                selectedVals.push($(this).data('val'));
            });
            $('#global-library-select').val(selectedVals.join(','));

            if (selectedVals.length > 0) {
                $('#btn-use-selected-media').removeAttr('disabled');
            } else {
                $('#btn-use-selected-media').attr('disabled', 'disabled');
            }
        } else {
            $('.media-grid-item').removeClass('selected-media');
            $(elem).addClass('selected-media');
            $('#global-library-select').val($(elem).data('val'));
            $('#btn-use-selected-media').removeAttr('disabled');
        }
        gmInfoTerpilih();
    }

    /* Bilah bawah: tampilkan berkas yang sedang dipilih */
    function gmInfoTerpilih() {
        let pilih = $('.media-grid-item.selected-media');
        let kotak = $('#gm-terpilih').empty().toggle(pilih.length > 0);
        $('#gm-total').toggle(pilih.length === 0);
        if (!pilih.length) return;
        let gambar = pilih.first().find('.gm-gambar').children().first().clone();
        kotak.append(gambar.removeClass('text-danger text-primary text-success text-warning text-info'));
        $('<div>').append($('<b>').text(pilih.length > 1 ? pilih.length + ' berkas dipilih' : pilih.data('val')))
            .append($('<small class="text-muted">').text(pilih.length > 1 ? pilih.map(function () { return $(this).data('val'); }).get().join(', ') : pilih.find('.gm-ket').text()))
            .appendTo(kotak);
    }

    window.updateDiskSpaceUI = function (addedBytes = 0) {
        if (addedBytes !== 0) {
            window.tenantUsedSpaceBytes += addedBytes;
            if (window.tenantUsedSpaceBytes < 0) window.tenantUsedSpaceBytes = 0;
        }

        let totalMediaEl = $('#g-total-media-count');
        let totalMediaSizeEl = $('#g-total-media-size');
        if (addedBytes !== 0 && totalMediaEl.length) {
            let count = parseInt(totalMediaEl.text().replace(/\./g, '')) || 0;
            let increment = addedBytes > 0 ? 1 : -1;
            count += increment;
            if (count < 0) count = 0;
            totalMediaEl.text(count.toLocaleString('id-ID'));
        }

        let formatSize = function (size) {
            if (size === 0) return '0 B';
            let pwr = Math.floor(Math.log(size) / Math.log(1024));
            let units = ['B', 'KB', 'MB', 'GB', 'TB'];
            return (size / Math.pow(1024, pwr)).toFixed(2).replace('.00', '') + ' ' + units[pwr];
        };

        if (totalMediaSizeEl.length) {
            totalMediaSizeEl.text(formatSize(window.tenantUsedSpaceBytes));
        }

        if (window.tenantDiskSpaceBytes !== null && window.tenantDiskSpaceBytes > 0) {
            let diskMB = (window.tenantDiskSpaceBytes / 1024 / 1024).toFixed(0);
            let usedBytes = window.tenantUsedSpaceBytes;
            let sisaBytes = Math.max(0, window.tenantDiskSpaceBytes - usedBytes);
            let sisaMB = (sisaBytes / 1024 / 1024).toFixed(2);
            let percent = Math.min(100, Math.round((usedBytes / window.tenantDiskSpaceBytes) * 100 * 10) / 10);

            let barClass = percent >= 90 ? 'bg-danger' : (percent >= 70 ? 'bg-warning' : 'bg-success');
            let textClass = percent >= 90 ? 'text-danger' : 'text-muted';
            let sisaClass = sisaBytes <= (window.tenantDiskSpaceBytes * 0.1) ? 'text-danger' : 'text-success';
            let uStr = formatSize(usedBytes);

            let diskContainer = $('#g-disk-space-container');
            if (diskContainer.length) {
                diskContainer.find('.g-disk-sisa-text').removeClass('text-danger text-success').addClass(sisaClass).text('Sisa: ' + sisaMB + ' MB');

                let progressBar = diskContainer.find('.g-disk-progress-bar');
                progressBar.removeClass('bg-danger bg-warning bg-success').addClass(barClass)
                    .css('width', percent + '%')
                    .attr('aria-valuenow', percent);

                diskContainer.find('.g-disk-percent-text').removeClass('text-danger text-muted').addClass(textClass).text(percent + '%');
                diskContainer.find('.progress').attr('title', uStr + ' terpakai dari ' + diskMB + ' MB (Sisa: ' + sisaMB + ' MB)');
            }
        }
    };

    /* Isi atribut accept (jenis MIME atau .ekstensi) menjadi daftar ekstensi; kosong berarti semua boleh */
    function gmJenisDariAccept(daftar) {
        const peta = {
            'image/*': ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'], 'image/jpeg': ['jpg', 'jpeg'], 'image/jpg': ['jpg', 'jpeg'],
            'image/png': ['png'], 'image/gif': ['gif'], 'image/webp': ['webp'], 'image/svg+xml': ['svg'], 'image/svg': ['svg'],
            'image/x-icon': ['ico'], 'image/vnd.microsoft.icon': ['ico'],
            'video/*': ['mp4', 'mkv', 'avi', 'mov', 'webm'], 'video/mp4': ['mp4'], 'video/x-matroska': ['mkv'], 'video/x-msvideo': ['avi'],
            'audio/*': ['mp3', 'wav', 'ogg'], 'application/pdf': ['pdf'],
            'application/zip': ['zip'], 'application/x-rar-compressed': ['rar'], 'application/vnd.rar': ['rar'],
            'application/msword': ['doc'], 'application/vnd.openxmlformats-officedocument.wordprocessingml.document': ['docx'],
            'application/vnd.ms-excel': ['xls'], 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': ['xlsx'],
            'application/vnd.ms-powerpoint': ['ppt'], 'application/vnd.openxmlformats-officedocument.presentationml.presentation': ['pptx'],
            'text/csv': ['csv']
        };
        return [...new Set(daftar.flatMap(jenis => jenis.startsWith('.') ? [jenis.substring(1)] : (peta[jenis] || [])))];
    }

    $(function () {
        function initGlobalFilePickers() {
            let uninitialized = $('input[type="file"]').not('.initialized-gmedia');

            uninitialized.each(function () {
                let $fileInput = $(this);
                if ($fileInput.hasClass('upload') || $fileInput.closest('.mediaupload').length > 0) return;

                /* Ignore Summernote hidden file inputs */
                if ($fileInput.attr('id') === 'replaceImageInput' || $fileInput.attr('id') === 'fileUploadInput' || $fileInput.hasClass('note-image-input') || $fileInput.hasClass('note-video-clip') || $fileInput.hasClass('note-audio-input') || $fileInput.closest('.note-modal').length > 0 || $fileInput.closest('.note-editor').length > 0) return;

                $fileInput.addClass('initialized-gmedia').hide();

                let wrapper = $('<div class="global-file-wrapper mb-2"></div>');
                let btn = $('<button type="button" class="btn btn-outline-primary btn-sm btn-open-gmedia"><i class="fa fa-folder-open"></i> Pilih / Upload Media</button>');
                let clearBtn = $('<button type="button" class="btn btn-outline-danger btn-sm btn-clear-gmedia ml-2" style="display:none;" title="Hapus File"><i class="fa fa-times"></i></button>');
                let previewArea = $('<div class="media-preview-area mt-2" style="display:none; max-width: 200px; border: 1px solid #ddd; padding: 10px; border-radius: 5px; text-align: center; background: #fff;"></div>');

                wrapper.append(btn).append(clearBtn).append(previewArea);
                $fileInput.after(wrapper);

                $fileInput.on('change', function () {
                    if (this.files && this.files.length > 0) {
                        let file = this.files[0];
                        let fileName = file.name;
                        let ext = fileName.split('.').pop().toLowerCase();
                        let isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext);

                        previewArea.empty().show();
                        if (isImage) {
                            let objectUrl = URL.createObjectURL(file);
                            let $img = $('<img>').attr('src', objectUrl).css({
                                'max-width': '100%',
                                'height': 'auto',
                                'max-height': '150px',
                                'object-fit': 'contain',
                                'margin-bottom': '5px'
                            });
                            previewArea.append($img);
                        } else {
                            let icon = 'fa-file';
                            if (['pdf'].includes(ext)) icon = 'fa-file-pdf text-danger';
                            else if (['doc', 'docx'].includes(ext)) icon = 'fa-file-word text-primary';
                            else if (['xls', 'xlsx'].includes(ext)) icon = 'fa-file-excel text-success';
                            else if (['zip', 'rar'].includes(ext)) icon = 'fa-file-archive text-warning';
                            else if (['mp4', 'mkv', 'avi'].includes(ext)) icon = 'fa-file-video text-info';
                            previewArea.append('<i class="fa ' + icon + ' fa-3x mb-2"></i>');
                        }
                        previewArea.append('<div style="font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="' + $('<i>').text(fileName).html().replace(/"/g, '&quot;') + '">' + $('<i>').text(fileName).html() + '</div>');

                        clearBtn.show();
                        btn.hide();
                        wrapper.siblings('input[type="hidden"].gmedia-hidden').remove();
                        let wrapperContainer = wrapper.closest('.media-input-wrapper');
                        if (wrapperContainer.length) {
                            wrapperContainer.find('input[type="hidden"]').not('.gmedia-hidden, [name="_token"], [name="_method"]').attr('disabled', 'disabled');
                        } else {
                            wrapper.siblings('input[type="hidden"]').not('.gmedia-hidden, [name="_token"], [name="_method"]').attr('disabled', 'disabled');
                        }
                        let fieldName = $fileInput.attr('name') || $fileInput.data('name');
                        let prevWrap = $();
                        let inputWrap = wrapper.closest('.media-input-wrapper');
                        if (inputWrap.length) {
                            prevWrap = inputWrap.prevAll('.media-preview-wrapper').first();
                            if (!prevWrap.length) prevWrap = inputWrap.nextAll('.media-preview-wrapper').first();
                        } else {
                            prevWrap = wrapper.siblings('.media-preview-wrapper').first();
                        }
                        if (!prevWrap.length && fieldName) {
                            prevWrap = wrapper.closest('form, body').find('.btn-remove-media[data-field="' + fieldName.replace('[]', '') + '"]').closest('.media-preview-wrapper');
                        }
                        
                        if (prevWrap.length) {
                            prevWrap.find('input[type="hidden"]').attr('disabled', 'disabled').val('');
                            prevWrap.attr('style', 'display: none !important;').removeClass('d-inline-flex d-flex').hide();
                        }
                        $fileInput.removeAttr('disabled');
                    }
                });

                btn.on('click', function () {
                    currentFileInput = $fileInput;
                    currentFileWrapper = wrapper;

                    let acceptAttr = $fileInput.attr('accept');
                    if (acceptAttr) {
                        let acceptedExts = acceptAttr.split(',').map(s => s.trim().toLowerCase());
                        let allowedExts = gmJenisDariAccept(acceptedExts);

                        $('#globalMediaModal').data('allowedExts', allowedExts);
                    } else {
                        $('#globalMediaModal').removeData('allowedExts');
                    }

                    siapkanPustaka();

                    $('#globalMediaModal').modal('show');
                });

                clearBtn.on('click', function () {
                    $fileInput.val('');
                    previewArea.empty().hide();
                    wrapper.siblings('input[type="hidden"].gmedia-hidden').remove();
                    let wrapperContainer = wrapper.closest('.media-input-wrapper');
                    if (wrapperContainer.length) {
                        wrapperContainer.find('input[type="hidden"]').removeAttr('disabled');
                    } else {
                        wrapper.siblings('input[type="hidden"]').removeAttr('disabled');
                    }
                    $fileInput.removeAttr('disabled');
                    $(this).hide();
                    btn.show();
                });
            });
        }
        window.initGlobalFilePickers = initGlobalFilePickers;
        initGlobalFilePickers();

        $(document).on('click', '.btn-text-gmedia', function (e) {
            e.preventDefault();
            let target = $($(this).data('target'));
            if (!target.length) return;

            currentTextInput = target;
            currentFileInput = null;
            currentFileWrapper = null;

            let acceptAttr = target.attr('accept');
            if (acceptAttr) {
                let acceptedExts = acceptAttr.split(',').map(s => s.trim().toLowerCase());
                let allowedExts = gmJenisDariAccept(acceptedExts);
                $('#globalMediaModal').data('allowedExts', allowedExts);
            } else {
                $('#globalMediaModal').removeData('allowedExts');
            }

            siapkanPustaka();

            $('#globalMediaModal').modal('show');
        });

        /* Pemilih untuk skrip lain: pilihMedia({ jenis: ['jpg'], terpilih: fn(alamat), tutup: fn() }) */
        window.pilihMedia = function (opsi) {
            currentTextInput = currentFileInput = currentFileWrapper = null;
            window.currentSummernoteObj = null;
            penerimaMedia = opsi;
            if (opsi.jenis) $('#globalMediaModal').data('allowedExts', opsi.jenis); else $('#globalMediaModal').removeData('allowedExts');
            siapkanPustaka();
            $('#globalMediaModal').modal('show');
        };

        window.gmediaLoaded = false;
        let penerimaMedia = null;
        let currentMediaPage = 1;

        const gmGambar = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];
        const gmPratinjau = gmGambar.concat(['pdf', 'mp4', 'mkv', 'avi', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx']);

        /* Satu pembuat kartu untuk hasil pustaka dan berkas yang baru diunggah */
        function buatKartuMedia(media) {
            let nama = String(media.file_name), ext = nama.split('.').pop().toLowerCase();
            let ukuran = parseInt(media.file_size, 10) || 0;
            let tag = media.tag || gmediaMd5(String(ukuran));
            let alamat = '{{ url("media") }}/' + encodeURIComponent(nama);
            window.gmediaTags[nama] = tag;

            let teksUkuran = !ukuran ? '-' : (ukuran >= 1048576 ? (ukuran / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(ukuran / 1024)) + ' KB');
            let d = new Date(media.created_at || ''), pad = n => String(n).padStart(2, '0');
            let tanggal = isNaN(d.getTime()) ? '-' : pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());

            let gambar;
            if (gmGambar.includes(ext)) {
                gambar = $('<img loading="lazy">').attr({ src: alamat + (['svg', 'ico'].includes(ext) ? '' : '?size=small&tag=' + tag), alt: nama })
                    .on('error', function () { $(this).replaceWith('<i class="fa fa-picture-o text-muted"></i>'); });
            } else {
                let ikon = 'fa-file-o text-muted';
                if (ext === 'pdf') ikon = 'fa-file-pdf-o text-danger';
                else if (['doc', 'docx'].includes(ext)) ikon = 'fa-file-word-o text-primary';
                else if (['xls', 'xlsx', 'csv'].includes(ext)) ikon = 'fa-file-excel-o text-success';
                else if (['ppt', 'pptx'].includes(ext)) ikon = 'fa-file-powerpoint-o text-warning';
                else if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) ikon = 'fa-file-archive-o text-warning';
                else if (['mp4', 'mkv', 'avi', 'mov', 'webm'].includes(ext)) ikon = 'fa-file-video-o text-info';
                else if (['mp3', 'wav', 'ogg'].includes(ext)) ikon = 'fa-file-audio-o text-success';
                gambar = $('<i class="fa">').addClass(ikon);
            }

            let aksi = $('<div class="gm-aksi">');
            if (gmPratinjau.includes(ext)) {
                $('<button type="button" class="btn btn-view-media" title="Pratinjau" aria-label="Pratinjau"><i class="fa fa-eye"></i></button>')
                    .attr({ 'data-media': alamat, 'data-ext': ext, 'data-tag': tag, 'data-size': ukuran }).appendTo(aksi);
            } else {
                $('<a download class="btn btn-download-media" title="Unduh" aria-label="Unduh"><i class="fa fa-download"></i></a>').attr('href', alamat).appendTo(aksi);
            }
            if (media.id && media.can_edit) {
                $('<button type="button" class="btn btn-edit-media" title="Edit gambar" aria-label="Edit gambar"><i class="fa fa-crop"></i></button>').appendTo(aksi);
            }
            if (media.can_delete !== false) {
                $('<button type="button" class="btn btn-delete-media" title="Hapus berkas" aria-label="Hapus berkas"><i class="fa fa-trash"></i></button>').attr('data-media', nama).appendTo(aksi);
            }

            let judul = $('<div class="gm-nama">').attr('title', nama).text(nama);
            if (media.is_private) judul.prepend('<i class="fa fa-lock text-warning mr-1" title="Berkas privat, tidak terbuka untuk umum"></i>');
            let kolom = (teks, kelas) => $('<span class="gm-kolom">').addClass(kelas || '').attr('title', teks).text(teks);

            let kartu = $('<div class="media-grid-item" tabindex="0" onclick="selectMediaGridItem(this, event)">')
                .attr({ 'data-val': nama, 'data-tag': tag, 'data-size': ukuran })
                .append('<span class="gm-centang"><i class="fa fa-check"></i></span>', $('<div class="gm-gambar">').append(gambar),
                    $('<div class="gm-isi">').append(judul, $('<div class="gm-ket">').text(ext.toUpperCase() + ' · ' + teksUkuran + ' · ' + tanggal.split(' ')[0]),
                        media.disk ? $('<div class="gm-ket-disk" title="Disk penyimpanan">').text(media.disk).prepend('<i class="fa fa-hdd-o mr-1"></i>') : null),
                    kolom(ext.toUpperCase()), kolom(teksUkuran), kolom(media.uploader || '-', 'gm-k-oleh'), kolom(media.disk || '-', 'gm-k-disk'), kolom(tanggal), aksi);

            return $('<div class="media-grid-col">').attr('data-ext', ext).data('media', media).append(kartu);
        }

        /* Pasang hasil simpan ke daftar tanpa memuat ulang */
        function gmPasangHasilEdit(kolomLama, res, lama) {
            let baru = res.mode === 'new';
            let kolom = buatKartuMedia($.extend({}, lama, { id: res.file.id, file_name: res.file.file_name, file_size: res.file.file_size, tag: res.file.tag },
                baru ? { created_at: new Date().toISOString(), uploader: @json(auth()->user()?->name), can_delete: true } : {}));
            let gambar = kolom.find('.gm-gambar img');
            gambar.attr('src', gambar.attr('src') + '&t=' + Date.now()); /* ukuran berkas bisa kebetulan sama */
            if (baru) {
                $('#global-media-grid .gm-judul').after(kolom);
                updateDiskSpaceUI(Number(res.file.file_size) || 0);
                kolom.children().first().trigger('click');
                $('.gm-gulir').scrollTop(0);
            } else {
                if (kolomLama.find('.selected-media').length) kolom.children().first().addClass('selected-media');
                kolomLama.replaceWith(kolom);
                window.tenantUsedSpaceBytes = Math.max(0, window.tenantUsedSpaceBytes + (Number(res.file.file_size) || 0) - (Number(lama.file_size) || 0));
                updateDiskSpaceUI(0);
                gmInfoTerpilih();
            }
            return kolom;
        }

        /* ===== Editor gambar (layout/image_editor) ===== */
        $('#global-media-grid').on('click', '.btn-edit-media', function (e) {
            e.stopPropagation();
            let kolom = $(this).closest('.media-grid-col'), isi = $('#globalMediaModal .modal-content').addClass('gm-mode-edit');
            GambarEditor.buka(kolom.data('media'), {
                terpasang: function (res, lama) { kolom = gmPasangHasilEdit(kolom, res, lama); },
                tutup: function () { isi.removeClass('gm-mode-edit'); kolom.find('.media-grid-item').trigger('focus'); }
            });
        });


        function gmTampilan(tampilan) {
            $('.gm-gulir').toggleClass('gm-daftar', tampilan === 'daftar');
            $('.gm-tampilan button').each(function () { this.setAttribute('aria-pressed', this.dataset.tampilan === tampilan); });
        }
        try { gmTampilan(localStorage.getItem('lz_pilih_media_tampilan') || 'kotak'); } catch (e) { }
        $('.gm-tampilan').on('click', 'button', function () {
            gmTampilan(this.dataset.tampilan);
            try { localStorage.setItem('lz_pilih_media_tampilan', this.dataset.tampilan); } catch (e) { }
        });
        $('.gm-jenis').on('click', 'button', function () {
            $('.gm-jenis button').attr('aria-pressed', 'false');
            this.setAttribute('aria-pressed', 'true');
            loadGlobalMedia(1);
        });
        $('#global-media-grid').on('keydown', '.media-grid-item', function (e) {
            if (e.target === this && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); this.click(); }
        }).on('dblclick', '.media-grid-item', function (e) {
            /* Klik dua kali langsung memakai berkas, kecuali pada isian yang menerima banyak berkas */
            if ($(e.target).closest('.gm-aksi').length || (currentFileInput && currentFileInput.prop('multiple'))) return;
            $('#btn-use-selected-media').trigger('click');
        });

        let gmJenisTermuat = null, gmPermintaan = 0;

        /* Jenis yang diminta ke server: batasan isian, atau saringan yang dipilih pengguna */
        function gmJenisDiminta() {
            let batas = $('#globalMediaModal').data('allowedExts') || [];
            return batas.length ? batas.join(',') : ($('.gm-jenis button[aria-pressed="true"]').data('ext') || '');
        }

        function siapkanPustaka() {
            let batas = $('#globalMediaModal').data('allowedExts') || [];
            $('.gm-jenis').toggle(!batas.length);
            $('.gm-terima').toggle(batas.length > 0).text('Isian ini menerima: ' + batas.map(e => e.toUpperCase()).join(', '));
            if (!window.gmediaLoaded || gmJenisTermuat !== gmJenisDiminta()) loadGlobalMedia(1);
        }

        function loadGlobalMedia(page) {
            let search = $('#g-library-search').val() || '', jenis = gmJenisDiminta(), nomor = ++gmPermintaan;
            if (page === 1) {
                $('#global-media-grid').find('.media-grid-col').remove();
                $('#global-library-select').val('');
                $('#btn-use-selected-media').attr('disabled', 'disabled');
                gmInfoTerpilih();
                $('#global-media-loading').show();
                $('#global-media-empty').hide();
                $('#btn-load-more-media').hide();
            } else {
                $('#btn-load-more-media').prop('disabled', true).text('Memuat...');
            }

            $.get('{{ route("global.media.list") }}', { page: page, search: search, ext: jenis }, function (response) {
                if (nomor !== gmPermintaan) return; /* saringan sudah diganti sebelum jawaban ini tiba */
                $('#global-media-loading').hide();
                window.gmediaLoaded = true;
                gmJenisTermuat = jenis;

                if (search !== '') {
                    $('#g-library-search-info').html('Ditemukan <b>' + (parseInt(response.total, 10) || 0) + '</b> berkas').show();
                } else {
                    $('#g-library-search-info').hide();
                }

                (response.data || []).forEach(function (media) {
                    $('#global-media-loading').before(buatKartuMedia(media));
                });
                $('#global-media-empty').toggle(!$('.media-grid-col').length).find('p')
                    .text(search !== '' || jenis !== '' ? 'Tidak ada berkas yang cocok. Coba kata atau jenis lain, atau unggah berkas baru.' : 'Belum ada media di pustaka.');

                if (response.current_page < response.last_page) {
                    $('#btn-load-more-media').prop('disabled', false).text('Muat Lebih Banyak').show();
                    currentMediaPage = response.current_page + 1;
                } else {
                    $('#btn-load-more-media').hide();
                }
            }).fail(function () {
                if (nomor !== gmPermintaan) return;
                $('#global-media-loading').hide();
                currentMediaPage = page;
                $('#btn-load-more-media').prop('disabled', false).text('Gagal memuat. Coba lagi?').show();
            });
        }

        $('#btn-load-more-media').on('click', function () {
            loadGlobalMedia(currentMediaPage);
        });

        $('#g-library-search').on('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                loadGlobalMedia(1);
            }
        });
        
        $('#g-library-search-btn').on('click', function () {
            loadGlobalMedia(1);
        });

        function initSummernotePickers() {
            setTimeout(function () {
                $('.note-toolbar').each(function () {
                    let $toolbar = $(this);
                    let $textarea = $toolbar.closest('.note-editor').prev('textarea');

                    if ($textarea.length && ($textarea.data('no-media') || $textarea.attr('id')?.indexOf('editor_') === 0)) {
                        $toolbar.find('.btn-summernote-gmedia').closest('.note-btn-group').remove();
                        return;
                    }

                    /* Hide default summernote insert buttons to avoid confusion */
                    $toolbar.find('button[data-original-title="Picture"], .note-icon-picture').closest('button').hide();

                    if ($toolbar.find('.btn-summernote-gmedia').length > 0) return;

                    let $btnGroup = $('<div class="note-btn-group btn-group note-insert"></div>');
                    let $btn = $('<button type="button" class="note-btn btn btn-light btn-sm btn-summernote-gmedia" tabindex="-1" title="Media Library"><i class="fa fa-file"></i> Sisipkan Media</button>');

                    $btn.on('click', function (e) {
                        e.preventDefault();
                        currentTextInput = null;
                        currentFileInput = null;
                        currentFileWrapper = null;

                        let context = $toolbar.closest('.note-editor').prev('.custom_html');
                        if (!context.length) {
                            context = $toolbar.closest('.note-editor').prev('textarea');
                        }
                        window.currentSummernoteObj = { context: context };

                        $('#globalMediaModal').removeData('allowedExts');

                        siapkanPustaka();
                        $('#globalMediaModal').modal('show');
                    });

                    $btnGroup.append($btn);
                    $toolbar.append($btnGroup);
                });
            }, 500);
        }

        /* Run on initial load */
        initGlobalFilePickers();
        initSummernotePickers();

        /* Run when new nodes are added */
        let observer = new MutationObserver(function (mutations) {
            let shouldInit = false;
            mutations.forEach(function (mutation) {
                if (mutation.addedNodes && mutation.addedNodes.length > 0) shouldInit = true;
            });
            if (shouldInit) { initGlobalFilePickers(); initSummernotePickers(); }
        });
        observer.observe(document.body, { childList: true, subtree: true });

        $('#btn-trigger-upload').on('click', function () {
            let activeInput = currentFileInput || currentTextInput;
            let allowedExts = $('#globalMediaModal').data('allowedExts');

            if (activeInput && activeInput.attr('accept')) {
                $('#g-ajax-upload-input').attr('accept', activeInput.attr('accept'));
            } else if (allowedExts && allowedExts.length > 0) {
                let acceptStr = allowedExts.map(ext => '.' + ext).join(',');
                $('#g-ajax-upload-input').attr('accept', acceptStr);
            } else {
                $('#g-ajax-upload-input').removeAttr('accept');
            }
            $('#g-ajax-upload-input').click();
        });

        let selectedFilesForUpload = [];

        async function compressImageClientSide(file) {
            let ext = file.name.split('.').pop().toLowerCase();
            if (!['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                return file;
            }

            return new Promise((resolve) => {
                let reader = new FileReader();
                reader.onload = function (event) {
                    let img = new Image();
                    img.onload = function () {
                        let width = img.width;
                        let height = img.height;
                        let maxWidth = {{ (int) (function_exists('get_option') && get_option('max_image_width') ? get_option('max_image_width') : 1500) }};
                        if (maxWidth <= 0) {
                            maxWidth = 1500;
                        }

                        if (width > maxWidth) {
                            height = Math.round((height * maxWidth) / width);
                            width = maxWidth;
                        } else if (ext === 'webp') {
                            resolve(file);
                            return;
                        }

                        let canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        let ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob(function (blob) {
                            let newFileName = file.name.substring(0, file.name.lastIndexOf('.')) + '.webp';
                            let newFile = new File([blob], newFileName, { type: 'image/webp', lastModified: Date.now() });
                            resolve(newFile);
                        }, 'image/webp', 0.95);
                    };
                    img.onerror = function () {
                        resolve(file); // If image loading fails, just resolve with original file
                    };
                    img.src = event.target.result;
                };
                reader.onerror = function () {
                    resolve(file);
                };
                reader.readAsDataURL(file);
            });
        }

        async function processFilesForUpload(files) {
            if (!files || files.length === 0) return;

            // Show a simple loading indicator while compressing
            $('#g-upload-ui').hide();
            $('#g-pre-upload-preview').hide();
            $('#g-upload-alert').html('<i class="fa fa-spinner fa-spin"></i> Memproses gambar...').removeClass('alert-danger').addClass('alert-info').show();

            let allowedExts = $('#globalMediaModal').data('allowedExts');
            let maxSizeBytes = {{ \Leazycms\Web\Support\MediaQuota::maxBytes() }};
            let maxSizeMB = +(maxSizeBytes / 1024 / 1024).toFixed(2);
            let invalidFiles = [];
            selectedFilesForUpload = [];
            $('#g-pre-upload-list').empty();

            let validIndex = 0;
            let totalSelectedSize = 0;
            for (let i = 0; i < files.length; i++) {
                let file = files[i];

                try {
                    file = await compressImageClientSide(file);
                } catch (e) {
                    console.error("Compression failed", e);
                }

                let ext = file.name.split('.').pop().toLowerCase();
                let namaAman = $('<i>').text(file.name).html().replace(/"/g, '&quot;');

                if (allowedExts && allowedExts.length > 0 && !allowedExts.includes(ext)) {
                    invalidFiles.push(namaAman + ' (Ekstensi tidak diizinkan)');
                } else if (file.size > maxSizeBytes) {
                    invalidFiles.push(namaAman + ' (Ukuran ' + (file.size / 1024 / 1024).toFixed(2) + ' MB melebihi batas ' + maxSizeMB + ' MB)');
                } else {
                    totalSelectedSize += file.size;
                    selectedFilesForUpload.push(file);

                    let size = (file.size / 1024).toFixed(2);
                    let sizeStr = size + ' KB';
                    if (size > 1024) sizeStr = (size / 1024).toFixed(2) + ' MB';

                    let previewHtml = '';
                    let isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext);
                    if (isImage) {
                        let objectUrl = URL.createObjectURL(file);
                        previewHtml = '<img src="' + objectUrl + '" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; margin-right: 10px;">';
                    } else {
                        previewHtml = '<div style="width: 40px; height: 40px; background: #eee; border-radius: 4px; margin-right: 10px; display: flex; align-items: center; justify-content: center;"><i class="fa fa-file text-secondary"></i></div>';
                    }

                    $('#g-pre-upload-list').append(
                        '<div class="d-flex flex-column border-bottom py-2" id="upload-item-' + validIndex + '">' +
                        '<div class="d-flex align-items-center justify-content-between">' +
                        '<div class="d-flex align-items-center text-truncate" style="max-width: 60%;">' +
                        previewHtml +
                        '<div class="text-truncate" title="' + namaAman + '"><strong>' + namaAman + '</strong></div>' +
                        '</div>' +
                        '<div><span class="badge badge-info mr-2">' + (/^[a-z0-9]+$/.test(ext) ? ext.toUpperCase() : '?') + '</span><span class="text-muted" style="font-size: 12px;">' + sizeStr + '</span></div>' +
                        '</div>' +
                        '<div class="progress mt-2" style="height: 10px; display: none;" id="progress-container-' + validIndex + '">' +
                        '<div class="progress-bar progress-bar-striped progress-bar-animated" id="progress-bar-' + validIndex + '" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>' +
                        '</div>' +
                        '<div class="text-muted mt-1" style="font-size: 12px; display: none;" role="status" id="process-msg-' + validIndex + '"><i class="fa fa-spinner fa-spin"></i> ' + (isImage ? 'Memproses gambar di server…' : 'Menyimpan file di server…') + '</div>' +
                        '<div class="text-danger mt-1" style="font-size: 11px; display: none;" id="error-msg-' + validIndex + '"></div>' +
                        '<div class="text-success mt-1" style="font-size: 11px; display: none;" id="success-msg-' + validIndex + '"><i class="fa fa-check-circle"></i> Terupload</div>' +
                        '</div>'
                    );
                    validIndex++;
                }
            }

            if (window.tenantDiskSpaceBytes !== null && window.tenantDiskSpaceBytes > 0) {
                let remainingSpace = Math.max(0, window.tenantDiskSpaceBytes - window.tenantUsedSpaceBytes);
                if (totalSelectedSize > remainingSpace) {
                    let totalSelMB = (totalSelectedSize / 1024 / 1024).toFixed(2);
                    let remMB = (remainingSpace / 1024 / 1024).toFixed(2);
                    invalidFiles.push('<strong>Disk Penuh / Tidak Cukup!</strong><br>Total file yang dipilih (' + totalSelMB + ' MB) melebihi sisa kapasitas disk (' + remMB + ' MB). Silakan hapus file lama.');

                    // Reset selected files to prevent upload
                    selectedFilesForUpload = [];
                    $('#g-pre-upload-list').empty();
                }
            }

            if (invalidFiles.length > 0) {
                let errMsg = 'File berikut tidak dapat diproses:<br><ul class="mb-0 mt-1 pl-3">';
                invalidFiles.forEach(f => errMsg += '<li>' + f + '</li>');
                errMsg += '</ul>';
                $('#g-upload-alert').html(errMsg).removeClass('alert-info').addClass('alert-danger').show();
            } else {
                $('#g-upload-alert').hide().removeClass('alert-info alert-danger');
            }

            if (selectedFilesForUpload.length > 0) {
                $('#g-upload-ui').hide();
                $('#g-pre-upload-preview').show();
            } else {
                $('#g-ajax-upload-input').val(''); // Reset
                $('#g-upload-ui').show();
            }
        }

        $('#g-ajax-upload-input').on('change', function () {
            processFilesForUpload(this.files);
        });

        // Click on dropzone triggers file picker
        $('#g-dropzone').on('click', function (e) {
            if ($(e.target).is('#btn-trigger-upload') || $(e.target).closest('#btn-trigger-upload').length) {
                return;
            }
            $('#btn-trigger-upload').trigger('click');
        });

        // Drag and drop events for dropzone
        let $dropzone = $('#g-dropzone');
        $dropzone.on('dragenter dragover', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.addClass('dragover');
        });

        $dropzone.on('dragleave dragend', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.removeClass('dragover');
        });

        $dropzone.on('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.removeClass('dragover');
            let dt = e.originalEvent.dataTransfer || e.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                processFilesForUpload(dt.files);
            }
        });

        // Support drag and drop anywhere on modal window
        $('#globalMediaModal').on('dragover', function (e) {
            e.preventDefault();
        });
        $('#globalMediaModal').on('drop', function (e) {
            if (!$(e.target).closest('#g-dropzone').length && !$(e.target).closest('#g-pre-upload-preview').length) {
                e.preventDefault();
                $('#g-upload-tab').tab('show');
                let dt = e.originalEvent.dataTransfer || e.dataTransfer;
                if (dt && dt.files && dt.files.length > 0) {
                    processFilesForUpload(dt.files);
                }
            }
        });

        $('#btn-cancel-upload').on('click', function () {
            selectedFilesForUpload = [];
            $('#g-ajax-upload-input').val('');
            $('#g-pre-upload-preview').hide();
            $('#g-upload-alert').hide();
            $('#g-upload-ui').show();
        });

        $('#btn-start-upload').on('click', async function () {
            if (selectedFilesForUpload.length === 0) return;

            $('#btn-start-upload').prop('disabled', true);
            $('#btn-cancel-upload').prop('disabled', true);
            $('#g-upload-alert').hide().html('');

            let successCount = 0;
            let lastUploadedCard = null;
            let hasError = false;

            for (let i = 0; i < selectedFilesForUpload.length; i++) {
                let file = selectedFilesForUpload[i];
                let fileName = file.name;

                $('#progress-container-' + i).show();
                let $progressBar = $('#progress-bar-' + i);

                let formData = new FormData();
                formData.append('media', file);
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

                try {
                    let response = await $.ajax({
                        url: '{{ route("media.upload") }}',
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        xhr: function () {
                            var xhr = new window.XMLHttpRequest();
                            xhr.upload.addEventListener("progress", function (evt) {
                                if (evt.lengthComputable) {
                                    var percentComplete = Math.round((evt.loaded / evt.total) * 100);
                                    $progressBar.css('width', percentComplete + '%')
                                        .attr('aria-valuenow', percentComplete);
                                }
                            }, false);
                            /* Bar penuh berarti file sudah sampai di server, tetapi server masih mengolah dan menyimpannya. */
                            xhr.upload.addEventListener("load", function () {
                                $('#process-msg-' + i).show();
                            }, false);
                            return xhr;
                        }
                    });

                    $('#process-msg-' + i).hide();
                    if (response.status === 'success' && response.file_name) {
                        successCount++;
                        if (typeof updateDiskSpaceUI === 'function') {
                            updateDiskSpaceUI(response.file_size || file.size);
                        }
                        $progressBar.removeClass('progress-bar-striped progress-bar-animated').addClass('bg-success');
                        $('#success-msg-' + i).show();
                        let savedFileName = response.file_name.replace('/media/', '');
                        let col = buatKartuMedia({
                            id: response.id,
                            can_edit: /\.(jpe?g|png|webp)$/i.test(savedFileName),
                            file_name: savedFileName,
                            file_size: response.file_size || file.size,
                            created_at: new Date().toISOString(),
                            uploader: @json(auth()->user()?->name),
                            disk: response.disk
                        });
                        $('#global-media-empty').hide();
                        $('#global-media-grid .gm-judul').after(col);

                        lastUploadedCard = col.children().first();
                    } else {
                        hasError = true;
                        $progressBar.removeClass('progress-bar-striped progress-bar-animated').addClass('bg-danger');
                        $('#error-msg-' + i).text('Gagal: ' + (response.message || 'Error')).show();
                    }
                } catch (err) {
                    hasError = true;
                    $('#process-msg-' + i).hide();
                    let msg = 'Gagal';
                    if (err.responseJSON && err.responseJSON.message) {
                        msg += ': ' + err.responseJSON.message;
                    } else if (err.status === 413) {
                        msg += ': Ukuran file melebihi batas server.';
                    }
                    $progressBar.removeClass('progress-bar-striped progress-bar-animated').addClass('bg-danger');
                    $('#error-msg-' + i).text(msg).show();
                }
            }

            $('#btn-start-upload').prop('disabled', false);
            $('#btn-cancel-upload').prop('disabled', false);

            if (!hasError) {
                // Bersihkan tampilan list jika semua berhasil
                selectedFilesForUpload = [];
                $('#g-ajax-upload-input').val('');
                $('#g-pre-upload-preview').hide();
                $('#g-upload-alert').hide();
                $('#g-upload-ui').show();
            }

            if (successCount > 0) {
                notif(successCount + ' file berhasil diupload', 'success');
                if (lastUploadedCard) {
                    lastUploadedCard.click();
                }
                if (!hasError) {
                    $('#g-library-tab').tab('show');
                }
            }
        });

        $('#btn-use-selected-media').on('click', function () {
            let selectedVal = $('#global-library-select').val();
            if (!selectedVal) return;

            if (penerimaMedia) {
                let ext = String(selectedVal).split('.').pop().toLowerCase();
                if (penerimaMedia.jenis && !penerimaMedia.jenis.includes(ext)) return kabari('Pilih berkas ' + penerimaMedia.jenis.map(e => e.toUpperCase()).join(', '), 'warning');
                penerimaMedia.terpilih('/media/' + selectedVal);
                $('#globalMediaModal').modal('hide');
            } else if (currentFileInput && currentFileWrapper) {
                let fieldName = currentFileInput.attr('name') || currentFileInput.data('name');
                if (!fieldName) return;

                /* Instead of modifying the original file input, we disable it and create hidden inputs */
                currentFileInput.attr('disabled', 'disabled');

                /* Disable existing hidden input (e.g. oldfile) in the wrapper container so it doesn't create duplicate array entries */
                let wrapperContainer = currentFileWrapper.closest('.media-input-wrapper');
                if (wrapperContainer.length) {
                    wrapperContainer.find('input[type="hidden"]').not('.gmedia-hidden, [name="_token"], [name="_method"]').attr('disabled', 'disabled');
                } else {
                    currentFileWrapper.siblings('input[type="hidden"]').not('.gmedia-hidden, [name="_token"], [name="_method"]').attr('disabled', 'disabled');
                }

                /* Also hide and disable any existing media-preview-wrapper on the same cell/field */
                let prevWrap = $();
                let inputWrap = currentFileWrapper.closest('.media-input-wrapper');
                if (inputWrap.length) {
                    prevWrap = inputWrap.prevAll('.media-preview-wrapper').first();
                    if (!prevWrap.length) prevWrap = inputWrap.nextAll('.media-preview-wrapper').first();
                } else {
                    prevWrap = currentFileWrapper.siblings('.media-preview-wrapper').first();
                }
                if (!prevWrap.length && fieldName) {
                    prevWrap = currentFileWrapper.closest('form, body').find('.btn-remove-media[data-field="' + fieldName.replace('[]', '') + '"]').closest('.media-preview-wrapper');
                }
                
                if (prevWrap.length) {
                    prevWrap.find('input[type="hidden"]').attr('disabled', 'disabled').val('');
                    prevWrap.attr('style', 'display: none !important;').removeClass('d-inline-flex d-flex').hide();
                }

                /* Remove existing hidden input if any */
                currentFileWrapper.siblings('input[type="hidden"].gmedia-hidden').remove();

                let vals = selectedVal.split(',');
                let previewArea = currentFileWrapper.find('.media-preview-area');
                previewArea.empty().show();

                // Adjust preview area max-width if multiple
                if (vals.length > 1) {
                    previewArea.css('max-width', '100%');
                } else {
                    previewArea.css('max-width', '200px');
                }

                let posisi = currentFileWrapper; /* disisipkan berurutan sesuai urutan yang tampil */
                vals.forEach(function (val) {
                    /* Add new hidden input */
                    posisi = $('<input>').attr({
                        type: 'hidden',
                        name: fieldName,
                        class: 'gmedia-hidden',
                        value: '/media/' + val
                    }).insertAfter(posisi);

                    let ext = val.split('.').pop().toLowerCase();
                    let isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext);

                    let itemDiv = $('<div style="display:inline-block; margin-right:5px; margin-bottom:5px; text-align:center; vertical-align:top;"></div>');

                    if (isImage) {
                        let cardEl = $('.media-grid-item[data-val="' + val + '"]').first();
                        let tag = (window.gmediaTags && window.gmediaTags[val]) || (cardEl.length ? cardEl.data('tag') : '');
                        if (!tag && cardEl.length && cardEl.data('size')) {
                            tag = typeof gmediaMd5 === 'function' ? gmediaMd5(String(cardEl.data('size'))) : '';
                        }
                        let tagParam = tag ? '&tag=' + tag : '';
                        let url = '/media/' + val + (!['svg', 'ico'].includes(ext) ? '?size=small' + tagParam : '');
                        let $img = $('<img>').attr('src', url).css({
                            'width': vals.length > 1 ? '60px' : '100%',
                            'height': vals.length > 1 ? '60px' : 'auto',
                            'max-height': '150px',
                            'object-fit': 'contain',
                            'margin-bottom': '5px',
                            'border-radius': '4px'
                        });
                        itemDiv.append($img);
                    } else {
                        let icon = 'fa-file';
                        if (['pdf'].includes(ext)) icon = 'fa-file-pdf text-danger';
                        else if (['doc', 'docx'].includes(ext)) icon = 'fa-file-word text-primary';
                        else if (['xls', 'xlsx'].includes(ext)) icon = 'fa-file-excel text-success';
                        else if (['zip', 'rar'].includes(ext)) icon = 'fa-file-archive text-warning';
                        else if (['mp4', 'mkv', 'avi'].includes(ext)) icon = 'fa-file-video text-info';
                        let faSize = vals.length > 1 ? 'fa-2x' : 'fa-3x';
                        itemDiv.append('<i class="fa ' + icon + ' ' + faSize + ' mb-2 d-block"></i>');
                    }

                    let shortName = vals.length > 1 && val.length > 10 ? val.substring(0, 8) + '..' : val;
                    let widthCss = vals.length > 1 ? '60px' : 'auto';
                    itemDiv.append('<div style="font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width:' + widthCss + ';" title="' + val + '">' + shortName + '</div>');

                    previewArea.append(itemDiv);
                });

                currentFileWrapper.find('.btn-clear-gmedia').show();
                currentFileWrapper.find('.btn-open-gmedia').hide();
                $('#globalMediaModal').modal('hide');
            } else if (currentTextInput) {
                let fileUrl = '/media/' + selectedVal;
                currentTextInput.val(fileUrl);
                $('#globalMediaModal').modal('hide');
            } else if (window.currentSummernoteObj && window.currentSummernoteObj.context) {
                let fileUrl = '/media/' + selectedVal;
                let ext = selectedVal.split('.').pop().toLowerCase();
                let isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext);

                if (isImage) {
                    let figureHTML = '<figure style="text-align: center; margin: 10px 0;">' +
                        '<img src="' + fileUrl + '" style="max-width: 100%; height: auto;" alt="">' +
                        '<figcaption style="font-style: italic; color: #666;"><small>Keterangan gambar</small></figcaption>' +
                        '</figure><p><br></p>';
                    window.currentSummernoteObj.context.summernote('pasteHTML', figureHTML);
                } else {
                    window.currentSummernoteObj.context.summernote('createLink', {
                        text: selectedVal,
                        url: fileUrl,
                        isNewWindow: true
                    });
                }
                $('#globalMediaModal').modal('hide');
            }
        });

        $('#globalMediaModal').on('hidden.bs.modal', function (e) {
            if (e.target !== this) return;
            let penerima = penerimaMedia;
            penerimaMedia = null;
            if (penerima && penerima.tutup) penerima.tutup();
            window.currentSummernoteObj = null;
            $('#global-library-select').val('');
            $('.media-grid-item').removeClass('selected-media');
            $('#btn-use-selected-media').attr('disabled', 'disabled');
            gmInfoTerpilih();
        });

        $(document).on('click', '.btn-remove-media', function (e) {
            e.preventDefault();
            let tombol = $(this);
            konfirmasi({ title: 'Hapus berkas ini?', confirmButtonText: 'Ya, hapus' }, function (ya) {
                if (!ya) return;
                let btn = tombol;
                let field = btn.data('field');
                let wrapper = btn.closest('.media-preview-wrapper');
                
                // Disable and clear any hidden inputs inside the preview wrapper so old file paths are not submitted
                wrapper.find('input[type="hidden"]').attr('disabled', 'disabled').val('');
                wrapper.attr('style', 'display: none !important;').removeClass('d-inline-flex d-flex').hide();

                // Find the corresponding media-input-wrapper
                let inputWrapper = wrapper.nextAll('.media-input-wrapper').first();
                if (!inputWrapper.length) {
                    inputWrapper = wrapper.prevAll('.media-input-wrapper').first();
                }
                if (!inputWrapper.length && field) {
                    let fieldInput = wrapper.parent().find('input[name="' + field + '"]');
                    if (fieldInput.length) {
                        inputWrapper = fieldInput.closest('.media-input-wrapper');
                    }
                }

                if (inputWrapper.length) {
                    inputWrapper.attr('style', '').show();
                    // Re-enable file input
                    inputWrapper.find('input[type="file"]').removeAttr('disabled').val('');
                    // Remove any temporary gmedia-hidden inputs
                    inputWrapper.find('input[type="hidden"].gmedia-hidden').remove();
                    inputWrapper.find('.media-preview-area').empty().hide();
                    inputWrapper.find('.btn-clear-gmedia').hide();

                    // Check if this is an array field (e.g. looping data field[] or name ends with [])
                    let isArray = (field && typeof field === 'string' && field.endsWith('[]'));
                    if (!isArray) {
                        let fileInput = inputWrapper.find('input[type="file"]');
                        if (fileInput.length && fileInput.attr('name') && fileInput.attr('name').endsWith('[]')) {
                            isArray = true;
                        }
                    }

                    if (isArray) {
                        // For array inputs (looping data), the hidden input should be enabled with value 'nofile'
                        inputWrapper.find('input[type="hidden"]').removeAttr('disabled').val('nofile');
                    } else {
                        // For single custom fields / options, set hidden input to empty or add removed-media-hidden
                        inputWrapper.find('input[type="hidden"]').removeAttr('disabled').val('');
                        if (field) {
                            let existingHidden = inputWrapper.find('input.removed-media-hidden[name="' + field + '"]');
                            if (existingHidden.length === 0) {
                                inputWrapper.prepend('<input type="hidden" class="removed-media-hidden" name="' + field + '" value="">');
                            }
                        }
                    }
                }
            });
        });

        $(document).on('click', '.btn-delete-media', function (e) {
            e.stopPropagation();
            let tombol = $(this);
            konfirmasi({ title: 'Hapus berkas ini?', text: 'Berkas dihapus permanen dari server.', confirmButtonText: 'Ya, hapus' }, function (ya) {
                if (!ya) return;
                let btn = tombol;
                let mediaName = btn.data('media');
                let cardCol = btn.closest('.media-grid-col');

                btn.html('<i class="fa fa-spinner fa-spin"></i>').prop('disabled', true);

                $.post('{{ route("media.destroy") }}', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    media: mediaName
                }, function (res) {
                    if (res.status === 'success') {
                        cardCol.fadeOut(300, function () {
                            let terpilih = $(this).find('.selected-media').length;
                            $(this).remove();
                            if (!terpilih) return;
                            let sisa = $('.media-grid-item.selected-media').map(function () { return $(this).data('val'); }).get();
                            $('#global-library-select').val(sisa.join(','));
                            $('#btn-use-selected-media').prop('disabled', !sisa.length);
                            gmInfoTerpilih();
                        });
                        if (typeof updateDiskSpaceUI === 'function' && res.deleted_size) {
                            updateDiskSpaceUI(-res.deleted_size);
                        }
                        if (mediaName) {
                            $('.note-editable img[src*="' + mediaName + '"]').each(function () {
                                var $fig = $(this).closest('figure');
                                if ($fig.length) {
                                    $fig.remove();
                                } else {
                                    $(this).remove();
                                }
                            });
                        }
                    } else {
                        kabari('Berkas gagal dihapus.', 'danger');
                        btn.html('<i class="fa fa-trash"></i>').prop('disabled', false);
                    }
                }).fail(function (xhr) {
                    let errorMsg = 'Terjadi kesalahan saat menghapus file.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    kabari(errorMsg, 'danger');
                    btn.html('<i class="fa fa-trash"></i>').prop('disabled', false);
                });
            });
        });
    });
</script>