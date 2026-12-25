@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@section('content')

  <div class="row">
    <!-- Modern Background Watermark -->
    <i class="fa {{get_module_info('icon')}}"
      style="position: fixed; right: -5%; top: 20%; font-size: 80vh; color: rgba(0, 0, 0, 0.1); z-index: 0; pointer-events: none; transform: rotate(-15deg);"></i>

    <div class="col-lg-12 mb-3" style="position: relative; z-index: 1;">
      <h3 style="font-weight:normal;float:left;"> <i class="fa {{get_module_info('icon')}}" aria-hidden="true"></i>
        {{get_post_type('title_crud')}}
      </h3>

      <div class="pull-right">
        <div class="btn-group">



          @if($module->web->index)
            <a href="/{{ $module->name }}" target="_blank" class="btn btn-info btn-sm"> <i class="fa fa-globe" aria-hidden
                title="Lihat di Halaman Web Utama"></i> Lihat di Web</a>
          @endif
          @if(!empty($module->guide))
            <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#guideModal"> <i class="fa fa-question"
                aria-hidden title="Lihat Panduan"></i> Panduan Modul</button>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-12">

      <div class="row">
        @php
          $user = request()->user();
          $postType = get_post_type();
          $canSeeAll = $user->isAdmin() || !$user->hasRole($postType, 'admin', true);

          $counts = query()->onType($postType)->withTenant()
            ->when(!$canSeeAll, fn($q) => $q->whereBelongsTo($user))
            ->withTrashed()
            ->selectRaw("
                                                                                                                                                                                  SUM(deleted_at IS NULL AND status = 'publish') as publish,
                                                                                                                                                                                  SUM(deleted_at IS NULL AND status = 'draft') as draft,
                                                                                                                                                                                  SUM(deleted_at IS NOT NULL) as trash
                                                                                                                                                                              ")->first();

          $publish = $counts->publish ?? 0;
          $draft = $counts->draft ?? 0;
          $trash = $counts->trash ?? 0;
        @endphp
        <div onclick="filterStatusCard('publish');" title="Klik untuk selengkapnya"
          class="pointer col-6 col-md-4 col-lg-3 mb-3">
          <div
            style="position: relative; overflow: hidden; background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; transition: all 0.2s;"
            onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.15)';"
            onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
            <h4 id="count-publish" class="counter-effect" data-target="{{ $publish }}"
              style="margin: 0; font-weight: bold; font-size: 26px; color: #ffffff; position: relative; z-index: 2;">
              0</h4>
            <p style="margin: 5px 0 0; font-size: 14px; color: rgba(255,255,255,0.85); position: relative; z-index: 2;">
              Dipublikasi</p>
            <i class="fa fa-globe"
              style="position: absolute; right: -5px; bottom: -10px; font-size: 70px; color: rgba(255,255,255,0.2); z-index: 0; transform: rotate(-15deg);"></i>
          </div>
        </div>

        <div onclick="filterStatusCard('draft');" title="Klik untuk selengkapnya"
          class="pointer col-6 col-md-4 col-lg-3 mb-3">
          <div
            style="position: relative; overflow: hidden; background: linear-gradient(135deg, #fd7e14 0%, #e85d04 100%); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; transition: all 0.2s;"
            onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.15)';"
            onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
            <h4 id="count-draft" class="counter-effect" data-target="{{ $draft }}"
              style="margin: 0; font-weight: bold; font-size: 26px; color: #ffffff; position: relative; z-index: 2;">
              0</h4>
            <p style="margin: 5px 0 0; font-size: 14px; color: rgba(255,255,255,0.85); position: relative; z-index: 2;">
              Draft</p>
            <i class="fa fa-save"
              style="position: absolute; right: -5px; bottom: -10px; font-size: 70px; color: rgba(255,255,255,0.2); z-index: 0; transform: rotate(-15deg);"></i>
          </div>
        </div>
        @if(current_module()->form->category)
          @if(auth()->user()->isAdmin() || !auth()->user()->hasRole('category' . current_module()->name, 'index', true))
            <a wire:navigate href="{{ route(get_post_type() . '.category') }}" class="col-6 col-md-4 col-lg-3 mb-3"
              style="text-decoration: none;">
              <div
                style="position: relative; overflow: hidden; background: linear-gradient(135deg, #6f42c1 0%, #59359a 100%); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; transition: all 0.2s;"
                onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.15)';"
                onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                <h4 id="count-category" class="counter-effect"
                  data-target="{{ \Leazycms\Web\Models\Category::onType(get_post_type())->count() }}"
                  style="margin: 0; font-weight: bold; font-size: 26px; color: #ffffff; position: relative; z-index: 2;">
                  0</h4>
                <p style="margin: 5px 0 0; font-size: 14px; color: rgba(255,255,255,0.85); position: relative; z-index: 2;">
                  Kategori</p>
                <i class="fa fa-tags"
                  style="position: absolute; right: -5px; bottom: -10px; font-size: 70px; color: rgba(255,255,255,0.2); z-index: 0; transform: rotate(-15deg);"></i>
              </div>
            </a>
          @endif
        @endif
        <div onclick="filterStatusCard('sampah');" title="Klik untuk selengkapnya"
          class="pointer col-6 col-md-4 col-lg-3 mb-3">
          <div
            style="position: relative; overflow: hidden; background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; transition: all 0.2s;"
            onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.15)';"
            onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
            <h4 id="count-trash" class="counter-effect" data-target="{{ $trash }}"
              style="margin: 0; font-weight: bold; font-size: 26px; color: #ffffff; position: relative; z-index: 2;">
              0</h4>
            <p style="margin: 5px 0 0; font-size: 14px; color: rgba(255,255,255,0.85); position: relative; z-index: 2;">
              Sampah</p>
            <i class="fa fa-trash-alt"
              style="position: absolute; right: -5px; bottom: -10px; font-size: 70px; color: rgba(255,255,255,0.2); z-index: 0; transform: rotate(-15deg);"></i>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-12">
      @include('cms::backend.layout.error')
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-3"
        style="position: relative; z-index: 10; gap: 10px;">
        <div class="bulkaction" style="display: none;">
          <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
            <span class="badge badge-primary px-2 py-1 font-weight-bold" id="bulk-selected-badge"
              style="font-size: 12px;">
              <span id="bulk-selected-count">0</span> data dipilih
            </span>
            <select id="bulkAction" class="form-control-sm form-control-select">
              <option value="">Pilih tindakan...</option>
              <option value="delete">Hapus</option>
              <option value="draft">Draft</option>
              <option value="publish">Publikasikan</option>
            </select>
            <button type="button" id="applyAction" class="btn btn-primary btn-sm">Submit</button>
            <button type="button" id="clearSelection" class="btn btn-outline-secondary btn-sm"
              title="Batalkan semua pilihan">
              <i class="fa fa-times"></i> Batal Pilih
            </button>
          </div>
        </div>
        <div class="ml-auto d-flex flex-wrap align-items-center justify-content-end" style="gap: 8px;">
          @if(auth()->user()->isAdmin() && need_sync_dummy())
            <button type="button" class="btn btn-success btn-sm btn-sync-dummy d-inline-flex align-items-center">
              <i class="fas fa-sync mr-1" aria-hidden="true"></i> Sinkron Data Dummy
            </button>
          @endif
          @if(Route::has(get_post_type() . '.create'))
            @if(auth()->user()->isAdmin() || !auth()->user()->hasRole(get_post_type(), 'create', true))
              <a wire:navigate href="{{route(get_post_type() . '.create')}}"
                class="btn btn-primary btn-sm d-inline-flex align-items-center">
                <i class="fa fa-plus mr-1" aria-hidden="true"></i> Tambah {{ $module->title }} Baru
              </a>
            @endif
          @endif
          @if(in_array('delete', $module->route) && (auth()->user()->isAdmin() || !auth()->user()->hasRole(get_post_type(), 'delete', true)))
            <button type="button" id="btn-restore-all-trigger" class="btn btn-info btn-sm d-none align-items-center"
              data-toggle="modal" data-target="#modal-restore-all" title="Pulihkan semua data yang berada di kotak sampah">
              <i class="fas fa-trash-restore mr-1"></i> Pulihkan Semua Data
            </button>
          @endif
          <div class="btn-group filter-action-group" role="group">
            <button type="button" class="btn btn-sm btn-warning d-inline-flex align-items-center" data-toggle="modal"
              data-target="#filter-modal">
              <i class="fas fa-filter mr-1"></i> Filter
            </button>
            @if(in_array('delete', $module->route) && (auth()->user()->isAdmin() || !auth()->user()->hasRole(get_post_type(), 'delete', true)))
              <button type="button"
                class="btn btn-sm btn-warning dropdown-toggle dropdown-toggle-split d-inline-flex align-items-center justify-content-center"
                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Opsi lainnya">
                <span class="sr-only">Toggle Dropdown</span>
              </button>
              <div class="dropdown-menu dropdown-menu-right filter-dropdown-menu">
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#filter-modal">
                  <i class="fas fa-filter text-warning mr-2"></i> Filter Data
                </button>
                <div class="dropdown-divider my-1"></div>
                <button type="button" class="dropdown-item text-danger delete-all-item" data-toggle="modal"
                  data-target="#modal-delete-all" title="Hapus semua data modul ini">
                  <i class="fas fa-trash-alt mr-2"></i> Hapus Semua Data
                </button>
              </div>
            @endif
          </div>
        </div>
      </div>
      <style>
        .filter-action-group {
          background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%);
          border-radius: 8px;
          box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        }

        .filter-action-group>.btn-warning {
          background: transparent !important;
          color: #212529 !important;
          box-shadow: none !important;
          margin-right: 0 !important;
          transition: background-color 0.2s ease;
        }

        .filter-action-group>.btn-warning:hover,
        .filter-action-group>.btn-warning:focus {
          background: rgba(0, 0, 0, 0.07) !important;
        }

        .filter-action-group>.dropdown-toggle-split {
          margin-left: 0 !important;
          border-left: 1px solid rgba(0, 0, 0, 0.14) !important;
          padding-left: 0.5rem !important;
          padding-right: 0.5rem !important;
        }

        .filter-dropdown-menu {
          border-radius: 10px !important;
          padding: 6px !important;
          min-width: 195px;
          border: 1px solid rgba(0, 0, 0, 0.08) !important;
          box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12) !important;
          margin-top: 6px !important;
        }

        .filter-dropdown-menu .dropdown-item {
          border-radius: 6px !important;
          padding: 8px 12px !important;
          font-size: 13px;
          font-weight: 500;
          cursor: pointer;
          display: flex;
          align-items: center;
          transition: background-color 0.15s ease;
        }

        .filter-dropdown-menu .dropdown-item.delete-all-item:hover,
        .filter-dropdown-menu .dropdown-item.delete-all-item:focus {
          background-color: #fff5f5 !important;
          color: #dc3545 !important;
        }
      </style>
      <style>
        .dataTables_wrapper {
          background: rgba(255, 255, 255, 0.3) !important;
          backdrop-filter: blur(12px) !important;
          -webkit-backdrop-filter: blur(12px) !important;
          padding: 15px;
          border-radius: 12px;
          box-shadow: 0 8px 32px rgba(0, 0, 0, 0.05);
          position: relative;
          z-index: 1;
        }

        table.dataTable {
          background: transparent !important;
        }

        table.dataTable tbody tr {
          background-color: rgba(255, 255, 255, 0.2) !important;
        }

        table.dataTable tbody tr.odd {
          background-color: rgba(255, 255, 255, 0.4) !important;
        }

        table.dataTable tbody tr:hover {
          background-color: rgba(255, 255, 255, 0.6) !important;
        }

        table.dataTable tbody td,
        table.dataTable thead th {
          background-color: transparent !important;
          border-color: rgba(0, 0, 0, 0.05) !important;
        }

        table.dataTable thead {
          background: rgba(255, 255, 255, 0.5) !important;
        }

        table.dataTable tfoot {
          background: rgba(248, 250, 252, 0.85) !important;
          border-top: 2px solid #cbd5e1 !important;
        }

        table.dataTable tfoot th {
          background-color: transparent !important;
          border-color: rgba(0, 0, 0, 0.05) !important;
        }

        .dt-summary-box {
          transition: all 0.2s ease-in-out;
        }

        .dt-summary-box:hover {
          border-color: #94a3b8 !important;
          box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04) !important;
        }

        @media (max-width: 767.98px) {
          .dt-summary-box {
            min-width: 100px !important;
            font-size: 10px !important;
            padding: 4px 6px !important;
          }
        }
      </style>
      <table class="display table table-hover table-bordered datatable table-striped" style="width:100%;">
        <thead style="text-transform:uppercase;color:#444;font-size:small; background: rgba(255, 255, 255, 0.4);">
          <tr>
            <th style="width:10px;vertical-align: middle">
              <div class="animated-checkbox">
                <label>
                  <input type="checkbox" id="select-all">
                  <span class="label-text"></span>
                </label>
              </div>
            </th>
            @if(current_module()->web->sortable ?? false)
              <th style="width:10px;vertical-align: middle" title="Tarik &amp; Lepas untuk mengubah urutan"><i
                  class="fa fa-sort-amount-up"></i></th>
            @endif
            @if(isset(current_module()->datatable?->index_column) && current_module()->datatable?->index_column == true)
              <th style="width:10px;vertical-align: middle">#</th>
            @endif
            @if(current_module()->form->thumbnail)
              <th style="width:55px;vertical-align: middle;">Gambar</th>
            @endif
            <th style="vertical-align: middle">{{current_module()->datatable->data_title}}</th>
            @if($parent = current_module()->form->post_parent)
              <th style="vertical-align: middle">{{$parent[0] }}</th>
            @endif
            @if($child_count = collect(current_module()->datatable->child_count ?? []))
              @foreach($child_count as $type)
                <th style="vertical-align: middle;width:80px">
                  {{ \Illuminate\Support\Str::headline(str_replace('-', ' ', $type)) }}
                </th>
              @endforeach

            @endif
            @if($custom = current_module()->datatable->custom_column)
              @if(is_array($custom))
                @foreach ($custom as $row)
                  <th style="vertical-align: middle">{{$row}}</th>
                @endforeach
              @else
                <th style="vertical-align: middle">{{$custom}}</th>
              @endif
            @endif
            @if((isset(current_module()->datatable?->timestamps) && current_module()->datatable?->timestamps) || !isset(current_module()->datatable?->timestamps))

              <th style="width:60px;vertical-align: middle">Dibuat</th>

              <th style="width:60px;vertical-align: middle">Diubah</th>
            @endif
            @if(current_module()->web->detail)
              <th style="width:30px;vertical-align: middle">Hits</th>
            @endif
            <th style="width:30px;vertical-align: middle">Status</th>
            <th style="width:40px;vertical-align: middle">Aksi</th>
          </tr>
        </thead>

        <tbody style="background: transparent;">

        </tbody>

        @php
          $summaryColumns = get_module_summary_columns(current_module());
        @endphp
        @if(!empty($summaryColumns))
          <tfoot>
            <tr>
              <th style="vertical-align: middle;"></th>
              @if(current_module()->web->sortable ?? false)
                <th style="vertical-align: middle;"></th>
              @endif
              @if(isset(current_module()->datatable?->index_column) && current_module()->datatable?->index_column == true)
                <th style="vertical-align: middle;"></th>
              @endif
              @if(current_module()->form->thumbnail)
                <th style="vertical-align: middle;"></th>
              @endif
              <th style="vertical-align: middle;">
                <div class="d-inline-flex align-items-center py-1 px-2 rounded"
                  style="background: rgba(0, 0, 0, 0.05); font-weight: 700; font-size: 11px;">
                  <i class="fa fa-calculator mr-1"></i> RINGKASAN
                </div>
                {{-- Ditampilkan pada mobile jika kolom custom ter-collapse --}}
                <div class="d-md-none mt-2" style="font-size: 11px; font-weight: normal; text-transform: none;">
                  @foreach ($summaryColumns as $colSlug => $sumConfig)
                    <div class="p-1 mb-1 rounded text-left"
                      style="background: rgba(255, 255, 255, 0.95); border: 1px solid #e2e8f0; line-height: 1.3;">
                      <div class="font-weight-bold text-dark" style="font-size: 10px; text-transform: uppercase;">
                        {{ $sumConfig['label'] ?? \Illuminate\Support\Str::headline($colSlug) }}
                      </div>
                      <div class="d-flex justify-content-between text-muted" style="font-size: 10px;">
                        <span>Halaman</span>
                        <span class="font-weight-bold text-dark sum-page-{{ $colSlug }}" data-field="{{ $colSlug }}"
                          data-prefix="{{ $sumConfig['prefix'] ?? '' }}">0</span>
                      </div>
                      <div class="d-flex justify-content-between text-primary" style="font-size: 10px;">
                        <span class="font-weight-bold">Total</span>
                        <span class="font-weight-bold text-primary sum-all-{{ $colSlug }}" data-field="{{ $colSlug }}"
                          data-prefix="{{ $sumConfig['prefix'] ?? '' }}">0</span>
                      </div>
                    </div>
                  @endforeach
                </div>
              </th>
              @if($parent = current_module()->form->post_parent)
                <th style="vertical-align: middle;"></th>
              @endif
              @if($child_count = collect(current_module()->datatable->child_count ?? []))
                @foreach($child_count as $type)
                  <th style="vertical-align: middle;"></th>
                @endforeach
              @endif
              @if($custom = current_module()->datatable->custom_column)
                @php
                  $customArr = is_array($custom) ? $custom : [$custom];
                @endphp
                @foreach ($customArr as $row)
                  @php
                    $colSlug = _us($row);
                    $sumConfig = $summaryColumns[$colSlug] ?? null;
                  @endphp
                  @if($sumConfig)
                    <th style="vertical-align: middle; padding: 6px 8px;">
                      <div class="dt-summary-box shadow-sm rounded"
                        style="background: #ffffff; border: 1px solid #e2e8f0; padding: 6px 10px; font-size: 11px; min-width: 130px; text-transform: none;">
                        <div class="d-flex justify-content-between align-items-center mb-1 text-muted"
                          style="border-bottom: 1px dashed #e2e8f0; padding-bottom: 3px;">
                          <span style="font-size: 10px; text-transform: uppercase; font-weight: 600;"><i
                              class="fa fa-file-text-o mr-1"></i> Halaman</span>
                          <span class="font-weight-bold text-dark sum-page-{{ $colSlug }}" data-field="{{ $colSlug }}"
                            data-prefix="{{ $sumConfig['prefix'] ?? '' }}">0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-primary" style="padding-top: 1px;">
                          <span style="font-size: 10px; text-transform: uppercase; font-weight: 700;"><i
                              class="fa fa-database mr-1"></i> Total</span>
                          <span class="font-weight-bold text-primary sum-all-{{ $colSlug }}" data-field="{{ $colSlug }}"
                            data-prefix="{{ $sumConfig['prefix'] ?? '' }}">0</span>
                        </div>
                      </div>
                    </th>
                  @else
                    <th style="vertical-align: middle;"></th>
                  @endif
                @endforeach
              @endif
              @if((isset(current_module()->datatable?->timestamps) && current_module()->datatable?->timestamps) || !isset(current_module()->datatable?->timestamps))
                <th style="vertical-align: middle;"></th>
                <th style="vertical-align: middle;"></th>
              @endif
              @if(current_module()->web->detail)
                <th style="vertical-align: middle;"></th>
              @endif
              <th style="vertical-align: middle;"></th>
              <th style="vertical-align: middle;"></th>
            </tr>
          </tfoot>
        @endif

      </table>



    </div>
    <br>
    <br>

  </div>
  @include('cms::backend.posts.filter')
  @include('cms::backend.posts.datatable')
  @include('cms::backend.posts.delete_all_modal')
  @include('cms::backend.posts.restore_all_modal')
  @include('cms::backend.posts.bulk_action_modal')
  @if(auth()->user()->isAdmin() && need_sync_dummy())
    @include('cms::backend.posts.sync_dummy')
  @endif

  <!-- Modal Komentar -->
  <div class="modal fade" id="commentModal" tabindex="-1" role="dialog" aria-labelledby="commentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Respon <span id="modalPostId"></span></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <!-- Loader -->
          <div id="commentLoader" class="text-center my-3" style="display:none;">
            <div class="spinner-border text-info" role="status">
              <span class="sr-only">Loading...</span>
            </div>
          </div>

          <!-- Daftar komentar -->
          <ul id="commentList" class="list-group"></ul>

          <!-- Paginasi komentar -->
          <div id="commentPagination" class="mt-3 d-flex justify-content-center"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>


  @if(!empty($module->guide))
    <!-- Modal Panduan -->
    <div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-labelledby="guideModalLabel"
      aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
          @php
            $videoUrl = $module->guide;
            $videoId = '';
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $videoUrl, $matches)) {
              $videoId = $matches[1];
            } else {
              $videoId = $videoUrl; // In case it's just the ID
            }
          @endphp
          <div class="modal-header align-items-center">
            <h5 class="modal-title" id="guideModalLabel">Panduan Modul {{ $module->title }}</h5>
            <div class="ml-auto d-flex align-items-center">
              @if($videoId)
                <a href="https://www.youtube.com/watch?v={{ $videoId }}" target="_blank" class="btn btn-danger btn-sm mr-3">
                  <i class="fa fa-video"></i> Buka di YouTube
                </a>
              @endif
              <button type="button" class="close ml-0" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
          </div>
          <div class="modal-body p-0">
            @if($videoId)
              <div class="embed-responsive embed-responsive-16by9"
                style="position: relative; display: block; width: 100%; padding: 0; overflow: hidden; ">
                <iframe class="embed-responsive-item" src="https://www.youtube.com/embed/{{ $videoId }}" allowfullscreen
                  style="position: absolute; top: 0; bottom: 0; left: 0; width: 100%; height: 100%;border: 0;"></iframe>
              </div>
            @else
              <div class="p-4 text-center">Video panduan tidak valid.</div>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif

  @push('styles')
    {{datatable_asset('style')}}
    <link href="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/css/bootstrap4-toggle.min.css"
      rel="stylesheet">
  @endpush
  @push('scripts')
    <script src="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/js/bootstrap4-toggle.min.js"></script>
    <script>
      $(document).on('click', '.btn-view-media', function () {

        let file = $(this).data('media');
        let ext = $(this).data('ext');
        let tag = $(this).data('tag') || (window.gmediaTags && window.gmediaTags[file.split('/').pop().split('?')[0]]) || '';
        if (!tag && $(this).data('size') && typeof window.gmediaMd5 === 'function') {
          tag = window.gmediaMd5(String($(this).data('size')));
        }
        let tagParam = tag ? (file.includes('?') ? '&tag=' + tag : '?tag=' + tag) : '';
        let url = file + tagParam;

        let content = '';

        let imageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        let pdfExt = ['pdf'];

        if (imageExt.includes(ext)) {

          content = `<img src="${url}" class="img-fluid">`;

        } else if (pdfExt.includes(ext)) {

          content = `<iframe src="${url}" width="100%" height="600px"></iframe>`;

        } else {

          content = `
                                                                                                                                                                                                                                                                                                                                                                                      <div class="text-center">
                                                                                                                                                                                                                                                                                                                                                                                          <p>File tidak dapat dilihat.</p>
                                                                                                                                                                                                                                                                                                                                                                                          <a href="${url}" class="btn btn-primary" download>
                                                                                                                                                                                                                                                                                                                                                                                              Download File
                                                                                                                                                                                                                                                                                                                                                                                          </a>
                                                                                                                                                                                                                                                                                                                                                                                      </div>
                                                                                                                                                                                                                                                                                                                                                                                  `;
        }

        $('#mediaContent').html(content);
        $('#mediaModal').modal('show');
      });
    </script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        function showComments(postId, page = 1) {
          $("#commentLoader").show();
          $("#commentList").empty();
          $("#commentPagination").empty();
          $("#modalPostId").text("");
          $("#commentModal").modal("show");

          $.ajax({
            url: `{{ route('comments.get', '') }}/${postId}?page=${page}`,
            method: "GET",
            success: function (res) {
              $("#commentLoader").hide();
              $("#modalPostId").text(res.title);
              let comments = res.comments || [];

              if (comments.length === 0) {
                $("#commentList").append(`<li class="list-group-item text-muted">Belum ada komentar</li>`);
              } else {
                /* Isian komentar datang dari pengunjung: jangan pernah dipasang sebagai HTML */
                const esc = v => String(v ?? '').replace(/[&<>\u0022\u0027\u0060]/g, t => '&#' + t.charCodeAt(0) + ';');
                const escBr = v => esc(v).replace(/&#60;br\s*\/?&#62;/gi, '<br>');
                comments.forEach(c => {
                  let metaHtml = '';
                  try {
                    let metaObj = typeof c.comment_meta === 'string' ? JSON.parse(c.comment_meta) : c.comment_meta;
                    if (metaObj && typeof metaObj === 'object' && Object.keys(metaObj).length > 0) {
                      metaHtml += '<div class="mt-2 p-2 bg-light border rounded" style="font-size:0.85em;"><strong class="text-muted d-block mb-1">Informasi Tambahan:</strong><ul class="list-unstyled mb-0">';
                      for (let key in metaObj) {
                        let val = metaObj[key];
                        let displayKey = esc(key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));

                        if (val && typeof val === 'string' && /^\/(media|storage)\//.test(val)) {
                          if (val.match(/\.(jpeg|jpg|gif|png|webp)$/i)) {
                            metaHtml += `<li><strong>${displayKey}:</strong> <br><a href="${esc(val)}" target="_blank" rel="noopener"><img src="${esc(val)}" style="max-height: 80px; max-width: 100%;" class="img-thumbnail mt-1"></a></li>`;
                          } else {
                            metaHtml += `<li><strong>${displayKey}:</strong> <a href="${esc(val)}" target="_blank" rel="noopener" class="badge badge-info"><i class="fa fa-download"></i> Unduh Lampiran</a></li>`;
                          }
                        } else {
                          metaHtml += `<li><strong>${displayKey}:</strong> ${esc(val)}</li>`;
                        }
                      }
                      metaHtml += '</ul></div>';
                    }
                  } catch (e) { console.error('Error parsing comment meta', e); }

                  let contactHtml = '';
                  if (c.email) contactHtml += `<i class="fa fa-envelope"></i> ${esc(c.email)}`;
                  if (/^https?:\/\//i.test(c.link || '')) contactHtml += `<a href="${esc(c.link)}" target="_blank" rel="noopener noreferrer" class="text-muted ml-1" title="${esc(c.link)}"><i class="fa fa-link"></i></a>`;

                  $("#commentList").append(`
                                                                              <li class="list-group-item">
                                                                                <strong>
                                                                                  <i class="fa fa-user"></i> ${esc(c.name)} ${contactHtml}
                                                                                  <span class="float-right ml-2"> <code><i class="fa fa-calendar"></i> ${new Date(c.created_at).toLocaleDateString("id-ID", {
                    day: "numeric", month: "long", year: "numeric"
                  }) + " " + new Date(c.created_at).toLocaleTimeString("id-ID", {
                    hour: "2-digit", minute: "2-digit"
                  })}</code></span>
                                                                                </strong>
                                                                                <br>
                                                                                <div style="font-size:0.9em; margin-top:5px;">${escBr(c.content)}</div>
                                                                                ${metaHtml}
                                                                              </li>
                                                                            `);
                });

                // Render pagination
                if (res.last_page > 1) {
                  let paginationHtml = '<ul class="pagination pagination-sm">';

                  // Prev
                  if (res.current_page > 1) {
                    paginationHtml += `<li class="page-item"><a class="page-link pointer" onclick="window.show_comment(${postId}, ${res.current_page - 1})">Prev</a></li>`;
                  } else {
                    paginationHtml += `<li class="page-item disabled"><a class="page-link">Prev</a></li>`;
                  }

                  // Pages
                  for (let p = 1; p <= res.last_page; p++) {
                    paginationHtml += `<li class="page-item ${p === res.current_page ? 'active' : ''}"><a class="page-link pointer" onclick="window.show_comment(${postId}, ${p})">${p}</a></li>`;
                  }

                  // Next
                  if (res.current_page < res.last_page) {
                    paginationHtml += `<li class="page-item"><a class="page-link pointer" onclick="window.show_comment(${postId}, ${res.current_page + 1})">Next</a></li>`;
                  } else {
                    paginationHtml += `<li class="page-item disabled"><a class="page-link">Next</a></li>`;
                  }

                  paginationHtml += '</ul>';
                  $("#commentPagination").html(paginationHtml);
                }

              }
            },
            error: function (xhr) {
              $("#commentLoader").hide();
              $("#commentList").append(`<li class="list-group-item text-danger">Gagal memuat komentar</li>`);
            }
          });
        }

        window.show_comment = showComments;
      });
    </script>
    <script>
      $(function () {
        var selectedPostIds = new Set();
        window.selectedPostIds = selectedPostIds;

        function updateCheckboxUI() {
          var totalSelected = selectedPostIds.size;
          $('#bulk-selected-count').text(totalSelected);

          if (totalSelected > 0) {
            $('.bulkaction').prop('disabled', false).fadeIn();
          } else {
            $('.bulkaction').prop('disabled', true).fadeOut();
          }

          var pageCheckboxes = $('.dt-checkbox');
          if (pageCheckboxes.length > 0) {
            var allChecked = true;
            pageCheckboxes.each(function () {
              var val = $(this).val();
              if (selectedPostIds.has(val)) {
                $(this).prop('checked', true);
              } else {
                $(this).prop('checked', false);
                allChecked = false;
              }
            });
            $('#select-all').prop('checked', allChecked);
          } else {
            $('#select-all').prop('checked', false);
          }
        }

        // Event saat draw.dt (halaman berpindah, pagination, search, filter, reload)
        $(document).on('draw.dt', '.datatable', function () {
          updateCheckboxUI();
        });

        // Event saat checkbox per baris diubah
        $(document).on('change', '.dt-checkbox', function () {
          var val = $(this).val();
          if (this.checked) {
            selectedPostIds.add(val);
          } else {
            selectedPostIds.delete(val);
          }
          updateCheckboxUI();
        });

        // Event saat select-all di header diklik
        $('#select-all').on('click', function () {
          var isChecked = this.checked;
          $('.dt-checkbox').each(function () {
            var val = $(this).val();
            $(this).prop('checked', isChecked);
            if (isChecked) {
              selectedPostIds.add(val);
            } else {
              selectedPostIds.delete(val);
            }
          });
          updateCheckboxUI();
        });

        // Tombol Batal Pilih
        $('#clearSelection').on('click', function () {
          selectedPostIds.clear();
          $('.dt-checkbox').prop('checked', false);
          $('#select-all').prop('checked', false);
          updateCheckboxUI();
        });

        function updateBatchBarUI(prefix, pct, detailText, processed, total) {
          var safePct = Math.max(0, Math.min(100, pct));
          $('#' + prefix + '-progress-bar')
            .css('width', safePct + '%')
            .attr('aria-valuenow', safePct);
          $('#' + prefix + '-pct-badge').text(safePct + '%');
          if (detailText) {
            $('#' + prefix + '-status-detail').text(detailText);
          }
          $('#' + prefix + '-counter').text(processed + ' / ' + total);
        }

        function appendBatchActivityLog(prefix, titles, iconClass) {
          var $log = $('#' + prefix + '-activity-log');
          if ($log.find('.text-center').length) {
            $log.empty();
          }
          if (!Array.isArray(titles)) return;

          titles.forEach(function (title) {
            var safeTitle = $('<div>').text(title).html();
            $log.prepend('<div class="text-truncate py-1 text-dark" style="border-bottom: 1px dashed #edf2f7;"><i class="' + iconClass + ' mr-1"></i> ' + safeTitle + '</div>');
          });
          var $children = $log.children();
          if ($children.length > 50) {
            $children.slice(50).remove();
          }
        }

        // Bulk Action Progress Runner (Publish, Draft, Hapus Terpilih)
        var bulkActionState = {
          isRunning: false,
          isCancelled: false,
          chunks: [],
          chunkIndex: 0,
          totalSelected: 0,
          attemptedCount: 0,
          processedCount: 0,
          retryCount: 0,
          action: '',
          config: null
        };

        var bulkActionMeta = {
          publish: {
            title: 'Mempublikasikan Data Terpilih',
            stageText: 'Mempublikasikan data terpilih...',
            itemVerb: 'Dipublikasikan',
            headerClass: 'modal-header bg-primary text-white py-2 px-3',
            closeClass: 'close text-white',
            iconClass: 'fas fa-globe mr-1',
            barClass: 'bg-primary',
            badgeClass: 'badge badge-pill badge-primary font-weight-bold px-2 py-1',
            spinnerClass: 'fas fa-circle-notch fa-spin text-primary mr-1',
            logIconClass: 'fas fa-globe text-primary',
            doneVerb: 'dipublikasikan'
          },
          draft: {
            title: 'Mengubah Status ke Draft',
            stageText: 'Mengubah status ke draft...',
            itemVerb: 'Diubah ke Draft',
            headerClass: 'modal-header bg-warning text-dark py-2 px-3',
            closeClass: 'close text-dark',
            iconClass: 'fas fa-save mr-1',
            barClass: 'bg-warning',
            badgeClass: 'badge badge-pill badge-warning text-dark font-weight-bold px-2 py-1',
            spinnerClass: 'fas fa-circle-notch fa-spin text-warning mr-1',
            logIconClass: 'fas fa-save text-warning',
            doneVerb: 'diubah menjadi draft'
          },
          delete: {
            title: 'Menghapus Data Terpilih',
            stageText: 'Menghapus data terpilih...',
            itemVerb: 'Dihapus',
            headerClass: 'modal-header bg-danger text-white py-2 px-3',
            closeClass: 'close text-white',
            iconClass: 'fas fa-trash-alt mr-1',
            barClass: 'bg-danger',
            badgeClass: 'badge badge-pill badge-danger font-weight-bold px-2 py-1',
            spinnerClass: 'fas fa-circle-notch fa-spin text-danger mr-1',
            logIconClass: 'fas fa-trash-alt text-danger',
            doneVerb: 'dihapus'
          }
        };

        function switchBulkActionView(stage) {
          $('#bulk-action-progress-view').toggle(stage === 'progress');
          $('#bulk-action-done-view').toggle(stage === 'done');
          $('#bulk-action-footer-progress').toggleClass('d-flex', stage === 'progress').toggleClass('d-none', stage !== 'progress');
          $('#bulk-action-footer-done').toggleClass('d-flex', stage === 'done').toggleClass('d-none', stage !== 'done');
        }

        function finishBulkActionModal(iconClass, title, summary, clearAll) {
          bulkActionState.isRunning = false;
          $('#bulk-action-header-close').prop('disabled', false);
          $('#bulk-action-done-icon').attr('class', iconClass);
          $('#bulk-action-done-title').text(title);
          $('#bulk-action-done-summary').text(summary);
          switchBulkActionView('done');

          if (clearAll) {
            selectedPostIds.clear();
            $('#bulkAction').val('');
          }
          $('#select-all').prop('checked', false);
          updateCheckboxUI();
          $(".datatable").DataTable().ajax.reload(null, false);
        }

        function finalizeBulkAction(cancelled) {
          var bulkUrl = "{{ Route::has(get_post_type() . '.bulkaction') ? route(get_post_type() . '.bulkaction') : '' }}";
          var meta = bulkActionState.config;
          updateBatchBarUI('bulk-action', 98, 'Memperbarui cache modul...', bulkActionState.processedCount, bulkActionState.totalSelected);

          $.ajax({
            url: bulkUrl,
            type: 'POST',
            timeout: 60000,
            data: {
              _token: $('meta[name="csrf-token"]').attr('content'),
              action: bulkActionState.action,
              step: 'finish'
            },
            complete: function () {
              $('#bulk-action-progress-bar')
                .removeClass('progress-bar-striped progress-bar-animated ' + meta.barClass)
                .addClass('bg-success');
              updateBatchBarUI('bulk-action', 100, 'Selesai', bulkActionState.processedCount, bulkActionState.totalSelected);

              if (cancelled) {
                finishBulkActionModal(
                  'fas fa-exclamation-circle text-warning',
                  'Proses Dihentikan',
                  'Proses dihentikan oleh pengguna. ' + bulkActionState.processedCount + ' dari ' + bulkActionState.totalSelected + ' data telah ' + meta.doneVerb + '.',
                  false
                );
              } else {
                finishBulkActionModal(
                  'fas fa-check-circle text-success',
                  'Proses Selesai!',
                  'Berhasil memproses ' + bulkActionState.processedCount + ' data (' + meta.doneVerb + ').',
                  true
                );
              }
            }
          });
        }

        function runNextBulkActionChunk() {
          if (bulkActionState.isCancelled) {
            finalizeBulkAction(true);
            return;
          }

          if (bulkActionState.chunkIndex >= bulkActionState.chunks.length) {
            finalizeBulkAction(false);
            return;
          }

          var bulkUrl = "{{ Route::has(get_post_type() . '.bulkaction') ? route(get_post_type() . '.bulkaction') : '' }}";
          var meta = bulkActionState.config;
          var chunk = bulkActionState.chunks[bulkActionState.chunkIndex];
          var currentPct = bulkActionState.totalSelected > 0
            ? Math.min(97, Math.round((bulkActionState.attemptedCount / bulkActionState.totalSelected) * 100))
            : 0;

          updateBatchBarUI('bulk-action', currentPct, meta.stageText, bulkActionState.processedCount, bulkActionState.totalSelected);

          $.ajax({
            url: bulkUrl,
            type: 'POST',
            timeout: 60000,
            data: {
              _token: $('meta[name="csrf-token"]').attr('content'),
              id: chunk,
              action: bulkActionState.action,
              step: 'batch'
            },
            success: function (res) {
              bulkActionState.retryCount = 0;
              chunk.forEach(function (id) {
                selectedPostIds.delete(String(id));
                selectedPostIds.delete(id);
              });

              bulkActionState.attemptedCount += chunk.length;
              bulkActionState.processedCount += parseInt((res && res.processed) || chunk.length, 10);
              bulkActionState.chunkIndex++;

              if (res && Array.isArray(res.titles)) {
                appendBatchActivityLog('bulk-action', res.titles, meta.logIconClass);
              }

              var nextPct = bulkActionState.totalSelected > 0
                ? Math.min(98, Math.round((bulkActionState.attemptedCount / bulkActionState.totalSelected) * 100))
                : 98;
              var lastTitle = (res && Array.isArray(res.titles) && res.titles.length) ? res.titles[res.titles.length - 1] : '';
              updateBatchBarUI(
                'bulk-action',
                nextPct,
                lastTitle ? (meta.itemVerb + ': ' + lastTitle) : meta.stageText,
                bulkActionState.processedCount,
                bulkActionState.totalSelected
              );

              if (bulkActionState.isCancelled) {
                finalizeBulkAction(true);
                return;
              }

              setTimeout(runNextBulkActionChunk, 60);
            },
            error: function (xhr) {
              if (bulkActionState.isCancelled) {
                finalizeBulkAction(true);
                return;
              }
              if (bulkActionState.retryCount < 3) {
                bulkActionState.retryCount++;
                updateBatchBarUI(
                  'bulk-action',
                  currentPct,
                  'Koneksi terganggu, mencoba ulang (' + bulkActionState.retryCount + '/3)...',
                  bulkActionState.processedCount,
                  bulkActionState.totalSelected
                );
                setTimeout(runNextBulkActionChunk, 1500);
                return;
              }
              var errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Tindakan gagal dilakukan.';
              finishBulkActionModal(
                'fas fa-times-circle text-danger',
                'Proses Terhenti',
                errMsg + (bulkActionState.processedCount > 0 ? ' (' + bulkActionState.processedCount + ' data telah diproses sebelum terhenti).' : ''),
                false
              );
            }
          });
        }

        function startBulkActionBatch(selectedIds, action) {
          var meta = bulkActionMeta[action] || bulkActionMeta.publish;
          var chunkSize = Math.min(25, Math.max(5, Math.ceil(selectedIds.length / 5)));
          var chunks = [];
          for (var i = 0; i < selectedIds.length; i += chunkSize) {
            chunks.push(selectedIds.slice(i, i + chunkSize));
          }

          bulkActionState.isRunning = true;
          bulkActionState.isCancelled = false;
          bulkActionState.chunks = chunks;
          bulkActionState.chunkIndex = 0;
          bulkActionState.totalSelected = selectedIds.length;
          bulkActionState.attemptedCount = 0;
          bulkActionState.processedCount = 0;
          bulkActionState.retryCount = 0;
          bulkActionState.action = action;
          bulkActionState.config = meta;

          $('#bulk-action-modal-header').attr('class', meta.headerClass);
          $('#bulk-action-header-close').attr('class', meta.closeClass).prop('disabled', true);
          $('#bulk-action-header-icon').attr('class', meta.iconClass);
          $('#bulk-action-modal-title').text(meta.title);
          $('#bulk-action-stage-text').text(meta.stageText);
          $('#bulk-action-pct-badge').attr('class', meta.badgeClass);
          $('#bulk-action-status-spinner').attr('class', meta.spinnerClass);
          $('#bulk-action-progress-bar')
            .attr('class', 'progress-bar progress-bar-striped progress-bar-animated ' + meta.barClass)
            .css('width', '0%')
            .attr('aria-valuenow', 0);
          $('#bulk-action-activity-log').html('<div class="text-muted text-center py-2">Menunggu pemrosesan batch...</div>');
          $('#btn-abort-bulk-action').prop('disabled', false).html('<i class="fas fa-stop mr-1"></i> Hentikan');

          updateBatchBarUI('bulk-action', 0, meta.stageText, 0, selectedIds.length);
          switchBulkActionView('progress');
          $('#modal-bulk-action').modal('show');

          runNextBulkActionChunk();
        }

        $('#modal-bulk-action').on('hide.bs.modal', function (e) {
          if (bulkActionState.isRunning) {
            e.preventDefault();
          }
        });

        $('#btn-abort-bulk-action').on('click', function () {
          if (!bulkActionState.isRunning) return;
          bulkActionState.isCancelled = true;
          $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menghentikan...');
          $('#bulk-action-status-detail').text('Menghentikan setelah batch saat ini selesai...');
        });

        // Eksekusi Bulk Action (termasuk item dari page lain)
        $('#applyAction').click(function () {
          var selectedIds = Array.from(selectedPostIds);
          var action = $('#bulkAction').val();

          if (selectedIds.length === 0) {
            if (typeof swal === 'function') {
              swal("Perhatian", "Pilih data terlebih dahulu melalui checkbox!", "warning");
            } else {
              alert("Pilih data terlebih dahulu melalui checkbox!");
            }
            return;
          }

          if (!action) {
            if (typeof swal === 'function') {
              swal("Perhatian", "Silakan pilih tindakan yang ingin dilakukan!", "warning");
            } else {
              alert("Silakan pilih tindakan yang ingin dilakukan!");
            }
            return;
          }

          var actionLabel = action === 'delete' ? 'Hapus' : (action === 'draft' ? 'Jadikan Draft' : 'Publikasikan');

          swal(
            {
              title: actionLabel + " " + selectedIds.length + " data terpilih?",
              text: "Tindakan akan diterapkan pada " + selectedIds.length + " data yang dipilih (termasuk dari halaman lain).",
              type: "warning",
              showCancelButton: true,
              confirmButtonText: "Iya, Lakukan!",
              cancelButtonText: "Tidak, Batalkan!",
              closeOnConfirm: true,
              closeOnCancel: false,
            },
            function (isConfirm) {
              if (isConfirm) {
                setTimeout(function () {
                  startBulkActionBatch(selectedIds, action);
                }, 150);
              } else {
                swal("Dibatalkan", "Tindakan dibatalkan", "error");
              }
            }
          );
        });

        // Handler Konfirmasi Input Kata HAPUS pada Modal Delete All
        $('#confirmDeleteAllText').on('input', function () {
          var val = $(this).val().trim().toUpperCase();
          $('#btn-execute-delete-all').prop('disabled', val !== 'HAPUS');
        });

        function collectActiveFilterParams(scope, baseData) {
          var postData = Object.assign({
            _token: $('meta[name="csrf-token"]').attr('content'),
            scope: scope
          }, baseData || {});

          if (scope === 'filtered') {
            postData.status = $("#status").val();
            postData.user_id = $("#user_id").val();
            postData.from_date = $("#from_date").val();
            postData.to_date = $("#to_date").val();
            postData.search = $("input[type=search]").val();
            @if(current_module()->form->post_parent)
              postData.parent_id = $("#parent_id").val();
            @endif
            @if(current_module()->form->category)
              postData.category_id = $("#category_id").val();
            @endif
            @if(current_module()->form->tag)
              postData.tag_id = $("#tag_id").val();
            @endif
            @if(config('modules.multisite_enabled') && is_main_domain())
              postData.tenant_id = $("#tenant_id").val();
            @endif
                  }
          return postData;
        }

        function initMassBatchModal(cfg) {
          var prefix = cfg.prefix;
          var $modal = $('#modal-' + prefix);
          if (!$modal.length || !cfg.url) return;

          var state = {
            isRunning: false,
            isCancelled: false,
            total: 0,
            processed: 0,
            batchSize: 30,
            retryCount: 0,
            lastParams: null
          };

          function switchView(stage) {
            $('#' + prefix + '-form-view').toggle(stage === 'form');
            $('#' + prefix + '-progress-view').toggle(stage === 'progress');
            $('#' + prefix + '-done-view').toggle(stage === 'done');

            $('#' + prefix + '-footer-form').toggleClass('d-flex', stage === 'form').toggleClass('d-none', stage !== 'form');
            $('#' + prefix + '-footer-progress').toggleClass('d-flex', stage === 'progress').toggleClass('d-none', stage !== 'progress');
            $('#' + prefix + '-footer-done').toggleClass('d-flex', stage === 'done').toggleClass('d-none', stage !== 'done');
          }

          function showDone(iconClass, title, summary) {
            state.isRunning = false;
            $('#' + prefix + '-header-close').prop('disabled', false);
            $('#' + prefix + '-done-icon').attr('class', iconClass);
            $('#' + prefix + '-done-title').text(title);
            $('#' + prefix + '-done-summary').text(summary);
            switchView('done');

            selectedPostIds.clear();
            $('#select-all').prop('checked', false);
            updateCheckboxUI();
            $(".datatable").DataTable().ajax.reload(null, false);
          }

          function resetModal() {
            state.isRunning = false;
            state.isCancelled = false;
            state.total = 0;
            state.processed = 0;
            state.retryCount = 0;
            $('#' + prefix + '-header-close').prop('disabled', false);
            $('#' + prefix + '-progress-bar')
              .addClass('progress-bar-striped progress-bar-animated ' + cfg.barClass)
              .removeClass('bg-success')
              .css('width', '0%')
              .attr('aria-valuenow', 0);
            $('#' + prefix + '-pct-badge').text('0%');
            $('#' + prefix + '-stage-text').text(cfg.initStageText);
            $('#' + prefix + '-status-detail').text(cfg.initDetailText);
            $('#' + prefix + '-counter').text('0 / 0');
            $('#' + prefix + '-activity-log').html('<div class="text-muted text-center py-2">Menunggu pemrosesan batch...</div>');
            switchView('form');
            if (typeof cfg.onReset === 'function') cfg.onReset();
          }

          function finalizeOperation(cancelled) {
            updateBatchBarUI(prefix, 98, 'Memperbarui cache modul...', state.processed, state.total);
            $.ajax({
              url: cfg.url,
              type: 'POST',
              timeout: 60000,
              data: Object.assign({}, state.lastParams, { action: 'finish' }),
              complete: function () {
                $('#' + prefix + '-progress-bar')
                  .removeClass('progress-bar-striped progress-bar-animated ' + cfg.barClass)
                  .addClass('bg-success');
                updateBatchBarUI(prefix, 100, 'Selesai', state.processed, state.total);
                if (cancelled) {
                  showDone('fas fa-exclamation-circle text-warning', cfg.abortedTitle, cfg.formatAbortedSummary(state.processed, state.total));
                } else {
                  showDone('fas fa-check-circle text-success', cfg.doneTitle, cfg.formatDoneSummary(state.processed, state.lastParams));
                }
              }
            });
          }

          function runNextBatch() {
            if (state.isCancelled) {
              finalizeOperation(true);
              return;
            }

            var currentPct = state.total > 0 ? Math.min(97, Math.round((state.processed / state.total) * 100)) : 0;
            updateBatchBarUI(prefix, currentPct, cfg.processingText, state.processed, state.total);

            $.ajax({
              url: cfg.url,
              type: 'POST',
              timeout: 60000,
              data: Object.assign({}, state.lastParams, { action: 'batch', batch_size: state.batchSize }),
              success: function (res) {
                if (!res || !res.success) {
                  handleBatchError((res && res.message) ? res.message : cfg.errorMessage);
                  return;
                }

                state.retryCount = 0;
                var processedNow = parseInt(res.processed || 0, 10);
                state.processed += processedNow;
                var remainingNow = parseInt(res.remaining || 0, 10);
                state.total = Math.max(state.total, state.processed + remainingNow);

                appendBatchActivityLog(prefix, res.titles, cfg.logIconClass);

                var nextPct = state.total > 0 ? Math.min(98, Math.round((state.processed / state.total) * 100)) : 98;
                var lastTitle = (Array.isArray(res.titles) && res.titles.length) ? res.titles[res.titles.length - 1] : '';
                updateBatchBarUI(prefix, nextPct, lastTitle ? (cfg.itemVerb + ': ' + lastTitle) : cfg.processingText, state.processed, state.total);

                if (state.isCancelled) {
                  finalizeOperation(true);
                  return;
                }

                if (res.has_more) {
                  setTimeout(runNextBatch, 60);
                } else {
                  finalizeOperation(false);
                }
              },
              error: function (xhr) {
                if (state.isCancelled) {
                  finalizeOperation(true);
                  return;
                }
                if (state.retryCount < 3) {
                  state.retryCount++;
                  updateBatchBarUI(prefix, currentPct, 'Koneksi terganggu, mencoba ulang (' + state.retryCount + '/3)...', state.processed, state.total);
                  setTimeout(runNextBatch, 1500);
                  return;
                }
                var errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : cfg.errorMessage;
                handleBatchError(errMsg);
              }
            });
          }

          function handleBatchError(errMsg) {
            state.isRunning = false;
            $('#' + prefix + '-header-close').prop('disabled', false);
            showDone('fas fa-times-circle text-danger', 'Proses Terhenti', errMsg + (state.processed > 0 ? ' (' + state.processed + ' data telah diproses sebelum terhenti).' : ''));
          }

          $modal.on('show.bs.modal', function () {
            if (!state.isRunning) {
              resetModal();
            }
          });

          $modal.on('hide.bs.modal', function (e) {
            if (state.isRunning) {
              e.preventDefault();
            }
          });

          $('#btn-execute-' + prefix).on('click', function () {
            if (state.isRunning) return;
            state.lastParams = cfg.getParams();
            state.isRunning = true;
            state.isCancelled = false;
            state.processed = 0;
            state.retryCount = 0;

            $('#' + prefix + '-header-close').prop('disabled', true);
            switchView('progress');
            updateBatchBarUI(prefix, 0, 'Menghitung total data...', 0, 0);

            $.ajax({
              url: cfg.url,
              type: 'POST',
              timeout: 60000,
              data: Object.assign({}, state.lastParams, { action: 'init' }),
              success: function (res) {
                if (!res || !res.success) {
                  handleBatchError((res && res.message) ? res.message : cfg.errorMessage);
                  return;
                }
                state.total = parseInt(res.total || 0, 10);
                state.batchSize = parseInt(res.batch_size || 30, 10);

                if (state.total <= 0) {
                  showDone('fas fa-info-circle text-warning', 'Tidak Ada Data', cfg.getEmptyMessage(state.lastParams));
                  return;
                }

                $('#' + prefix + '-stage-text').text(cfg.getRunningStageText(state.lastParams));
                updateBatchBarUI(prefix, 0, cfg.processingText, 0, state.total);
                runNextBatch();
              },
              error: function (xhr) {
                var errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : cfg.errorMessage;
                handleBatchError(errMsg);
              }
            });
          });

          $('#btn-abort-' + prefix).on('click', function () {
            if (!state.isRunning) return;
            state.isCancelled = true;
            $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menghentikan...');
            $('#' + prefix + '-status-detail').text('Menghentikan setelah batch saat ini selesai...');
          });

          $modal.on('hidden.bs.modal', function () {
            if (!state.isRunning) {
              $('#btn-abort-' + prefix).prop('disabled', false).html('<i class="fas fa-stop mr-1"></i> Hentikan');
              resetModal();
            }
          });
        }

        // Inisialisasi Progress Bar Hapus Semua Data
        initMassBatchModal({
          prefix: 'delete-all',
          url: "{{ Route::has(get_post_type() . '.delete_all') ? route(get_post_type() . '.delete_all') : '' }}",
          barClass: 'bg-danger',
          initStageText: 'Menyiapkan penghapusan...',
          initDetailText: 'Menghitung jumlah data...',
          processingText: 'Menghapus data...',
          itemVerb: 'Dihapus',
          logIconClass: 'fas fa-trash-alt text-danger',
          doneTitle: 'Penghapusan Selesai!',
          abortedTitle: 'Penghapusan Dihentikan',
          errorMessage: 'Gagal menghapus data.',
          getParams: function () {
            var deleteType = $('input[name="delete_all_type"]:checked').val();
            var scope = $('input[name="delete_all_scope"]:checked').val();
            return collectActiveFilterParams(scope, { delete_type: deleteType });
          },
          getRunningStageText: function (params) {
            return params.delete_type === 'permanent' ? 'Menghapus Data Permanen...' : 'Memindahkan Data ke Sampah...';
          },
          getEmptyMessage: function (params) {
            if (params.delete_type !== 'permanent' && params.scope === 'filtered' && params.status === 'sampah') {
              return 'Data di tab Sampah sudah berada di kotak sampah. Pilih "Hapus Permanen" untuk menghapus selamanya.';
            }
            return 'Tidak ada data yang memenuhi kriteria untuk dihapus.';
          },
          formatDoneSummary: function (count, params) {
            var actionText = params.delete_type === 'permanent' ? 'secara permanen' : 'ke kotak sampah';
            return 'Berhasil menghapus ' + count + ' data ' + actionText + '.';
          },
          formatAbortedSummary: function (processed, total) {
            return 'Proses dihentikan oleh pengguna. ' + processed + ' dari ' + total + ' data telah dihapus.';
          },
          onReset: function () {
            $('#confirmDeleteAllText').val('');
            $('#btn-execute-delete-all').prop('disabled', true);
          }
        });

        // Inisialisasi Progress Bar Pulihkan Semua Data (Trashed)
        initMassBatchModal({
          prefix: 'restore-all',
          url: "{{ Route::has(get_post_type() . '.restore_all') ? route(get_post_type() . '.restore_all') : '' }}",
          barClass: 'bg-info',
          initStageText: 'Menyiapkan pemulihan...',
          initDetailText: 'Menghitung data di kotak sampah...',
          processingText: 'Memulihkan data...',
          itemVerb: 'Dipulihkan',
          logIconClass: 'fas fa-check text-success',
          doneTitle: 'Pemulihan Selesai!',
          abortedTitle: 'Pemulihan Dihentikan',
          errorMessage: 'Gagal memulihkan data.',
          getParams: function () {
            var restoreStatus = $('input[name="restore_all_status"]:checked').val();
            var scope = $('input[name="restore_all_scope"]:checked').val();
            return collectActiveFilterParams(scope, { restore_status: restoreStatus });
          },
          getRunningStageText: function () {
            return 'Memulihkan Data dari Kotak Sampah...';
          },
          getEmptyMessage: function () {
            return 'Tidak ada data di kotak sampah yang memenuhi kriteria untuk dipulihkan.';
          },
          formatDoneSummary: function (count) {
            return 'Berhasil memulihkan ' + count + ' data dari kotak sampah.';
          },
          formatAbortedSummary: function (processed, total) {
            return 'Proses dihentikan oleh pengguna. ' + processed + ' dari ' + total + ' data telah dipulihkan.';
          }
        });
      });


      function toggleTrashRestoreButton() {
        var isTrashedFilter = ($('#status').val() === 'sampah');
        var $restoreBtn = $('#btn-restore-all-trigger');
        if ($restoreBtn.length) {
          $restoreBtn.toggleClass('d-none', !isTrashedFilter).toggleClass('d-inline-flex', isTrashedFilter);
        }
      }

      window.filterStatusCard = function (status) {
        @if(config('modules.multisite_enabled') && is_main_domain())
          if ($('#tenant_id').length && !$('#tenant_id').val()) {
            $('#filter-modal').modal('show');
            if (typeof swal === 'function') {
              swal("Perhatian", "Silakan pilih domain tenant terlebih dahulu pada filter!", "info");
            }
            return;
          }
        @endif
        $('#status').val(status).trigger('change');
        toggleTrashRestoreButton();
      };

      $(document).ready(function () {
        $(document).on('change', '#status, #tenant_id', toggleTrashRestoreButton);
        toggleTrashRestoreButton();

        $('.datatable').on('xhr.dt', function (e, settings, json, xhr) {
          toggleTrashRestoreButton();
          if (json && json.counts) {
            $('#count-publish').text(json.counts.publish);
            $('#count-draft').text(json.counts.draft);
            $('#count-trash').text(json.counts.trash);
            if ($('#count-category').length) {
              $('#count-category').text(json.counts.category);
            }
          }
        });

        $('#guideModal').on('hidden.bs.modal', function () {
          var $iframe = $(this).find('iframe');
          if ($iframe.length) {
            var src = $iframe.attr('src');
            $iframe.attr('src', '');
            $iframe.attr('src', src);
          }
        });
      });
    </script>
    <script>
      // Cetak filtered posts PDF
      window.printFilteredPosts = function () {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = "{{ route('print.posts') }}";
        form.target = '_blank';

        var params = {
          _token: "{{ csrf_token() }}",
          type: "{{ get_post_type() }}",
          search: $('input[type=search]').val() || '',
          status: $('#status').val() || '',
          category_id: $('#category_id').val() || '',
          tag_id: $('#tag_id').val() || '',
          parent_id: $('#parent_id').val() || '',
          tenant_id: $('#tenant_id').val() || '',
          user_id: $('#user_id').val() || '',
          from_date: $('#from_date').val() || '',
          to_date: $('#to_date').val() || ''
        };

        for (var key in params) {
          if (params.hasOwnProperty(key)) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = params[key];
            form.appendChild(input);
          }
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
      };

      // Counter effect
      document.addEventListener('DOMContentLoaded', function () {
        const counters = document.querySelectorAll('.counter-effect');
        counters.forEach(counter => {
          const updateCount = () => {
            const target = +counter.getAttribute('data-target');
            const count = +counter.innerText;
            const speed = 20;
            const inc = target / speed;

            if (count < target) {
              counter.innerText = Math.ceil(count + inc);
              setTimeout(updateCount, 40);
            } else {
              counter.innerText = target;
            }
          };
          updateCount();
        });
      });
    </script>
    {{datatable_asset('js')}}
    @include('cms::backend.layout.js')
  @endpush

@endsection