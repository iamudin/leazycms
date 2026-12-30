@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@include('cms::backend.posts.style')
@section('content')
  @php
    $saya = auth()->user();
    $tipe = get_post_type();
    $boleh = fn ($aksi) => $saya->isAdmin() || !$saya->hasRole($tipe, $aksi, true);
    $bolehHapus = in_array('delete', $module->route) && $boleh('delete');
    $keterangan = trim((string) ($module->description ?? ''));
  @endphp
  <div class="tnt pos">
    <div class="tnt-atas">
      <div class="pos-kepala">
        <i class="fa {{ $module->icon }}" aria-hidden="true"></i>
        <div>
          <h1>{{ $module->title }}</h1>
          <span class="tnt-redup" id="pos-ringkas">{{ $keterangan }}</span>
        </div>
      </div>
      <div class="tnt-aksi">
        @if($module->web->index)<a href="{{ url($module->name) }}" target="_blank" rel="noopener" class="tnt-tombol"><i class="fa fa-external-link" aria-hidden="true"></i> Lihat di web</a>@endif
        @if($module->form->category && ($saya->isAdmin() || !$saya->hasRole('category' . $module->name, 'index', true)))<a wire:navigate href="{{ route($tipe . '.category') }}" class="tnt-tombol"><i class="fa fa-folder-o" aria-hidden="true"></i> Kategori</a>@endif
        @if($saya->isAdmin() && $module->public && $module->web->index)@include('cms::backend.posts.per-halaman')@endif
        <div class="dropdown">
          <button type="button" class="tnt-tombol tnt-tombol--ikon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Tindakan lain"><i class="fa fa-ellipsis-h" aria-hidden="true"></i></button>
          <div class="dropdown-menu dropdown-menu-right">
            <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal-cetak"><i class="fa fa-print" aria-hidden="true"></i> Cetak atau unduh daftar</button>
            @if(!empty($module->guide))<button type="button" class="dropdown-item" data-toggle="modal" data-target="#guideModal"><i class="fa fa-question-circle-o" aria-hidden="true"></i> Panduan modul</button>@endif
            @if($saya->isAdmin() && need_sync_dummy())<button type="button" class="dropdown-item btn-sync-dummy"><i class="fa fa-refresh" aria-hidden="true"></i> Sinkron data contoh</button>@endif
            @if($bolehHapus)
              <button type="button" class="dropdown-item d-none" id="btn-restore-all-trigger" data-toggle="modal" data-target="#modal-restore-all"><i class="fa fa-undo" aria-hidden="true"></i> Pulihkan semua</button>
              <button type="button" class="dropdown-item bahaya" data-toggle="modal" data-target="#modal-delete-all"><i class="fa fa-trash-o" aria-hidden="true"></i> <span id="pos-teks-hapus">Hapus semua…</span></button>
            @endif
          </div>
        </div>
        @if(Route::has($tipe . '.create') && $boleh('create'))<a wire:navigate href="{{ route($tipe . '.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah {{ $module->title }}</a>@endif
      </div>
    </div>
    @include('cms::backend.layout.error')
    <div class="tnt-kotak">
      <div class="tnt-tab" role="group" aria-label="Status">
        @foreach([
          '' => ['Semua', 'semua', 'fa-list-ul', '#2563eb', 'Semua data, baik yang sudah terbit maupun masih draf. Yang ada di Sampah tidak termasuk.'],
          'publish' => ['Terbit', 'publish', 'fa-check-circle', '#15803d', 'Data yang sudah tampil di website dan bisa dilihat pengunjung.'],
          'draft' => ['Draf', 'draft', 'fa-pencil-square-o', '#a16207', 'Data yang masih disiapkan. Belum tampil di website.'],
          'disematkan' => ['Disematkan', 'disematkan', 'fa-thumb-tack', '#c2410c', 'Data yang diutamakan. Aktifkan sematan di halaman edit.'],
          'sampah' => ['Sampah', 'sampah', 'fa-trash-o', '#b42318', 'Data yang dihapus. Tidak tampil di website, tetapi masih bisa dipulihkan.'],
        ] as $nilai => [$nama, $hitung, $ikon, $warna, $maksud])
          <button type="button" data-status="{{ $nilai }}" data-maksud="{{ $maksud }}" aria-description="{{ $maksud }}" aria-pressed="{{ $nilai === '' ? 'true' : 'false' }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i> {{ $nama }}<b data-hitung="{{ $hitung }}">…</b></button>
        @endforeach
      </div>
      <p class="pos-maksud tnt-redup" id="pos-maksud"></p>
      @include('cms::backend.posts.filter')
      <div class="bulkaction pos-massal" role="status">
        <div>
          <b><span id="bulk-selected-count">0</span> dipilih</b>
          <select id="bulkAction" class="d-none" aria-hidden="true" tabindex="-1"><option value=""></option><option value="delete"></option><option value="draft"></option><option value="publish"></option></select>
          <button type="button" id="applyAction" class="d-none" tabindex="-1"></button>
          @if($boleh('update'))
            <button type="button" class="tnt-tombol" data-massal="publish"><i class="fa fa-check-circle" aria-hidden="true"></i> <span>Terbitkan</span></button>
            <button type="button" class="tnt-tombol" data-massal="draft"><i class="fa fa-pencil-square-o" aria-hidden="true"></i> <span>Jadikan draf</span></button>
          @endif
          @if($bolehHapus)<button type="button" class="tnt-tombol" data-massal="delete" style="color:#b42318"><i class="fa fa-trash-o" aria-hidden="true"></i> <span>Hapus</span></button>@endif
          <button type="button" id="clearSelection" class="tnt-tautan">Batal pilih</button>
        </div>
      </div>
      <table class="datatable pos-tabel" style="width:100%">
        <thead>
          <tr>
            <th style="width:18px">
              <input type="checkbox" id="select-all" aria-label="Pilih semua di halaman ini">
            </th>
            @if(current_module()->web->sortable ?? false)
              <th style="width:18px" title="Tarik &amp; Lepas untuk mengubah urutan"><i
                  class="fa fa-sort-amount-up"></i></th>
            @endif
            @if(isset(current_module()->datatable?->index_column) && current_module()->datatable?->index_column == true)
              <th style="width:18px">#</th>
            @endif
            @if(current_module()->form->thumbnail)
              <th style="width:52px">Gambar</th>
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

              <th style="width:110px">Dibuat</th>

              <th style="width:110px">Diubah</th>
            @endif
            @if(current_module()->web->detail)
              <th style="width:60px">Dilihat</th>
            @endif
            <th style="width:90px">Status</th>
            <th style="width:110px"><span class="sr-only">Aksi</span></th>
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
  </div>
  @include('cms::backend.posts.datatable')
  @include('cms::backend.posts.massal-skrip')
  @include('cms::backend.posts.cetak-skrip')
  @include('cms::backend.posts.cetak')
  @if(!in_array($module->name, ['menu', 'banner']))@include('cms::backend.posts.cetak-satu')@endif
  @include('cms::backend.posts.delete_all_modal')
  @include('cms::backend.posts.restore_all_modal')
  @include('cms::backend.posts.bulk_action_modal')
  @if(auth()->user()->isAdmin() && need_sync_dummy())
    @include('cms::backend.posts.sync_dummy')
  @endif

  @include('cms::backend.comments.modal')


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
      $(function () {
        var selectedPostIds = new Set();
        window.selectedPostIds = selectedPostIds;

        // Keadaan tiap baris yang pernah tampil, supaya pilihan di halaman lain tetap dikenali
        var keadaan = {};
        function bisaDiproses(aksi) {
          return Array.from(selectedPostIds).filter(function (id) {
            var k = keadaan[id];
            if (aksi === 'delete' || !k) return true;
            return k.status !== aksi && !(aksi === 'publish' && k.tanpaJudul);
          });
        }
        function perbaruiTombolMassal() {
          var diSampah = $('#status').val() === 'sampah', total = selectedPostIds.size;
          var teks = diSampah
            ? { publish: 'Pulihkan & terbitkan', draft: 'Pulihkan ke draf', delete: 'Hapus permanen' }
            : { publish: 'Terbitkan', draft: 'Jadikan draf', delete: 'Hapus' };
          $('[data-massal]').each(function () {
            var aksi = this.dataset.massal, bisa = bisaDiproses(aksi).length, alasan = '';
            if (total && !bisa) {
              var adaTanpaJudul = aksi === 'publish' && Array.from(selectedPostIds).some(function (id) { return keadaan[id] && keadaan[id].tanpaJudul && keadaan[id].status !== 'publish'; });
              alasan = adaTanpaJudul ? 'Isi judulnya dulu sebelum diterbitkan' : (aksi === 'publish' ? 'Semua yang dipilih sudah terbit' : 'Semua yang dipilih sudah draf');
            } else if (bisa < total) {
              alasan = 'Hanya berlaku untuk ' + bisa + ' dari ' + total + ' data yang dipilih';
            }
            $(this).prop('disabled', !bisa).attr('title', alasan || null)
              .find('span').text(teks[aksi] + (bisa && bisa < total ? ' (' + bisa + ')' : ''));
          });
        }

        function updateCheckboxUI() {
          $('.dt-checkbox').each(function () {
            keadaan[this.value] = { status: this.dataset.keadaan, tanpaJudul: 'tanpaJudul' in this.dataset };
          });
          perbaruiTombolMassal();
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
                $(this).prop('checked', true).closest('tr').addClass('dipilih');
              } else {
                $(this).prop('checked', false).closest('tr').removeClass('dipilih');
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
                  bulkActionState.ditahan
                    ? (bulkActionState.processedCount - bulkActionState.ditahan) + ' data ' + meta.doneVerb + '. ' + bulkActionState.ditahan + ' lainnya disimpan sebagai draf untuk diperiksa dulu.'
                    : 'Berhasil memproses ' + bulkActionState.processedCount + ' data (' + meta.doneVerb + ').',
                  !bulkActionState.ditahan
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
              bulkActionState.ditahan = (bulkActionState.ditahan || 0) + parseInt((res && res.ditahan) || 0, 10);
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
          bulkActionState.ditahan = 0;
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
          var action = $('#bulkAction').val();
          var selectedIds = bisaDiproses(action);
          var dilewati = selectedPostIds.size - selectedIds.length;

          if (selectedIds.length === 0) {
            kabari('Centang datanya dulu.', 'warning');
            return;
          }

          if (!action) {
            kabari('Pilih tindakannya dulu.', 'warning');
            return;
          }

          var diSampah = $('#status').val() === 'sampah';
          var actionLabel = action === 'delete' ? (diSampah ? 'Hapus permanen' : 'Hapus') : ((diSampah ? 'Pulihkan dan ' : '') + (action === 'draft' ? 'jadikan draf' : 'terbitkan'));
          actionLabel = actionLabel.charAt(0).toUpperCase() + actionLabel.slice(1);

          konfirmasi(
            {
              title: actionLabel + " " + selectedIds.length + " data terpilih?",
              text: (action === 'delete' ? (diSampah ? "Data tidak bisa dikembalikan lagi. " : "Data dipindahkan ke Sampah dan masih bisa dipulihkan. ") : "") + (dilewati ? dilewati + " data lain yang dipilih dilewati karena tidak perlu diubah atau belum berjudul." : "Termasuk yang dipilih di halaman lain."),
              type: "warning",
              showCancelButton: true,
              confirmButtonText: "Ya, lanjutkan",
              cancelButtonText: "Batal",
            },
            function (isConfirm) {
              if (isConfirm) {
                setTimeout(function () {
                  startBulkActionBatch(selectedIds, action);
                }, 150);
              }
            }
          );
        });
      });

      $(document).ready(function () {
        $('.datatable').on('xhr.dt', function (e, settings, json) {
          if (!json || !json.counts) return;
          Object.keys(json.counts).forEach(function (k) {
            $('[data-hitung="' + k + '"]').text(Number(json.counts[k]).toLocaleString('id-ID'));
          });
        });

        // Penjelasan tiap tab saat disorot; di layar sentuh tampil sebagai teks di bawah tab
        $('[data-status]').tooltip({ title: function () { return this.dataset.maksud; }, trigger: 'hover', placement: 'bottom', container: 'body', boundary: 'window' })
          .on('click', function () { $(this).tooltip('hide'); });

        // Tindakan massal: tombol langsung, konfirmasinya tetap di #applyAction
        $('[data-massal]').on('click', function () {
          $('#bulkAction').val($(this).data('massal'));
          $('#applyAction').trigger('click');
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
    {{datatable_asset('js')}}
    @include('cms::backend.layout.js')
  @endpush

@endsection