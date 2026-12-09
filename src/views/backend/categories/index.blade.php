@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])
@section('content')
    <div class="row">
        <div class="col-lg-12 mb-3">
            <h3 style="font-weight:normal;float:left"><i class="fa {{get_module_info('icon')}}" aria-hidden="true"></i>
                {{get_post_type('title_crud')}}
            </h3>
            <div class="pull-right">
                <a wire:navigate href="{{route(get_post_type())}}" class="btn btn-danger btn-sm"> <i class="fa fa-undo"
                        aria-hidden></i> Kembali</a>
            </div>
            @include('cms::backend.layout.error')
        </div>

        @php
            $canManageCategory = auth()->user()->isAdmin() || $dothing;
        @endphp
        @if($canManageCategory)
            <!-- Modal Kategori -->
            <div class="modal fade" id="categoryModal" tabindex="-1" role="dialog" aria-labelledby="categoryModalLabel"
                aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <form id="categoryForm" action="" method="post" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_method" id="categoryMethod" value="POST">
                        <div class="modal-content"
                            style="border-radius: 10px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title font-weight-bold" id="categoryModalTitle"><i
                                        class="fa fa-plus-circle text-primary"></i> Tambah Kategori</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold mb-1">Nama Kategori</label>
                                    <input class="form-control" id="cat_name" name="name" type="text"
                                        placeholder="Masukkan Nama Kategori" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold mb-1">Keterangan</label>
                                    <textarea class="form-control" id="cat_description" name="description" rows="3"
                                        placeholder="Masukkan Keterangan"></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="font-weight-bold mb-1">Urutan</label>
                                            @php
                                                $count = \Leazycms\Web\Models\Category::whereType(current_module()->name)->whereStatus('publish')->count();
                                            @endphp
                                            <select name="sort" id="cat_sort" class="form-control">
                                                <option value="0">Pilih</option>
                                                @for($i = 1; $i <= $count + 1; $i++)
                                                    <option value="{{ $i }}">{{ $i }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="font-weight-bold mb-1">Status</label><br>
                                            <div class="custom-control custom-radio custom-control-inline mt-1">
                                                <input type="radio" id="statusPublish" name="status" value="publish"
                                                    class="custom-control-input" checked>
                                                <label class="custom-control-label" for="statusPublish">Publish</label>
                                            </div>
                                            <div class="custom-control custom-radio custom-control-inline mt-1">
                                                <input type="radio" id="statusDraft" name="status" value="draft"
                                                    class="custom-control-input">
                                                <label class="custom-control-label" for="statusDraft">Draft</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold mb-1">Ikon Kategori</label>
                                    <div id="iconPreviewContainer" style="display: none;" class="media-preview-wrapper mb-2">
                                        <img id="cat_icon_preview" src=""
                                            style="height: 60px; object-fit: contain; background: #f8f9fa; border-radius: 8px; padding: 5px; border: 1px solid #dee2e6;">
                                        <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger btn-remove-media ml-2"
                                            data-field="icon" title="Hapus Ikon"><i class="fa fa-trash"></i></a>
                                    </div>
                                    <div class="media-input-wrapper">
                                        <input accept="image/webp,image/gif,image/png,image/jpeg"
                                            class="compress-image form-control-file" name="icon" type="file">
                                    </div>
                                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah ikon.</small>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-light shadow-sm" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary shadow-sm"><i class="fa fa-save"></i> Simpan
                                    Kategori</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="col-lg-12">
            <style>
                .cat-board{background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 1px 3px rgba(16,24,40,.06);overflow:hidden}
                .cat-board__head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid #eef0f3}
                .cat-board__title{margin:0;font-size:1rem;font-weight:600;color:#111827;display:flex;align-items:center;gap:8px}
                .cat-board__count{background:#eef2ff;color:#3730a3;font-size:.75rem;font-weight:600;padding:2px 9px;border-radius:999px}
                .cat-board__hint{margin:4px 0 0;font-size:.8rem;color:#6b7280}
                .cat-board__tools{display:flex;align-items:center;flex-wrap:wrap;gap:8px 12px;margin-left:auto}
                .cat-bulk{align-items:center;gap:10px}
                .cat-bulk label{margin:0;display:flex;align-items:center;gap:6px;font-size:.82rem;color:#4b5563;cursor:pointer}
                .cat-bulk input{width:16px;height:16px;cursor:pointer;accent-color:#dc3545;margin:0}
                .cat-item{display:grid;grid-template-columns:18px 28px 44px minmax(0,1fr) auto;grid-template-areas:"select handle icon body side";align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #f1f3f5;background:#fff;transition:background-color .15s}
                .cat-item:last-child{border-bottom:0}
                .cat-item:hover{background:#f9fafb}
                .cat-item__select{grid-area:select;display:flex;align-items:center}
                .cat-item__select input{width:16px;height:16px;cursor:pointer;accent-color:#dc3545;margin:0}
                .cat-list:not(.cat-list--selectable) .cat-item{grid-template-columns:28px 44px minmax(0,1fr) auto;grid-template-areas:"handle icon body side"}
                .cat-list:not(.cat-list--selectable) .cat-item__select{display:none}
                .cat-item__handle{grid-area:handle;display:flex;align-items:center;justify-content:center;width:28px;height:36px;border-radius:6px;color:#9ca3af;cursor:grab;touch-action:none;user-select:none}
                .cat-item__handle:hover{background:#f3f4f6;color:#4b5563}
                .cat-item__handle:active{cursor:grabbing}
                .cat-item__icon{grid-area:icon;width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.05rem;overflow:hidden}
                .cat-item__icon img{width:100%;height:100%;object-fit:contain;padding:4px;background:#f8fafc;border:1px solid #eef0f3;border-radius:10px}
                .cat-item__body{grid-area:body;min-width:0}
                .cat-item__name{margin:0;font-weight:600;color:#111827;font-size:.95rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                .cat-item__meta{display:flex;align-items:center;flex-wrap:wrap;gap:4px 12px;margin-top:3px;font-size:.78rem;color:#6b7280;min-width:0}
                .cat-item__meta i{margin-right:4px}
                .cat-item__desc{flex:1 1 160px;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                .cat-item__side{grid-area:side;display:flex;align-items:center;gap:10px}
                .cat-order{font-size:.75rem;font-weight:600;color:#4b5563;background:#f3f4f6;border-radius:6px;padding:3px 8px;min-width:40px;text-align:center;font-variant-numeric:tabular-nums}
                .cat-pill{display:inline-flex;align-items:center;gap:6px;font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:999px;white-space:nowrap}
                .cat-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
                .cat-pill--publish{background:#ecfdf3;color:#067647}
                .cat-pill--draft{background:#f2f4f7;color:#475467}
                .cat-actions{display:flex;gap:4px}
                .cat-action{width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid #e5e7eb;background:#fff;color:#4b5563;cursor:pointer;transition:all .15s}
                .cat-action:hover,.cat-action:focus{text-decoration:none;outline:none}
                .cat-action--view:hover{color:#0e7490;border-color:#a5f3fc;background:#ecfeff}
                .cat-action--edit:hover{color:#b45309;border-color:#fcd34d;background:#fffbeb}
                .cat-action--delete:hover{color:#b91c1c;border-color:#fca5a5;background:#fef2f2}
                .cat-item--ghost{opacity:.45;background:#eef2ff}
                .cat-item--drag{box-shadow:0 12px 28px rgba(16,24,40,.18);border-radius:10px;opacity:.95!important}
                .cat-empty{text-align:center;padding:48px 20px;color:#6b7280}
                .cat-empty i{font-size:2.5rem;color:#d1d5db;margin-bottom:12px}
                .cat-empty h6{color:#374151;font-weight:600;margin-bottom:4px}
                @media (max-width:575.98px){
                    .cat-board__head{padding:14px 16px}
                    .cat-board__tools{width:100%;margin-left:0;justify-content:space-between}
                    .cat-item{grid-template-columns:18px 24px 40px minmax(0,1fr);grid-template-areas:"select handle icon body" ". . side side";gap:8px 10px;padding:12px 16px}
                    .cat-list:not(.cat-list--selectable) .cat-item{grid-template-columns:24px 40px minmax(0,1fr);grid-template-areas:"handle icon body" ". side side"}
                    .cat-item__icon{width:40px;height:40px}
                    .cat-item__side{gap:8px}
                    .cat-actions{margin-left:auto}
                    .cat-item__desc{display:none}
                }
            </style>

            @php
                $avatarColors = [['#e7f0ff', '#1d4ed8'], ['#e6f6ef', '#047857'], ['#fff4e5', '#b45309'], ['#fdecef', '#be123c'], ['#f1ecfe', '#6d28d9'], ['#e6f7fa', '#0e7490']];
                $showTenant = is_main_domain() && config('modules.multisite_enabled');
            @endphp

            <div class="cat-board">
                <div class="cat-board__head">
                    <div>
                        <h5 class="cat-board__title">
                            Daftar Kategori <span class="cat-board__count" id="categoryCount">{{ $categories->count() }}</span>
                        </h5>
                        <p class="cat-board__hint"><i class="fa-solid fa-grip-vertical"></i> Seret pegangan untuk mengubah urutan</p>
                    </div>
                    @if($canManageCategory)
                        <div class="cat-board__tools">
                            <div id="bulkActions" class="cat-bulk" style="display:none;">
                                <label>
                                    <input type="checkbox" id="selectAllEmpty">
                                    <span>Pilih semua tanpa data</span>
                                </label>
                                <button type="button" id="btnBulkDelete" class="btn btn-outline-danger btn-sm" disabled>
                                    <i class="fa fa-trash"></i> Hapus (<span id="selectedCount">0</span>)
                                </button>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openCreateModal()">
                                <i class="fa fa-plus"></i> Tambah Kategori
                            </button>
                        </div>
                    @endif
                </div>

                <div id="sortable-category-list" class="cat-list {{ $categories->where('posts_count', 0)->count() ? 'cat-list--selectable' : '' }}">
                    @foreach($categories as $index => $cat)
                        @php
                            $hasIcon = $cat->icon && media_exists($cat->icon);
                            $avatar = $avatarColors[$cat->id % count($avatarColors)];
                            $tenantDomain = $cat->tenant ? $cat->tenant->domain : 'Main Domain';
                        @endphp
                        <div class="cat-item category-sort-item" data-id="{{ $cat->id }}">
                            <div class="cat-item__select">
                                @if($cat->posts_count == 0)
                                    <input type="checkbox" class="bulk-check" value="{{ $cat->id }}"
                                        title="Pilih untuk dihapus" aria-label="Pilih {{ $cat->name }}">
                                @endif
                            </div>

                            <div class="cat-item__handle" title="Seret untuk mengubah urutan" aria-label="Seret untuk mengubah urutan">
                                <i class="fa-solid fa-grip-vertical"></i>
                            </div>

                            <div class="cat-item__icon"
                                @unless($hasIcon) style="background:{{ $avatar[0] }};color:{{ $avatar[1] }};" @endunless>
                                @if($hasIcon)
                                    <img src="{{ url($cat->icon) }}" alt="Ikon {{ $cat->name }}">
                                @else
                                    {{ mb_strtoupper(mb_substr($cat->name, 0, 1)) }}
                                @endif
                            </div>

                            <div class="cat-item__body">
                                <h6 class="cat-item__name" title="{{ $cat->name }}">{{ $cat->name }}</h6>
                                <div class="cat-item__meta">
                                    <span><i class="fa-regular fa-file-lines"></i>{{ $cat->posts_count }} data</span>
                                    @if($showTenant)
                                        <span title="Domain Tenant Pemilik"><i class="fa fa-globe"></i>{{ $tenantDomain }}</span>
                                    @endif
                                    @if($cat->description)
                                        <span class="cat-item__desc" title="{{ $cat->description }}">{{ $cat->description }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="cat-item__side">
                                <span class="cat-order" title="Urutan">#<span class="sort-val">{{ $cat->sort ?? ($index + 1) }}</span></span>
                                <span class="cat-pill cat-pill--{{ $cat->status == 'publish' ? 'publish' : 'draft' }}">{{ ucfirst($cat->status) }}</span>
                                <div class="cat-actions">
                                    @if($cat->status == 'publish' && $cat->posts_count > 0)
                                        @php
                                            $catUrl = (config('modules.multisite_enabled') && is_main_domain() && $cat->tenant)
                                                ? 'https://' . $cat->tenant->domain . '/' . $cat->url
                                                : url($cat->url);
                                        @endphp
                                        <a target="_blank" href="{{ $catUrl }}" class="cat-action cat-action--view" title="Lihat di website"><i class="fa fa-globe"></i></a>
                                    @endif
                                    <button type="button" class="cat-action cat-action--edit" title="Edit"
                                        onclick="openEditModalFrom(this)"
                                        data-id="{{ $cat->id }}"
                                        data-name="{{ $cat->name }}"
                                        data-description="{{ $cat->description }}"
                                        data-sort="{{ (int) $cat->sort }}"
                                        data-status="{{ $cat->status }}"
                                        data-icon="{{ $hasIcon ? url($cat->icon) : '' }}"
                                        data-tenant="{{ $tenantDomain }}"><i class="fa fa-pen"></i></button>
                                    @if($cat->posts_count == 0)
                                        <button type="button" class="cat-action cat-action--delete" title="Hapus"
                                            onclick="deleteAlert('{{ route(get_post_type() . '.category.destroy', $cat->id) }}')"><i class="fa fa-trash"></i></button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if($categories->count() == 0)
                        <div class="cat-empty">
                            <i class="fa fa-folder-open"></i>
                            <h6>Belum ada kategori</h6>
                            <p class="mb-0">Tambahkan kategori baru dengan tombol <b>Tambah Kategori</b>.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        var listRoute = '{{ route(get_post_type() . ".category") }}';
        var storeRoute = '{{ route(get_post_type() . ".category.store") }}';
        var updateRouteTemplate = '{{ route(get_post_type() . ".category.update", ":id") }}';
        var reorderRoute = '{{ route(get_post_type() . ".category.reorder") }}';
        var bulkDeleteRoute = '{{ route(get_post_type() . ".category.bulk-delete") }}';

        // ========== Bulk Delete Logic ==========
        (function () {
            document.addEventListener('DOMContentLoaded', function () {
                const listContainer = document.getElementById('sortable-category-list');
                const selectAll = document.getElementById('selectAllEmpty');
                const bulkActions = document.getElementById('bulkActions');
                const btnBulkDelete = document.getElementById('btnBulkDelete');
                const selectedCount = document.getElementById('selectedCount');

                /* Checkbox dibaca ulang setiap kali, karena daftar bisa dimuat ulang via AJAX */
                function getBulkChecks() {
                    return document.querySelectorAll('.bulk-check');
                }

                function updateBulkState() {
                    const bulkChecks = getBulkChecks();
                    const total = document.querySelectorAll('.bulk-check:checked').length;

                    /* Tampilkan toolbar & kolom checkbox hanya jika ada kategori yang bisa dihapus */
                    if (bulkActions) {
                        bulkActions.style.display = bulkChecks.length > 0 ? 'flex' : 'none';
                    }
                    if (listContainer) {
                        listContainer.classList.toggle('cat-list--selectable', bulkChecks.length > 0);
                    }
                    if (selectedCount) selectedCount.textContent = total;
                    if (btnBulkDelete) btnBulkDelete.disabled = total === 0;

                    /* Sync select-all state */
                    if (selectAll) {
                        selectAll.checked = bulkChecks.length > 0 && total === bulkChecks.length;
                        selectAll.indeterminate = total > 0 && total < bulkChecks.length;
                    }
                }
                window.updateCategoryBulkState = updateBulkState;

                if (listContainer) {
                    listContainer.addEventListener('change', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('bulk-check')) {
                            updateBulkState();
                        }
                    });
                }

                if (selectAll) {
                    selectAll.addEventListener('change', function () {
                        getBulkChecks().forEach(function (cb) {
                            cb.checked = selectAll.checked;
                        });
                        updateBulkState();
                    });
                }

                updateBulkState();

                if (btnBulkDelete) {
                    btnBulkDelete.addEventListener('click', function () {
                        const checked = document.querySelectorAll('.bulk-check:checked');
                        const ids = Array.from(checked).map(function (cb) { return cb.value; });

                        if (ids.length === 0) return;

                        swal({
                            title: 'Hapus ' + ids.length + ' Kategori?',
                            text: 'Kategori yang dipilih (dengan 0 data terkait) akan dihapus permanen.',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Hapus Semua!',
                            cancelButtonText: 'Batalkan',
                            closeOnConfirm: false,
                            closeOnCancel: true
                        }, function (isConfirm) {
                            if (isConfirm) {
                                $.ajax({
                                    url: bulkDeleteRoute,
                                    type: 'POST',
                                    data: {
                                        _token: '{{ csrf_token() }}',
                                        ids: ids
                                    },
                                    success: function (res) {
                                        swal('Berhasil!', res.message, 'success');
                                        setTimeout(function () {
                                            location.reload();
                                        }, 800);
                                    },
                                    error: function (xhr) {
                                        var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan.';
                                        swal('Gagal!', msg, 'error');
                                    }
                                });
                            }
                        });
                    });
                }
            });
        })();

        /* Bersihkan pilihan ikon & pesan error, karena modal dipakai ulang tanpa reload halaman */
        function resetCategoryForm() {
            var $form = $('#categoryForm');
            $form.find('.is-invalid').removeClass('is-invalid');
            $form.find('.category-ajax-error').remove();

            var $clear = $form.find('.btn-clear-gmedia');
            if ($clear.length) {
                $clear.trigger('click');
            } else {
                $form.find('input.gmedia-hidden').remove();
                $form.find('input[type="file"][name="icon"]').val('').removeAttr('disabled');
            }
            /* Penanda "ikon dihapus" dari tombol hapus global (mengirim icon kosong = NULL) */
            $form.find('input.removed-media-hidden').remove();
        }

        function showCategoryErrors(errors) {
            var $form = $('#categoryForm');
            $.each(errors || {}, function (field, messages) {
                var $input = $form.find('[name="' + field + '"]').first();
                var $group = $input.closest('.form-group');
                if (!$group.length) return;
                $input.not('[type="radio"], [type="file"]').addClass('is-invalid');
                $('<div class="invalid-feedback d-block category-ajax-error"></div>')
                    .text(Array.isArray(messages) ? messages[0] : messages)
                    .appendTo($group);
            });
        }

        /* Muat ulang daftar kategori & pilihan urutan dari server tanpa reload halaman */
        function refreshCategoryList() {
            return $.get(listRoute).done(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newList = doc.getElementById('sortable-category-list');
                var newSort = doc.getElementById('cat_sort');
                if (newList) {
                    $('#sortable-category-list').html(newList.innerHTML);
                }
                if (newSort) {
                    $('#cat_sort').html(newSort.innerHTML);
                }
                var newCount = doc.getElementById('categoryCount');
                if (newCount) {
                    $('#categoryCount').text(newCount.textContent);
                }
                if (typeof window.updateCategoryBulkState === 'function') {
                    window.updateCategoryBulkState();
                }
                $('#sortable-category-list [data-toggle="tooltip"]').tooltip();
            }).fail(function () {
                location.reload();
            });
        }

        $(function () {
            $('#categoryForm').on('submit', function (e) {
                e.preventDefault();
                var form = this;
                var $form = $(form);
                var $btn = $form.find('button[type="submit"]');
                if ($btn.prop('disabled')) return;

                $form.find('.is-invalid').removeClass('is-invalid');
                $form.find('.category-ajax-error').remove();

                var btnHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' }
                }).done(function (res) {
                    $('#categoryModal').modal('hide');
                    resetCategoryForm();
                    if (typeof notif === 'function') {
                        notif((res && res.message) || 'Kategori berhasil disimpan', 'success');
                    }
                    refreshCategoryList();
                }).fail(function (xhr) {
                    var json = xhr.responseJSON || {};
                    var message = 'Gagal menyimpan kategori.';
                    if (xhr.status === 419) {
                        message = 'Sesi telah berakhir, silakan muat ulang halaman.';
                    } else if (xhr.status === 422 && json.errors) {
                        showCategoryErrors(json.errors);
                        var firstKey = Object.keys(json.errors)[0];
                        message = firstKey ? json.errors[firstKey][0] : (json.message || message);
                    } else if (json.message) {
                        message = json.message;
                    }
                    if (typeof notif === 'function') {
                        notif(message, 'danger');
                    }
                }).always(function () {
                    $btn.prop('disabled', false).html(btnHtml);
                });
            });
        });

        function openCreateModal() {
            resetCategoryForm();
            $('#categoryModalTitle').html('<i class="fa fa-plus-circle text-primary"></i> Tambah Kategori');
            $('#categoryForm').attr('action', storeRoute);
            $('#categoryMethod').val('POST');

            $('#cat_name').val('');
            $('#cat_description').val('');
            $('#cat_sort').val('0');
            $('#statusPublish').prop('checked', true);

            $('#iconPreviewContainer').hide();
            $('#cat_icon_preview').attr('src', '');

            $('#categoryModal').modal('show');
        }

        function openEditModal(id, name, description, sort, status, iconUrl, tenantDomain) {
            resetCategoryForm();
            let titleHtml = '<i class="fa fa-edit text-warning"></i> Edit Kategori';
            @if(is_main_domain() && config('modules.multisite_enabled'))
                if (tenantDomain) {
                    titleHtml += ' <span class="badge badge-light border text-dark ml-2" style="font-size: 0.75rem; font-weight: normal;"><i class="fa fa-globe text-primary"></i> ' + $('<div>').text(tenantDomain).html() + '</span>';
                }
            @endif
            $('#categoryModalTitle').html(titleHtml);
            $('#categoryForm').attr('action', updateRouteTemplate.replace(':id', id));
            $('#categoryMethod').val('PUT');

            $('#cat_name').val(name);
            $('#cat_description').val(description);
            $('#cat_sort').val(sort || '0');

            if (status === 'publish') {
                $('#statusPublish').prop('checked', true);
            } else {
                $('#statusDraft').prop('checked', true);
            }

            if (iconUrl) {
                /* data-src ikut diisi: middleware panel menjadikan <img> ini lazyload */
                $('#cat_icon_preview').attr({ 'src': iconUrl, 'data-src': iconUrl });
                /* removeAttr: tombol hapus global menyembunyikan dengan display:none !important */
                $('#iconPreviewContainer').removeAttr('style').show();
            } else {
                $('#iconPreviewContainer').hide();
                $('#cat_icon_preview').attr('src', '');
            }

            $('#categoryModal').modal('show');
        }

        /* Tombol edit menyimpan datanya di atribut data-* (aman untuk tanda kutip & baris baru) */
        function openEditModalFrom(btn) {
            var d = btn.dataset;
            openEditModal(d.id, d.name || '', d.description || '', parseInt(d.sort, 10) || 0, d.status, d.icon || '', d.tenant || '');
        }

        /* Muat SortableJS sekali saja (dukung mouse & layar sentuh) */
        function loadCategorySortable(callback) {
            if (window.Sortable) {
                callback();
                return;
            }
            var src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js';
            var script = document.querySelector('script[src="' + src + '"]');
            if (!script) {
                script = document.createElement('script');
                script.src = src;
                document.head.appendChild(script);
            }
            script.addEventListener('load', callback);
        }

        /* Drag & drop urutan kategori */
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('sortable-category-list');
            if (!container) return;

            loadCategorySortable(function () {
                if (container._categorySortable || !window.Sortable) return;
                container._categorySortable = new Sortable(container, {
                    handle: '.cat-item__handle',
                    draggable: '.category-sort-item',
                    animation: 180,
                    forceFallback: true,
                    fallbackOnBody: true,
                    ghostClass: 'cat-item--ghost',
                    fallbackClass: 'cat-item--drag',
                    onEnd: function (evt) {
                        if (evt.oldIndex !== evt.newIndex) {
                            updateCategoryOrder();
                        }
                    }
                });
            });

            function updateCategoryOrder() {
                const items = container.querySelectorAll('.category-sort-item');
                const order = [];

                items.forEach((item, idx) => {
                    order.push(item.getAttribute('data-id'));
                    const sortValSpan = item.querySelector('.sort-val');
                    if (sortValSpan) sortValSpan.innerText = (idx + 1);
                });

                $.ajax({
                    url: reorderRoute,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        order: order
                    },
                    success: function (res) {
                        if (typeof notif === 'function') {
                            notif('Urutan kategori berhasil diperbarui!', 'success');
                        }
                    },
                    error: function () {
                        if (typeof notif === 'function') {
                            notif('Gagal memperbarui urutan kategori.', 'danger');
                        }
                    }
                });
            }
        });
    </script>
    @include('cms::backend.layout.js')
@endsection