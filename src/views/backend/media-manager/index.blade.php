@extends('cms::backend.layout.app', ['title' => 'Foto dan Berkas'])

@section('content')
    <style>
        /* Styling Media Manager */
        .mm-header-title {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            letter-spacing: -0.5px;
        }

        .mm-card-stats {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 14px 18px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            height: 100%;
            min-height: 86px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .mm-card-stats:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .mm-stat-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .mm-filter-pill {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #475569;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            text-decoration: none !important;
            margin-right: 6px;
            margin-bottom: 6px;
        }

        .mm-filter-pill:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #94a3b8;
        }

        .mm-filter-pill.active {
            background: #0284c7;
            color: #fff;
            border-color: #0284c7;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35);
        }

        .mm-filter-pill .badge {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 20px;
            background: rgba(0, 0, 0, 0.08);
            color: inherit;
        }

        .mm-filter-pill.active .badge {
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
        }

        /* Grid Items */
        .mm-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
        }

        @media (max-width: 576px) {
            .mm-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
        }

        .mm-item-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s, border-color .2s;
            position: relative;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
        }

        .mm-item-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            border-color: #93c5fd;
        }

        .mm-thumb-wrap {
            height: 140px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .mm-thumb-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .mm-item-card:hover .mm-thumb-img {
            transform: scale(1.06);
        }

        .mm-badge-ext {
            position: absolute;
            top: 8px;
            left: 8px;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 7px;
            border-radius: 6px;
            background: rgba(15, 23, 42, 0.75);
            color: #fff;
            backdrop-filter: blur(4px);
            z-index: 2;
            letter-spacing: 0.5px;
        }

        .mm-badge-size {
            position: absolute;
            top: 8px;
            right: 8px;
            font-size: 10px;
            font-weight: 600;
            padding: 3px 7px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.9);
            color: #334155;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            z-index: 2;
        }

        .mm-overlay-actions {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 140px;
            background: rgba(15, 23, 42, 0.65);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            opacity: 0;
            transition: opacity 0.2s ease-in-out;
            z-index: 3;
            backdrop-filter: blur(2px);
        }

        .mm-item-card:focus-within .mm-overlay-actions {
            opacity: 1;
        }

        .mm-pilih {
            position: absolute;
            left: 8px;
            bottom: calc(100% - 134px);
            z-index: 4;
            margin: 0;
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: rgba(255, 255, 255, .95);
            box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: opacity .15s;
        }

        .mm-pilih input {
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .mm-item-card:hover .mm-pilih,
        .mm-pilih:focus-within,
        .mm-item-card.terpilih .mm-pilih,
        .mm-ada-pilihan .mm-pilih {
            opacity: 1;
        }

        @media (hover: none) {
            .mm-pilih {
                opacity: 1;
            }
        }

        .mm-item-card.terpilih {
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, .35);
        }

        .mm-kolom,
        .mm-list-head {
            display: none;
        }

        .mm-disk {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }

        .mm-disk-judul {
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            padding: 8px 16px;
            min-height: 46px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px 8px;
            border-bottom: 1px solid #eef2f7;
        }

        .mm-disk-isi {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1px;
            background: #eef2f7;
        }

        .mm-disk-item[aria-pressed="true"],
        .mm-disk-item[aria-pressed="true"]:hover {
            background: #e0f2fe;
            box-shadow: inset 0 0 0 2px #0284c7;
        }

        .mm-disk-item {
            display: block;
            width: 100%;
            border: 0;
            text-align: left;
            background: #fff;
            padding: 12px 16px;
            font-size: 12px;
            color: #64748b;
            transition: background .15s;
        }

        .mm-disk-item:hover {
            background: #f0f9ff;
        }

        .mm-disk-item b {
            font-size: 14px;
            color: #0f172a;
        }

        .mm-disk-item .progress {
            height: 6px;
            border-radius: 6px;
            margin: 8px 0 6px;
        }

        /* Pilihan tampilan kotak / daftar */
        .mm-tampilan {
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
        }

        .mm-tampilan button {
            border: 0;
            background: #fff;
            color: #475569;
            font-size: 12px;
            padding: 5px 11px;
            line-height: 20px;
        }

        .mm-tampilan button + button {
            border-left: 1px solid #cbd5e1;
        }

        .mm-tampilan button:hover {
            background: #f1f5f9;
        }

        .mm-tampilan button[aria-pressed="true"] {
            background: #0284c7;
            color: #fff;
        }

        /* Bilah berkas terpilih */
        #mm-bilah-pilih {
            position: sticky;
            top: 60px;
            z-index: 20;
            display: none;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            background: #0f172a;
            color: #fff;
            border-radius: 10px;
            padding: 8px 14px;
            margin-bottom: 12px;
            font-size: 13px;
        }

        /* Tampilan daftar */
        .mm-daftar .mm-list-head,
        .mm-daftar .mm-item-card {
            display: grid;
            grid-template-columns: 24px 48px minmax(0, 1fr) 64px 84px 130px 136px 152px;
            align-items: center;
            column-gap: 12px;
            padding: 8px 14px;
        }

        .mm-daftar .mm-list-head {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-bottom: 0;
            border-radius: 12px 12px 0 0;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }

        .mm-list-head button {
            border: 0;
            background: none;
            padding: 2px 0;
            font: inherit;
            color: inherit;
            text-align: left;
        }

        .mm-list-head button:hover,
        .mm-list-head button.aktif {
            color: #0284c7;
        }

        .mm-daftar .mm-grid {
            display: block;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 0 0 12px 12px;
            overflow: hidden;
        }

        .mm-daftar .mm-item-card {
            border: 0;
            border-radius: 0;
            box-shadow: none;
            transition: background .15s;
        }

        .mm-daftar .mm-item-card + .mm-item-card {
            border-top: 1px solid #eef2f7;
        }

        .mm-daftar .mm-item-card:hover {
            transform: none;
            background: #f0f9ff;
        }

        .mm-daftar .mm-item-card.terpilih {
            background: #e0f2fe;
        }

        .mm-daftar .mm-pilih {
            position: static;
            opacity: 1;
            box-shadow: none;
            background: none;
        }

        .mm-daftar .mm-thumb-wrap {
            width: 48px;
            height: 48px;
            border-radius: 8px;
        }

        .mm-daftar .mm-thumb-wrap .fa {
            font-size: 24px !important;
        }

        .mm-daftar .mm-badge-ext,
        .mm-daftar .mm-badge-size,
        .mm-daftar .mm-hanya-kotak {
            display: none !important;
        }

        .mm-daftar .mm-info-wrap {
            padding: 0;
            background: none;
            min-width: 0;
            justify-content: center;
        }

        .mm-daftar .mm-file-name {
            font-size: 13px;
            margin: 0;
        }

        .mm-daftar .mm-file-meta {
            justify-content: flex-start;
            line-height: 1.5;
        }

        .mm-daftar .mm-file-meta:empty {
            display: none;
        }

        .mm-daftar .mm-kolom {
            display: block;
            font-size: 12px;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .mm-daftar .mm-overlay-actions {
            position: static;
            height: auto;
            opacity: 1;
            transition: none;
            background: none;
            backdrop-filter: none;
            justify-content: flex-end;
        }

        .mm-daftar .mm-action-btn {
            background: #fff;
            color: #475569;
            border-color: #cbd5e1;
        }

        .mm-daftar .mm-action-btn:hover {
            background: #0284c7;
            border-color: #0284c7;
            color: #fff;
            transform: none;
        }

        .mm-daftar .mm-action-btn.btn-edit:hover {
            background: #f59e0b;
            border-color: #f59e0b;
        }

        .mm-daftar .mm-action-btn.btn-delete:hover {
            background: #ef4444;
            border-color: #ef4444;
        }

        @media (max-width: 1199px) {
            .mm-daftar .mm-list-head,
            .mm-daftar .mm-item-card {
                grid-template-columns: 24px 48px minmax(0, 1fr) 54px 78px 130px 146px;
            }

            .mm-daftar .mm-k-oleh {
                display: none;
            }
        }

        /* Ponsel: keterangan pindah ke bawah nama, tombol di baris berikutnya */
        @media (max-width: 767px) {
            .mm-daftar .mm-list-head {
                grid-template-columns: 24px auto auto auto;
                justify-content: start;
                column-gap: 14px;
                padding: 8px 10px;
            }

            .mm-daftar .mm-list-head span {
                display: none;
            }

            .mm-daftar .mm-item-card {
                grid-template-columns: 24px 48px auto auto minmax(0, 1fr);
                column-gap: 10px;
                row-gap: 2px;
                padding: 10px;
            }

            .mm-daftar .mm-pilih,
            .mm-daftar .mm-thumb-wrap {
                grid-row: 1 / span 3;
                align-self: start;
            }

            .mm-daftar .mm-info-wrap,
            .mm-daftar .mm-overlay-actions {
                grid-column: 3 / -1;
            }

            .mm-daftar .mm-kolom {
                font-size: 11px;
            }

            .mm-daftar .mm-overlay-actions {
                justify-content: flex-start;
                margin-top: 4px;
            }
        }

        .mm-item-card:hover .mm-overlay-actions {
            opacity: 1;
        }

        .mm-action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #fff;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none !important;
        }

        .mm-action-btn:hover {
            background: #fff;
            color: #0f172a;
            transform: scale(1.1);
        }

        .mm-action-btn.btn-edit:hover {
            background: #f59e0b;
            color: #fff;
            border-color: #f59e0b;
        }

        .mm-action-btn.btn-delete:hover {
            background: #ef4444;
            color: #fff;
            border-color: #ef4444;
        }

        .mm-info-wrap {
            padding: 10px 12px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #fff;
        }

        .mm-file-name {
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 4px;
        }

        .mm-file-meta {
            font-size: 11px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Highlight Animasi Saat Gambar Berhasil Di-edit */
        @keyframes mmCardHighlight {
            0% {
                box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.95);
                transform: scale(1.03);
            }

            50% {
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0.4);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
                transform: scale(1);
            }
        }

        .mm-card-updated {
            animation: mmCardHighlight 2s ease-out;
            z-index: 5;
        }

        /* Antrean upload */
        .mm-upload-panel {
            background: #fff;
            border: 1px solid #bae6fd;
            border-left: 4px solid #0284c7;
            border-radius: 8px;
            padding: 12px 16px;
        }

        .mm-upload-list {
            max-height: 320px;
            overflow-y: auto;
            margin-top: 6px;
        }

        .mm-upload-row {
            padding: 8px 0;
            border-top: 1px solid #f1f5f9;
            font-size: 12px;
        }

        .mm-upload-row .mm-up-line {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 2px 12px;
        }

        .mm-upload-row .mm-up-name {
            flex: 1 1 180px;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 600;
            color: #0f172a;
        }

        .mm-upload-row .progress {
            height: 4px;
            margin-top: 5px;
        }

        /* Upload Zone */
        .mm-dropzone {
            border: 2px dashed #38bdf8;
            border-radius: 14px;
            background: #f0f9ff;
            padding: 35px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .mm-dropzone:hover,
        .mm-dropzone.dragover {
            border-color: #0284c7;
            background: #e0f2fe;
            transform: scale(1.005);
        }

        /* Kartu ringkasan di ponsel: ikon lebih kecil supaya judulnya tidak keluar dari kartu */
        @media (max-width: 480px) {
            .mm-card-stats { padding: 12px 10px; gap: 10px; }
            .mm-card-stats .mm-stat-icon { width: 28px; height: 28px; min-width: 28px; font-size: 13px; }
        }

        /* Usage Alert Items */
        .usage-item-card {
            border-left: 4px solid #ef4444;
            background: #fef2f2;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 8px;
            font-size: 13px;
        }
    </style>

    <div class="row">
        <!-- Header -->
        <div class="col-12 mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
                <div>
                    <h3 class="mm-header-title mb-1">
                        <i class="fa fa-picture-o text-primary mr-2"></i> Foto dan Berkas
                    </h3>
                    <p class="text-muted mb-0" style="font-size: 13px;">
                        Kelola seluruh media gambar, dokumen, dan berkas dengan tampilan kotak atau daftar, pengelompokan ekstensi,
                        pengurutan, serta editor gambar interaktif.
                    </p>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="reloadMediaGrid()">
                        <i class="fa fa-refresh mr-1"></i> Refresh
                    </button>
                    <label for="mm-file-input" class="btn btn-primary btn-sm mb-0 pointer" style="cursor: pointer;">
                        <i class="fa fa-cloud-upload mr-1"></i> Upload File
                    </label>
                    <input type="file" id="mm-file-input" multiple
                        accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.tar,.gz,.txt,.csv"
                        style="position: absolute; left: -9999px; opacity: 0; width: 1px; height: 1px;">
                </div>
            </div>
        </div>

        <!-- Antrean upload: progres dan ukuran tiap file -->
        <div class="col-12 mb-3" id="mm-upload-progress" style="display: none;">
            <div class="mm-upload-panel shadow-sm">
                <div class="d-flex align-items-center justify-content-between" style="gap: 10px;">
                    <strong id="mm-upload-title" style="font-size: 13px;" aria-live="polite">Menyiapkan file...</strong>
                    <span class="d-flex align-items-center" style="gap: 10px;">
                        <span id="mm-upload-progress-percent" class="font-weight-bold text-primary"
                            style="font-size: 12px;">0%</span>
                        <button type="button" class="close" id="mm-upload-close" aria-label="Tutup daftar upload"
                            style="display: none; font-size: 20px;">&times;</button>
                    </span>
                </div>
                <div class="text-muted" id="mm-upload-summary" style="font-size: 12px;"></div>
                <div class="text-danger" id="mm-upload-warning" style="font-size: 12px; display: none;" role="alert"></div>
                <div id="mm-upload-actions" class="mt-2" style="display: none;">
                    <button type="button" class="btn btn-primary btn-sm" id="mm-upload-start">
                        <i class="fa fa-cloud-upload mr-1"></i> <span>Upload Sekarang</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm ml-1" id="mm-upload-cancel">Batal</button>
                </div>
                <div class="progress mt-2" id="mm-upload-total-bar" style="height: 6px; border-radius: 4px; display: none;">
                    <div id="mm-upload-progress-bar" class="progress-bar bg-primary" role="progressbar"
                        aria-label="Progres semua file" aria-valuemin="0" aria-valuemax="100" style="width: 0%;"></div>
                </div>
                <div id="mm-upload-list" class="mm-upload-list"></div>
            </div>
        </div>

        <!-- Statistik Bar -->
        <div class="col-12 mb-3">
            <div class="row align-items-stretch" style="margin-left: -6px; margin-right: -6px;">
                <!-- Card 1: Total Media -->
                <div class="col-md-3 col-6 mb-2 px-1 d-flex">
                    <div class="mm-card-stats w-100">
                        <div class="mm-stat-icon" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fa fa-folder-open"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div class="text-muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">
                                Total Media</div>
                            <div style="font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.2;"
                                id="stat-total-files">
                                {{ number_format($totalFiles, 0, ',', '.') }}
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 10px; margin-top: 3px;"
                                title="Semua file terdaftar">
                                <i class="fa fa-files-o mr-1 text-primary"></i>Semua file library
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Ukuran Penyimpanan / Kuota Disk -->
                <div class="col-md-3 col-6 mb-2 px-1 d-flex">
                    <div class="mm-card-stats w-100">
                        <div class="mm-stat-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa fa-database"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div class="text-muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">
                                Ukuran Penyimpanan</div>
                            <div style="font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.2;"
                                id="stat-total-size">
                                {{ $totalSizeFormatted }}
                                @if(isset($diskInfo))
                                    @if($diskInfo['is_unmetered'])
                                        <span class="badge badge-light border text-muted ml-1"
                                            style="font-size: 10px; font-weight: 600;">Unmetered</span>
                                    @else
                                        <span style="font-size: 12px; font-weight: 600; color: #64748b;"> /
                                            {{ $diskInfo['limit_mb'] }} MB</span>
                                    @endif
                                @endif
                            </div>
                            <div id="stat-disk-wrap" style="{{ isset($diskInfo) && !$diskInfo['is_unmetered'] ? '' : 'display: none;' }}">
                                <div class="progress mt-1" style="height: 4px; border-radius: 2px;"
                                    title="{{ $diskInfo['percent_used'] ?? 0 }}% terpakai">
                                    <div id="stat-disk-progress"
                                        class="progress-bar {{ isset($diskInfo) && $diskInfo['percent_used'] >= 90 ? 'bg-danger' : (isset($diskInfo) && $diskInfo['percent_used'] >= 75 ? 'bg-warning' : 'bg-success') }}"
                                        role="progressbar" style="width: {{ $diskInfo['percent_used'] ?? 0 }}%;"></div>
                                </div>
                                <div id="stat-disk-remaining" class="text-truncate"
                                    style="font-size: 10px; color: {{ isset($diskInfo) && $diskInfo['percent_used'] >= 90 ? '#dc2626' : '#64748b' }}; margin-top: 2px; line-height: 1.2;"
                                    title="Sisa: {{ $diskInfo['remaining_formatted'] ?? '' }} ({{ $diskInfo['percent_used'] ?? 0 }}%)">
                                    Sisa: {{ $diskInfo['remaining_formatted'] ?? '' }} ({{ $diskInfo['percent_used'] ?? 0 }}%)
                                </div>
                            </div>
                            <div id="stat-disk-default-desc" class="text-muted text-truncate" style="font-size: 10px; margin-top: 3px; {{ isset($diskInfo) && !$diskInfo['is_unmetered'] ? 'display: none;' : '' }}"
                                title="Kapasitas ruang disk">
                                <i class="fa fa-hdd-o mr-1 text-warning"></i>Kapasitas penyimpanan
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Gambar Terunggah -->
                <div class="col-md-3 col-6 mb-2 px-1 d-flex">
                    <div class="mm-card-stats w-100">
                        <div class="mm-stat-icon" style="background: #dcfce7; color: #16a34a;">
                            <i class="fa fa-file-image-o"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div class="text-muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">
                                Gambar Terunggah</div>
                            @php
                                $imgCount = 0;
                                foreach (['webp', 'png', 'jpg', 'jpeg', 'gif', 'svg'] as $ie) {
                                    $imgCount += ($extensionsList[$ie] ?? 0);
                                }
                            @endphp
                            <div style="font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.2;">
                                {{ number_format($imgCount, 0, ',', '.') }}
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 10px; margin-top: 3px;"
                                title="Foto dan visual grafis">
                                <i class="fa fa-picture-o mr-1 text-success"></i>Visual & foto
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Format Ekstensi -->
                <div class="col-md-3 col-6 mb-2 px-1 d-flex">
                    <div class="mm-card-stats w-100">
                        <div class="mm-stat-icon" style="background: #f1f5f9; color: #475569;">
                            <i class="fa fa-tags"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div class="text-muted" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">
                                Format Ekstensi</div>
                            <div style="font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.2;">
                                {{ $extensionsList->count() }} Jenis
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 10px; margin-top: 3px;"
                                title="Kelompok tipe file terdeteksi">
                                <i class="fa fa-th-large mr-1 text-secondary"></i>Kategori ekstensi
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($disks !== null)
            <!-- Disk penyimpanan yang dipakai, hanya di website utama -->
            <div class="col-12 mb-3">
                <div class="mm-disk">
                    <div class="mm-disk-judul"><i class="fa fa-hdd-o text-primary mr-1"></i> Disk yang digunakan
                        <small class="text-muted">Klik disk untuk menyaring daftar media</small>
                        <button type="button" class="btn btn-sm btn-light border ml-auto" id="mm-disk-semua" style="display: none"><i class="fa fa-times mr-1"></i> Tampilkan semua disk</button>
                    </div>
                    <div class="mm-disk-isi" id="mm-disk-isi"></div>
                </div>
            </div>
        @endif

        <!-- Filter & Toolbar Area -->
        <div class="col-12 mb-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <!-- Baris 1: Filter Kategori & Ekstensi -->
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                            <span class="font-weight-bold text-dark" style="font-size: 13px;">
                                <i class="fa fa-filter text-info mr-1"></i> Kelompok Ekstensi File:
                            </span>
                        </div>

                        <!-- Kategori Pills -->
                        <div class="d-flex flex-wrap align-items-center">
                            <a href="javascript:void(0)" class="mm-filter-pill active" data-filter="all"
                                onclick="setCategoryFilter('all', this)">
                                <i class="fa fa-th-large"></i> Semua <span class="badge"
                                    id="badge-count-all">{{ $totalFiles }}</span>
                            </a>
                            <a href="javascript:void(0)" class="mm-filter-pill" data-filter="image"
                                onclick="setCategoryFilter('image', this)">
                                <i class="fa fa-file-image-o text-success"></i> Gambar
                            </a>
                            <a href="javascript:void(0)" class="mm-filter-pill" data-filter="document"
                                onclick="setCategoryFilter('document', this)">
                                <i class="fa fa-file-pdf-o text-danger"></i> Dokumen
                            </a>
                            <a href="javascript:void(0)" class="mm-filter-pill" data-filter="video"
                                onclick="setCategoryFilter('video', this)">
                                <i class="fa fa-file-video-o text-primary"></i> Video & Audio
                            </a>
                            <a href="javascript:void(0)" class="mm-filter-pill" data-filter="archive"
                                onclick="setCategoryFilter('archive', this)">
                                <i class="fa fa-file-archive-o text-warning"></i> Arsip
                            </a>
                        </div>

                        <!-- Ekstensi Spesifik Pills Container -->
                        <div id="dynamic-ext-pills" class="d-flex flex-wrap align-items-center mt-2 pt-2"
                            style="border-top: 1px dashed #e2e8f0;">
                            <span class="text-muted mr-2"
                                style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Format:</span>
                            @foreach($extensionsList->take(12) as $ext => $cnt)
                                <a href="javascript:void(0)" class="mm-filter-pill ext-pill py-1 px-2" style="font-size: 11px;"
                                    data-ext="{{ $ext }}" onclick="setExtensionFilter('{{ $ext }}', this)">
                                    .{{ strtoupper($ext) }} <span class="badge">{{ $cnt }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Filter Domain Tenant (Multisite Enabled di Main Domain) -->
                    @if(config('modules.multisite_enabled') && is_main_domain())
                        <div class="row align-items-center py-2 px-1 mb-2 mt-1"
                            style="border-top: 1px dashed #e2e8f0; background: #f8fafc; border-radius: 8px;">
                            <div class="col-md-auto mb-1 mb-md-0">
                                <label for="mm-tenant-select" class="font-weight-bold text-dark mb-0" style="font-size: 12px; white-space: nowrap;">
                                    <i class="fa fa-globe text-primary mr-1"></i> Domain Tenant:
                                </label>
                            </div>
                            <div class="col-md-5 col-lg-4 mb-1 mb-md-0">
                                <select id="mm-tenant-select" class="form-control form-control-sm border-primary"
                                    style="border-radius: 8px; font-weight: 500; height: 32px;" onchange="onTenantChange()">
                                    <option value="all" {{ (request('host') === 'all' || !request()->filled('host')) ? 'selected' : '' }}>
                                        🌐 Semua Domain / Tenant ({{ number_format($totalFiles, 0, ',', '.') }} file - {{ $totalSizeFormatted }})
                                    </option>
                                    <option value="main" {{ request('host') === 'main' ? 'selected' : '' }}>
                                        🏠 Domain Utama: {{ parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost() }} ({{ number_format($mainFileCount ?? 0, 0, ',', '.') }} file - {{ $mainSizeFormatted ?? '0 B' }})
                                    </option>
                                    @if(isset($tenants) && $tenants->isNotEmpty())
                                        <optgroup label="Tenant Terdaftar">
                                            @foreach($tenants as $t)
                                                @php
                                                    $st = $formattedTenantStats[$t->domain] ?? null;
                                                    $tc = $st['files'] ?? 0;
                                                    $tsFormatted = $st['size_formatted'] ?? '0 B';
                                                    $limit = (int) ($t->disk_space ?? 0);
                                                    $limitStr = $limit > 0 ? " / {$limit} MB" : "";
                                                @endphp
                                                <option value="{{ $t->domain }}" {{ request('host') === $t->domain ? 'selected' : '' }}>
                                                    {{ $t->domain }} - {{ $t->name }} ({{ number_format($tc, 0, ',', '.') }} file - {{ $tsFormatted }}{{ $limitStr }})
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if(isset($otherHosts) && $otherHosts->isNotEmpty())
                                        <optgroup label="Domain / Host Lainnya">
                                            @foreach($otherHosts as $oh)
                                                @php
                                                    $st = $formattedTenantStats[$oh] ?? null;
                                                    $oc = $st['files'] ?? 0;
                                                    $osFormatted = $st['size_formatted'] ?? '0 B';
                                                @endphp
                                                <option value="{{ $oh }}" {{ request('host') === $oh ? 'selected' : '' }}>
                                                    {{ $oh }} ({{ number_format($oc, 0, ',', '.') }} file - {{ $osFormatted }})
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-auto text-muted font-italic" style="font-size: 11px;">
                                <i class="fa fa-info-circle mr-1 text-info"></i> Menampilkan file pustaka media khusus domain terpilih.
                            </div>
                        </div>
                    @endif

                    <!-- Baris 2: Pencarian & Pengurutan (Waktu / Ukuran) -->
                    <div class="row align-items-center pt-2" style="border-top: 1px solid #f1f5f9;">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"
                                        style="border-radius: 8px 0 0 8px;">
                                        <i class="fa fa-search text-muted"></i>
                                    </span>
                                </div>
                                <input type="text" id="mm-search-input" class="form-control border-left-0"
                                    placeholder="Cari berdasarkan nama file..." style="border-radius: 0 8px 8px 0;">
                                <div class="input-group-append" id="mm-search-clear-wrap" style="display: none;">
                                    <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex justify-content-md-end align-items-center flex-wrap" style="gap: 10px;">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <label class="mb-0 text-muted" style="font-size: 12px; white-space: nowrap;">
                                    <i class="fa fa-sort mr-1"></i> Urutkan:
                                </label>
                                <select id="mm-sort-select" class="form-control form-control-sm"
                                    style="width: auto; border-radius: 8px;" onchange="onSortChange()">
                                    <option value="time_desc" selected>🕒 Waktu: Terbaru</option>
                                    <option value="time_asc">🕒 Waktu: Terlama</option>
                                    <option value="size_desc">⚖️ Ukuran: Terbesar</option>
                                    <option value="size_asc">⚖️ Ukuran: Terkecil</option>
                                    <option value="name_asc">🔤 Nama: A &rarr; Z</option>
                                    <option value="name_desc">🔤 Nama: Z &rarr; A</option>
                                </select>
                            </div>
                            <div class="mm-tampilan" role="group" aria-label="Tampilan media">
                                <button type="button" data-tampilan="kotak" aria-pressed="true" title="Tampilan kotak"><i class="fa fa-th-large"></i> Kotak</button>
                                <button type="button" data-tampilan="daftar" aria-pressed="false" title="Tampilan daftar rinci"><i class="fa fa-list"></i> Daftar</button>
                            </div>
                            <div class="text-muted" style="font-size: 12px;" id="mm-info-count">
                                Menampilkan <b id="mm-showing-count">0</b> file <span id="mm-showing-size" class="text-muted ml-1"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Media Grid Container -->
        <div class="col-12">
            <div id="mm-loading-state" class="text-center py-5">
                <i class="fa fa-spinner fa-spin fa-3x text-primary"></i>
                <p class="mt-2 text-muted" style="font-size: 14px;">Memuat pustaka media...</p>
            </div>

            <div id="mm-empty-state" class="text-center py-5 bg-white rounded shadow-sm border" style="display: none;">
                <i class="fa fa-folder-open-o fa-4x text-muted mb-3" style="opacity: 0.5;"></i>
                <h5 class="text-dark font-weight-bold">Tidak ada file yang ditemukan</h5>
                <p class="text-muted" style="font-size: 13px;">Coba ubah kata kunci pencarian atau bersihkan filter
                    ekstensi.</p>
                <div class="d-inline-flex align-items-center">
                    <button class="btn btn-sm btn-outline-primary mr-2" onclick="resetAllFilters()">Reset Filter</button>
                    <label for="mm-file-input" class="btn btn-sm btn-primary mb-0 pointer">
                        <i class="fa fa-cloud-upload mr-1"></i> Upload File dari Perangkat
                    </label>
                </div>
            </div>

            <div id="mm-bilah-pilih" role="status">
                <span><i class="fa fa-check-square-o mr-1"></i> <b id="mm-jumlah-pilih">0</b> berkas dipilih</span>
                <button type="button" class="btn btn-sm btn-danger ml-auto" id="mm-hapus-pilih"><i class="fa fa-trash mr-1"></i> Hapus</button>
                <button type="button" class="btn btn-sm btn-outline-light" id="mm-batal-pilih">Batal</button>
            </div>
            <div id="mm-daftar-media" style="display: none;">
                <div class="mm-list-head">
                    <input type="checkbox" id="mm-pilih-semua" title="Pilih semua yang tampil" aria-label="Pilih semua yang tampil">
                    <span></span>
                    <button type="button" data-urut="name">Nama <i class="fa"></i></button>
                    <span>Jenis</span>
                    <button type="button" data-urut="size">Ukuran <i class="fa"></i></button>
                    <span class="mm-k-oleh">Pengunggah</span>
                    <button type="button" data-urut="time">Tanggal <i class="fa"></i></button>
                    <span class="text-right">Aksi</span>
                </div>
                <div id="mm-grid-container" class="mm-grid">
                    <!-- Kartu diisi lewat JavaScript, bentuknya mengikuti tampilan yang dipilih -->
                </div>
            </div>

            <!-- Tombol Muat Lebih Banyak / Paginasi -->
            <div class="text-center mt-4 mb-5" id="mm-pagination-wrap" style="display: none;">
                <button type="button" class="btn btn-outline-primary px-4 py-2" id="btn-load-more"
                    onclick="loadMoreMedia()">
                    <i class="fa fa-arrow-down mr-1"></i> Muat Lebih Banyak
                </button>
            </div>
        </div>
    </div>

    <!-- ==================================================== -->
    <!-- MODAL: PERINGATAN VALIDASI HAPUS (JIKA TERPAKAI) -->
    <!-- ==================================================== -->
    <div class="modal fade" id="modalUsageWarning" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content"
                style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25);">
                <div class="modal-header bg-danger text-white py-3 px-4">
                    <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                        <i class="fa fa-exclamation-triangle mr-2"></i> File Tidak Dapat Dihapus!
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-dark mb-3" style="font-size: 14px;">
                        File <b id="usage-file-name" class="text-danger"></b> tidak boleh dihapus karena saat ini masih
                        aktif digunakan pada:
                    </p>

                    <!-- Daftar Referensi Posts -->
                    <div id="usage-posts-section" style="display: none;" class="mb-3">
                        <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13px;">
                            <i class="fa fa-newspaper-o text-primary mr-1"></i> Tabel Posts (<span
                                id="usage-posts-count">0</span>):
                        </h6>
                        <div id="usage-posts-list" style="max-height: 160px; overflow-y: auto;">
                            <!-- List Item Posts -->
                        </div>
                    </div>

                    <!-- Daftar Referensi Options -->
                    <div id="usage-options-section" style="display: none;">
                        <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13px;">
                            <i class="fa fa-cogs text-warning mr-1"></i> Tabel Options / Pengaturan (<span
                                id="usage-options-count">0</span>):
                        </h6>
                        <div id="usage-options-list" style="max-height: 120px; overflow-y: auto;">
                            <!-- List Item Options -->
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 mt-3 mb-0" style="font-size: 12px; border-radius: 8px;">
                        <i class="fa fa-info-circle mr-1"></i> Silakan hapus atau ganti file tersebut dari post atau
                        pengaturan terkait terlebih dahulu jika tetap ingin menghapusnya.
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================================================== -->
    <!-- OVERLAY DRAG & DROP FILE LANGSUNG KE HALAMAN -->
    <!-- ==================================================== -->
    <div id="mm-drag-drop-overlay"
        style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); z-index: 99999; backdrop-filter: blur(4px);">
        <div class="d-flex align-items-center justify-content-center h-100">
            <div
                style="border: 3px dashed #38bdf8; border-radius: 20px; padding: 50px 70px; text-align: center; color: #fff; background: rgba(15, 23, 42, 0.7); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);">
                <i class="fa fa-cloud-upload text-info fa-5x mb-3"></i>
                <h3 class="font-weight-bold mb-2">Lepaskan File di Sini</h3>
                <p style="font-size: 14px; color: #cbd5e1; margin: 0;">File masuk ke antrean dulu, lalu tekan Upload
                    Sekarang untuk mengirimnya</p>
            </div>
        </div>
    </div>

    @push('scripts')
        @include('cms::backend.layout.media_preview')
        <style>
            #modalImageEditor .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 24px 60px -12px rgba(15, 23, 42, .4); max-height: calc(100vh - 56px); }
            @media (max-width: 767px) { #modalImageEditor .modal-dialog { margin: 8px; } #modalImageEditor .modal-content { max-height: calc(100vh - 16px); } }
        </style>
        <div class="modal fade" id="modalImageEditor" tabindex="-1" role="dialog" aria-label="Edit gambar">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content">
                    @include('cms::backend.layout.image_editor')
                </div>
            </div>
        </div>
        <script>
            // State Media Manager
            var currentCategory = 'all';
            var currentExtension = 'all';
            var currentSearch = '';
            var currentSort = 'time_desc';
            var currentDisk = 'all';
            var currentHost = @json((string) request('host', 'all'));
            var currentPage = 1;
            var lastPage = 1;
            var isLoading = false;
            var tenantDiskLimit = @json($diskInfo ?? null);

            /* Disk penyimpanan yang dipakai; mengikuti pilihan domain */
            function mmTampilkanDisk(disks) {
                if (!disks) return;
                $('#mm-disk-semua').toggle(currentDisk !== 'all');
                $('#mm-disk-isi').html(disks.map(d => `
                    <button type="button" class="mm-disk-item" data-disk="${escapeHtml(d.name)}" aria-pressed="${currentDisk === d.name}" title="Tampilkan media di disk ini saja">
                        <div class="d-flex align-items-center flex-wrap">
                            <i class="fa ${d.local ? 'fa-server text-warning' : 'fa-cloud text-info'} fa-lg mr-2"></i>
                            <b>${escapeHtml(d.label)}</b><span class="ml-1">(${escapeHtml(d.name)})</span>
                            ${d.default ? '<span class="badge badge-success ml-2" title="Berkas yang diunggah sekarang disimpan di disk ini">Tujuan unggahan baru</span>' : ''}
                            <b class="ml-auto">${escapeHtml(d.size)}</b>
                        </div>
                        <div class="progress"><div class="progress-bar ${d.local ? 'bg-warning' : 'bg-info'}" style="width:${Number(d.percent)}%"></div></div>
                        <div class="d-flex justify-content-between flex-wrap"><span>${Number(d.files).toLocaleString('id-ID')} berkas · ${Number(d.percent).toLocaleString('id-ID')}% dari total ukuran media</span>${d.free ? `<span>Sisa hardisk server ${escapeHtml(d.free)}</span>` : ''}</div>
                    </button>`).join('') || '<div class="mm-disk-item">Belum ada berkas.</div>');
            }

            function formatFileSize(bytes) {
                if (!bytes || bytes <= 0) return '0 B';
                let k = 1024;
                let sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
                let i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            function updateDiskStatsUI(diskInfo, totalSizeFormatted, totalFiles) {
                if (totalFiles !== undefined && totalFiles !== null) {
                    $('#stat-total-files').text(new Intl.NumberFormat('id-ID').format(totalFiles));
                }

                let diskWrap = $('#stat-disk-wrap');
                let defaultDesc = $('#stat-disk-default-desc');

                if (diskInfo && !diskInfo.is_unmetered) {
                    tenantDiskLimit = diskInfo;
                    $('#stat-total-size').html(`${diskInfo.used_formatted} <span style="font-size: 12px; font-weight: 600; color: #64748b;"> / ${diskInfo.limit_mb} MB</span>`);
                    if (diskWrap.length) diskWrap.show();
                    if (defaultDesc.length) defaultDesc.hide();
                    let progressBar = $('#stat-disk-progress');
                    let remainingText = $('#stat-disk-remaining');
                    if (progressBar.length) {
                        progressBar.css('width', diskInfo.percent_used + '%');
                        progressBar.removeClass('bg-success bg-warning bg-danger');
                        if (diskInfo.percent_used >= 90) progressBar.addClass('bg-danger');
                        else if (diskInfo.percent_used >= 75) progressBar.addClass('bg-warning');
                        else progressBar.addClass('bg-success');
                    }
                    if (remainingText.length) {
                        remainingText.text(`Sisa: ${diskInfo.remaining_formatted} (${diskInfo.percent_used}%)`);
                        remainingText.css('color', diskInfo.percent_used >= 90 ? '#dc2626' : '#64748b');
                    }
                } else if (diskInfo && diskInfo.is_unmetered) {
                    tenantDiskLimit = diskInfo;
                    $('#stat-total-size').html(`${diskInfo.used_formatted} <span class="badge badge-light border text-muted ml-1" style="font-size: 10px; font-weight: 600;">Unmetered</span>`);
                    if (diskWrap.length) diskWrap.hide();
                    if (defaultDesc.length) defaultDesc.show();
                } else {
                    tenantDiskLimit = null;
                    if (totalSizeFormatted) {
                        $('#stat-total-size').text(totalSizeFormatted);
                    }
                    if (diskWrap.length) diskWrap.hide();
                    if (defaultDesc.length) defaultDesc.show();
                }
            }

            var ROUTES = {
                list: "{{ route('media-manager.list') }}",
                upload: "{{ route('media-manager.upload') }}",
                checkUsage: "{{ url(admin_path() . '/media-manager/check-usage') }}",
                destroy: "{{ url(admin_path() . '/media-manager/destroy') }}",

            };

            $(document).ready(function () {
                loadMedia(1, false);

                // Search Input Debounce
                let searchTimer = null;
                $('#mm-search-input').on('input', function () {
                    let val = $(this).val();
                    if (val.length > 0) {
                        $('#mm-search-clear-wrap').show();
                    } else {
                        $('#mm-search-clear-wrap').hide();
                    }
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function () {
                        currentSearch = val;
                        loadMedia(1, false);
                    }, 350);
                });

                // File input change handler (file masuk antrean, dikirim setelah tombol Upload Sekarang ditekan)
                $('#mm-file-input').on('change', function () {
                    if (this.files && this.files.length > 0) {
                        handleFileUpload(this.files);
                    }
                });

                // Drag & Drop File langsung ke seluruh layar
                let dragCounter = 0;
                $(window).on('dragenter', function (e) {
                    e.preventDefault();
                    dragCounter++;
                    $('#mm-drag-drop-overlay').fadeIn(150);
                });
                $(window).on('dragleave', function (e) {
                    e.preventDefault();
                    dragCounter--;
                    if (dragCounter <= 0) {
                        dragCounter = 0;
                        $('#mm-drag-drop-overlay').fadeOut(150);
                    }
                });
                $(window).on('dragover', function (e) {
                    e.preventDefault();
                });
                $(window).on('drop', function (e) {
                    e.preventDefault();
                    dragCounter = 0;
                    $('#mm-drag-drop-overlay').fadeOut(150);
                    let files = e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : null;
                    if (files && files.length > 0) {
                        handleFileUpload(files);
                    }
                });
            });

            // ==========================================
            // FUNGSI LOAD DATA GRID
            // ==========================================
            function loadMedia(page, append) {
                if (isLoading) return;
                isLoading = true;

                if (!append) {
                    $('#mm-daftar-media').hide();
                    $('#mm-grid-container').empty();
                    mmSegarkanPilihan();
                    $('#mm-empty-state').hide();
                    $('#mm-loading-state').show();
                    $('#mm-pagination-wrap').hide();
                } else {
                    $('#btn-load-more').prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i> Memuat...');
                }

                $.ajax({
                    url: ROUTES.list,
                    method: 'GET',
                    data: {
                        page: page,
                        category: currentCategory,
                        extension: currentExtension,
                        search: currentSearch,
                        sort: currentSort,
                        host: currentHost,
                        disk: currentDisk,
                        per_page: 24
                    },
                    success: function (res) {
                        $('#mm-loading-state').hide();
                        isLoading = false;

                        if (res.status === 'success') {
                            currentPage = res.current_page;
                            lastPage = res.last_page;

                            $('#mm-showing-count').text(res.total);
                            if (res.shown_size_formatted) {
                                $('#mm-showing-size').text('(' + res.shown_size_formatted + ')');
                            } else {
                                $('#mm-showing-size').text('');
                            }
                            updateDiskStatsUI(res.disk_info, res.total_size_formatted, res.total_files);
                            mmTampilkanDisk(res.disks);

                            if (res.data.length === 0 && !append) {
                                $('#mm-empty-state').show();
                                $('#mm-daftar-media').hide();
                            } else {
                                $('#mm-empty-state').hide();
                                $('#mm-daftar-media').show();

                                res.data.forEach(function (item) {
                                    renderGridCard(item);
                                });
                                mmSegarkanPilihan();

                                if (currentPage < lastPage) {
                                    $('#mm-pagination-wrap').show();
                                    $('#btn-load-more').prop('disabled', false).html('<i class="fa fa-arrow-down mr-1"></i> Muat Lebih Banyak (' + (res.total - (currentPage * res.per_page) > 0 ? (res.total - (currentPage * res.per_page)) : '') + ' tersisa)');
                                } else {
                                    $('#mm-pagination-wrap').hide();
                                }
                            }
                        }
                    },
                    error: function () {
                        isLoading = false;
                        $('#mm-loading-state').hide();
                        notifyAlert('danger', 'Gagal memuat data media. Silakan coba kembali.');
                    }
                });
            }

            function reloadMediaGrid() {
                loadMedia(1, false);
            }

            function loadMoreMedia() {
                if (currentPage < lastPage) {
                    loadMedia(currentPage + 1, true);
                }
            }

            // ==========================================
            // RENDER & UPDATE KARTU GRID ITEM
            // ==========================================
            function escapeHtml(str) {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // Thumbnail gagal: coba gambar aslinya sekali, lalu gambar pengganti, lalu berhenti
            window.mmThumbError = function (img, url) {
                let step = parseInt(img.dataset.gagal || '0', 10) + 1;
                img.dataset.gagal = step;
                if (step === 1) img.src = url;
                else if (step === 2) img.src = '/backend/images/noimage.png';
                else img.onerror = null;
            };

            function buildCardHtml(item) {
                let isImage = item.is_image;
                let isVideo = item.is_video;
                let isAudio = item.is_audio;
                let isPdf = item.is_pdf;

                let icon = 'fa-file-o text-muted';
                if (isPdf) icon = 'fa-file-pdf-o text-danger';
                else if (item.is_doc) icon = 'fa-file-word-o text-primary';
                else if (item.is_archive) icon = 'fa-file-archive-o text-warning';
                else if (isVideo) icon = 'fa-file-video-o text-info';
                else if (isAudio) icon = 'fa-file-audio-o text-success';

                // Sanitasi XSS
                let safeName = escapeHtml(item.file_name);
                let safeExt = escapeHtml(item.extension);
                let safeSize = escapeHtml(item.file_size_formatted);
                let safeCreated = escapeHtml(item.created_at);
                let jsonItem = JSON.stringify(item).replace(/"/g, '&quot;');
                let jsonName = JSON.stringify(item.file_name).replace(/"/g, '&quot;');
                let jsonUrl = JSON.stringify(item.url).replace(/"/g, '&quot;');

                // Thumb inner
                let thumbHtml = '';
                if (isImage) {
                    thumbHtml = `<img src="${item.thumb_url}" alt="${safeName}" class="mm-thumb-img" loading="lazy" onerror="mmThumbError(this, ${jsonUrl})">`;
                } else {
                    thumbHtml = `<div class="d-flex flex-column align-items-center justify-content-center h-100 text-center"><i class="fa ${icon}" style="font-size: 42px;"></i></div>`;
                }

                // Action Buttons Overlay
                let editBtn = '';
                if (item.can_edit) {
                    editBtn = `<button type="button" class="mm-action-btn btn-edit" title="Edit gambar" aria-label="Edit gambar" onclick="openImageEditor(${item.id}, ${jsonUrl}, ${jsonName}, event)"><i class="fa fa-crop"></i></button>`;
                }

                return `
                            <div class="mm-item-card" id="media-card-${item.id}" data-id="${item.id}" data-nama="${safeName}">
                                <label class="mm-pilih"><input type="checkbox" aria-label="Pilih ${safeName}"></label>
                                <div class="mm-thumb-wrap">
                                    <span class="mm-badge-ext">${safeExt}</span>
                                    <span class="mm-badge-size">${safeSize}</span>
                                    ${thumbHtml}
                                </div>
                                <div class="mm-info-wrap">
                                    <div class="mm-file-name" title="${safeName}">${item.is_private ? '<i class="fa fa-lock text-warning mr-1" title="Berkas privat"></i>' : ''}${safeName}</div>
                                    <div class="mm-file-meta">
                                        <span class="mm-hanya-kotak"><i class="fa fa-clock-o mr-1"></i>${safeCreated}</span>
                                        ${item.host ? `<span class="text-truncate ml-1 text-muted" title="Host: ${escapeHtml(item.host)}" style="max-width: 110px;"><i class="fa fa-globe mr-1"></i>${escapeHtml(item.host)}</span>` : ''}
                                        ${item.disk ? `<span class="mm-kolom ml-2 text-muted" title="Disk penyimpanan"><i class="fa fa-hdd-o mr-1"></i>${escapeHtml(item.disk)}</span>` : ''}
                                    </div>
                                </div>
                                <span class="mm-kolom"><span class="badge badge-light border">${safeExt}</span></span>
                                <span class="mm-kolom">${safeSize}</span>
                                <span class="mm-kolom mm-k-oleh" title="${escapeHtml(item.uploader)}">${escapeHtml(item.uploader)}</span>
                                <span class="mm-kolom">${safeCreated}</span>
                                <div class="mm-overlay-actions">
                                    <button type="button" class="mm-action-btn" title="Preview File" onclick="openPreviewModal(${jsonItem}, event)">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                    <button type="button" class="mm-action-btn" title="Salin URL" onclick="copyMediaUrl(${jsonUrl}, event)">
                                        <i class="fa fa-link"></i>
                                    </button>
                                    ${editBtn}
                                    <button type="button" class="mm-action-btn btn-delete" title="Hapus File" onclick="confirmDeleteMedia(${item.id}, ${jsonName}, event)">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
            }

            function renderGridCard(item, prepend = false) {
                let cardHtml = buildCardHtml(item);
                if (prepend) {
                    $('#mm-grid-container').prepend(cardHtml);
                } else {
                    $('#mm-grid-container').append(cardHtml);
                }
            }

            function updateEditedMediaCard(file) {
                let existingCard = $(`#media-card-${file.id}`);
                if (existingCard.length > 0) {
                    let newCard = $(buildCardHtml(file));
                    newCard.addClass('mm-card-updated');
                    existingCard.replaceWith(newCard);

                    setTimeout(function () {
                        newCard.removeClass('mm-card-updated');
                    }, 2200);
                }
            }

            // ==========================================
            // TAMPILAN KOTAK / DAFTAR
            // ==========================================
            function mmPakaiTampilan(tampilan) {
                $('#mm-daftar-media').toggleClass('mm-daftar', tampilan === 'daftar');
                $('.mm-tampilan button').each(function () {
                    this.setAttribute('aria-pressed', this.dataset.tampilan === tampilan);
                });
            }

            function mmTandaiUrutan() {
                let [kolom, arah] = currentSort.split('_');
                $('.mm-list-head button').each(function () {
                    let aktif = this.dataset.urut === kolom;
                    $(this).toggleClass('aktif', aktif).find('.fa')
                        .attr('class', 'fa ' + (aktif ? (arah === 'asc' ? 'fa-caret-up' : 'fa-caret-down') : 'fa-sort text-muted'));
                });
            }

            // ==========================================
            // PILIH BANYAK BERKAS
            // ==========================================
            function mmSegarkanPilihan() {
                let semua = $('#mm-grid-container .mm-pilih input');
                let jumlah = semua.filter(':checked').length;
                $('#mm-jumlah-pilih').text(jumlah);
                $('#mm-bilah-pilih').css('display', jumlah ? 'flex' : 'none');
                $('#mm-daftar-media').toggleClass('mm-ada-pilihan', jumlah > 0);
                $('#mm-pilih-semua').prop({ checked: jumlah > 0 && jumlah === semua.length, indeterminate: jumlah > 0 && jumlah < semua.length });
            }

            async function mmHapusTerpilih() {
                let tombol = $('#mm-hapus-pilih'), asli = tombol.html(), terhapus = 0, gagal = [];
                let kartu = $('#mm-grid-container .mm-item-card.terpilih').toArray();
                $('#mm-bilah-pilih button').prop('disabled', true);
                for (let i = 0; i < kartu.length; i++) {
                    tombol.html('<i class="fa fa-spinner fa-spin mr-1"></i> ' + (i + 1) + ' / ' + kartu.length);
                    try {
                        let res = await $.ajax({ url: `${ROUTES.destroy}/${kartu[i].dataset.id}`, method: 'DELETE', data: { _token: "{{ csrf_token() }}" } });
                        if (res.disk_info) updateDiskStatsUI(res.disk_info);
                        $(kartu[i]).remove();
                        terhapus++;
                    } catch (xhr) {
                        gagal.push(kartu[i].dataset.nama);
                    }
                }
                $('#mm-bilah-pilih button').prop('disabled', false);
                tombol.html(asli);
                mmSegarkanPilihan();
                if (terhapus) {
                    kabari(terhapus + ' berkas dihapus.', 'success');
                    // Yang gagal tetap terpilih di layar; daftar dimuat ulang hanya bila semuanya beres
                    if (!gagal.length) reloadMediaGrid();
                    else $('#stat-total-files').text(Math.max(0, (parseInt($('#stat-total-files').text().replace(/\D/g, '')) || 0) - terhapus).toLocaleString('id-ID'));
                }
                if (gagal.length) kabari(gagal.length + ' berkas tidak dihapus karena masih dipakai atau gagal: ' + gagal.slice(0, 3).join(', ') + (gagal.length > 3 ? ', ...' : ''), 'warning');
            }

            $(document).off('.mmPilih')
                .on('click.mmPilih', '.mm-disk-item[data-disk], #mm-disk-semua', function () {
                    if (isLoading) return;
                    let disk = this.dataset.disk || 'all';
                    currentDisk = disk === currentDisk ? 'all' : disk;
                    $('.mm-disk-item').each(function () { this.setAttribute('aria-pressed', this.dataset.disk === currentDisk); });
                    loadMedia(1, false);
                })
                .on('click.mmPilih', '.mm-tampilan button', function () {
                    mmPakaiTampilan(this.dataset.tampilan);
                    try { localStorage.setItem('lz_media_tampilan', this.dataset.tampilan); } catch (e) { }
                })
                .on('click.mmPilih', '.mm-list-head button', function () {
                    let kolom = this.dataset.urut, awal = kolom === 'name' ? 'asc' : 'desc';
                    let arah = currentSort === kolom + '_' + awal ? (awal === 'asc' ? 'desc' : 'asc') : awal;
                    $('#mm-sort-select').val(kolom + '_' + arah);
                    onSortChange();
                })
                .on('change.mmPilih', '#mm-grid-container .mm-pilih input', function () {
                    $(this).closest('.mm-item-card').toggleClass('terpilih', this.checked);
                    mmSegarkanPilihan();
                })
                .on('change.mmPilih', '#mm-pilih-semua', function () {
                    $('#mm-grid-container .mm-pilih input').prop('checked', this.checked).closest('.mm-item-card').toggleClass('terpilih', this.checked);
                    mmSegarkanPilihan();
                })
                .on('click.mmPilih', '#mm-batal-pilih', function () {
                    $('#mm-pilih-semua').prop('checked', false).trigger('change');
                })
                .on('click.mmPilih', '#mm-hapus-pilih', function () {
                    let jumlah = $('#mm-grid-container .mm-item-card.terpilih').length;
                    if (jumlah) konfirmasi({ title: 'Hapus ' + jumlah + ' berkas?', text: 'Berkas yang masih dipakai di konten atau pengaturan akan dilewati. Yang terhapus tidak bisa dikembalikan.', type: 'warning', confirmButtonText: 'Ya, hapus' }, function (ya) {
                        if (ya) mmHapusTerpilih();
                    });
                });

            $(function () {
                let pilihan = 'kotak';
                try { pilihan = localStorage.getItem('lz_media_tampilan') || 'kotak'; } catch (e) { }
                mmPakaiTampilan(pilihan);
                mmTandaiUrutan();
            });

            // ==========================================
            // FILTER & SORT HANDLERS
            // ==========================================
            function setCategoryFilter(category, el) {
                $('.mm-filter-pill').removeClass('active');
                $(el).addClass('active');
                $('.ext-pill').removeClass('active');

                currentCategory = category;
                currentExtension = 'all';
                loadMedia(1, false);
            }

            function setExtensionFilter(ext, el) {
                $('.mm-filter-pill').removeClass('active');
                $(el).addClass('active');

                currentCategory = 'all';
                currentExtension = ext;
                loadMedia(1, false);
            }

            function onSortChange() {
                currentSort = $('#mm-sort-select').val();
                mmTandaiUrutan();
                loadMedia(1, false);
            }

            function onTenantChange() {
                currentDisk = 'all'; // domain lain belum tentu punya disk yang sama
                if ($('#mm-tenant-select').length) {
                    currentHost = $('#mm-tenant-select').val();
                } else {
                    currentHost = 'all';
                }
                loadMedia(1, false);
            }

            function clearSearch() {
                $('#mm-search-input').val('');
                $('#mm-search-clear-wrap').hide();
                currentSearch = '';
                loadMedia(1, false);
            }

            function resetAllFilters() {
                currentDisk = 'all';
                currentCategory = 'all';
                currentExtension = 'all';
                currentSearch = '';
                currentHost = 'all';
                if ($('#mm-tenant-select').length) {
                    $('#mm-tenant-select').val('all');
                }
                $('#mm-search-input').val('');
                $('#mm-search-clear-wrap').hide();
                $('.mm-filter-pill').removeClass('active');
                $('.mm-filter-pill[data-filter="all"]').addClass('active');
                loadMedia(1, false);
            }

            // ==========================================
            // KOMPRESI GAMBAR DI SISI CLIENT (.webp)
            // ==========================================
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
                                if (!blob) {
                                    resolve(file);
                                    return;
                                }
                                let newFileName = file.name.substring(0, file.name.lastIndexOf('.')) + '.webp';
                                let newFile = new File([blob], newFileName, { type: 'image/webp', lastModified: Date.now() });
                                resolve(newFile);
                            }, 'image/webp', 0.95);
                        };
                        img.onerror = function () {
                            resolve(file);
                        };
                        img.src = event.target.result;
                    };
                    reader.onerror = function () {
                        resolve(file);
                    };
                    reader.readAsDataURL(file);
                });
            }

            // ==========================================
            // UPLOAD HANDLER (LANGSUNG DARI PERANGKAT)
            // ==========================================
            // Satu file satu permintaan, supaya progres dan hasil tiap file nyata dan satu file gagal tidak membatalkan yang lain.
            var mmUploadQueue = [];
            var mmPreparing = false;
            var mmSending = false;
            var MM_MAX_BYTES = {{ \Leazycms\Web\Support\MediaQuota::maxBytes() }};

            // Memilih file hanya memasukkannya ke antrean. Pengiriman dimulai lewat tombol Upload Sekarang.
            async function handleFileUpload(fileList) {
                // Disalin dulu: daftar aslinya ikut kosong saat input dikosongkan
                let files = Array.from(fileList || []);
                $('#mm-file-input').val('');
                if (files.length === 0) return;

                if (!mmSending) mmDropUploads(['selesai', 'gagal']);
                files.forEach(function (file) {
                    let item = { file: file, original: file.size, size: file.size, loaded: 0, state: 'antre', isImage: mmIsCompressible(file) };
                    item.row = $(`<div class="mm-upload-row">
                        <div class="mm-up-line">
                            <span class="mm-up-name" title="${escapeHtml(file.name)}">${escapeHtml(file.name)}</span>
                            <span class="mm-up-status text-muted"></span>
                            <button type="button" class="close mm-up-remove" aria-label="Keluarkan ${escapeHtml(file.name)} dari antrean" title="Keluarkan dari antrean" style="font-size: 16px;">&times;</button>
                        </div>
                        <div class="mm-up-size text-muted"></div>
                        <div class="progress"><div class="progress-bar" role="progressbar" aria-label="Progres ${escapeHtml(file.name)}" aria-valuemin="0" aria-valuemax="100" style="width: 0%;"></div></div>
                    </div>`);
                    $('#mm-upload-list').append(item.row);
                    mmUploadQueue.push(item);
                    mmRenderUpload(item);
                });
                $('#mm-upload-progress').show();
                await mmPrepareUploads();
            }

            function mmDropUploads(states) {
                mmUploadQueue = mmUploadQueue.filter(function (item) {
                    if (!states.includes(item.state)) return true;
                    item.row.remove();
                    return false;
                });
            }

            function mmIsCompressible(file) {
                return ['jpg', 'jpeg', 'png', 'webp'].includes(file.name.split('.').pop().toLowerCase());
            }

            // Gambar dikompres sejak di antrean, supaya ruang yang akan dipakai diketahui sebelum dikirim
            async function mmPrepareUploads() {
                if (mmPreparing) return;
                mmPreparing = true;
                let item;
                while ((item = mmUploadQueue.find(i => i.state === 'antre'))) {
                    if (item.isImage) {
                        item.state = 'kompres';
                        mmRenderUpload(item);
                        try {
                            item.file = await compressImageClientSide(item.file);
                        } catch (e) { /* file asli tetap dikirim */ }
                        item.size = item.file.size;
                    }
                    // Ditolak sejak di antrean, supaya tidak menunggu terkirim dulu baru ketahuan terlalu besar
                    let besar = item.size > MM_MAX_BYTES;
                    if (besar) item.message = 'Terlalu besar, maksimal ' + formatFileSize(MM_MAX_BYTES);
                    item.state = besar ? 'gagal' : 'siap';
                    mmRenderUpload(item);
                }
                mmPreparing = false;
            }

            function mmQuotaExceeded(bytes) {
                return !!tenantDiskLimit && !tenantDiskLimit.is_unmetered
                    && (tenantDiskLimit.remaining_bytes <= 0 || bytes > tenantDiskLimit.remaining_bytes);
            }

            async function mmStartUploads() {
                let batch = mmUploadQueue.filter(i => i.state === 'siap');
                if (mmSending || batch.length === 0 || mmQuotaExceeded(batch.reduce((sum, i) => sum + i.size, 0))) return;

                mmSending = true;
                mmDropUploads(['selesai', 'gagal']);
                batch.forEach(function (item) {
                    item.state = 'giliran';
                    mmRenderUpload(item);
                });
                for (let item of batch) {
                    await mmSendFile(item);
                }
                mmSending = false;
                mmFinishUploads(batch);
            }

            function mmSendFile(item) {
                return new Promise(function (resolve) {
                    let formData = new FormData();
                    formData.append('media[]', item.file);
                    formData.append('_token', "{{ csrf_token() }}");
                    item.state = 'kirim';
                    mmRenderUpload(item);
                    let list = $('#mm-upload-list');
                    list.scrollTop(list.scrollTop() + item.row.position().top - list.position().top - 80);

                    $.ajax({
                        url: ROUTES.upload,
                        method: 'POST',
                        data: formData,
                        dataType: 'json',
                        processData: false,
                        contentType: false,
                        xhr: function () {
                            let xhr = new window.XMLHttpRequest();
                            xhr.upload.addEventListener('progress', function (evt) {
                                if (evt.lengthComputable && item.state === 'kirim') {
                                    item.loaded = evt.loaded / evt.total;
                                    if (evt.loaded >= evt.total) item.state = 'simpan';
                                    mmRenderUpload(item);
                                }
                            }, false);
                            return xhr;
                        }
                    }).done(function (res) {
                        let saved = (res.uploaded || [])[0];
                        item.state = 'selesai';
                        if (saved) {
                            item.reused = !!saved.reused;
                            item.size = item.reused ? 0 : (saved.file_size_bytes || item.size);
                        }
                        if (res.disk_info) updateDiskStatsUI(res.disk_info);
                    }).fail(function (xhr) {
                        let res = xhr.responseJSON || {};
                        let reason = { 0: 'Koneksi terputus', 413: 'File terlalu besar untuk server', 419: 'Sesi berakhir, muat ulang halaman' };
                        item.state = 'gagal';
                        item.message = reason[xhr.status] || res.message || 'Gagal mengupload file';
                        if (res.disk_info) updateDiskStatsUI(res.disk_info);
                    }).always(function () {
                        mmRenderUpload(item);
                        resolve();
                    });
                });
            }

            function mmSizeText(item) {
                let before = formatFileSize(item.original);
                if (item.state === 'gagal') return before;
                if (item.reused) return `${before}, file yang sama sudah ada, tidak menambah ukuran`;
                if (!item.isImage) return item.state === 'selesai' ? `${formatFileSize(item.size)} tersimpan` : before;
                if (['antre', 'kompres'].includes(item.state)) return `${before}, menghitung ukuran setelah kompres...`;

                let diff = item.original > 0 ? Math.round((1 - item.size / item.original) * 100) : 0;
                let note = diff > 0 ? ` (hemat ${diff}%)` : (diff < 0 ? ` (lebih besar ${-diff}%)` : '');
                return item.state === 'selesai'
                    ? `${before} → ${formatFileSize(item.size)} tersimpan${note}`
                    : `${before} → perkiraan ${formatFileSize(item.size)}${note}`;
            }

            function mmRenderUpload(item) {
                let percent = item.state === 'selesai' || item.state === 'simpan' ? 100 : Math.floor(item.loaded * 100);
                let status = {
                    antre: 'Menunggu',
                    kompres: 'Mengompres...',
                    siap: 'Siap diupload',
                    giliran: 'Menunggu giliran',
                    kirim: percent + '%',
                    simpan: 'Menyimpan di server...',
                    selesai: 'Selesai',
                    gagal: String(item.message || 'Gagal').replace(/\.$/, '')
                }[item.state];
                item.row.find('.mm-up-status').text(status)
                    .toggleClass('text-muted', !['selesai', 'gagal'].includes(item.state))
                    .toggleClass('text-success', item.state === 'selesai')
                    .toggleClass('text-danger', item.state === 'gagal');
                item.row.find('.mm-up-size').text(mmSizeText(item));
                item.row.find('.mm-up-remove').toggle(['antre', 'kompres', 'siap'].includes(item.state));
                item.row.find('.progress').toggle(!['antre', 'kompres', 'siap'].includes(item.state));
                item.row.find('.progress-bar').css('width', percent + '%').attr('aria-valuenow', percent)
                    .toggleClass('progress-bar-striped progress-bar-animated', item.state === 'simpan')
                    .toggleClass('bg-success', item.state === 'selesai')
                    .toggleClass('bg-danger', item.state === 'gagal');
                mmRenderUploadTotal();
            }

            function mmRenderUploadTotal() {
                let waiting = mmUploadQueue.filter(i => ['antre', 'kompres', 'siap'].includes(i.state));
                let batch = mmUploadQueue.filter(i => !waiting.includes(i));
                let measuring = waiting.some(i => i.state !== 'siap');
                let sum = (items, key) => items.reduce((total, i) => total + i[key], 0);
                let showBatch = mmSending || waiting.length === 0;

                if (showBatch) {
                    let done = batch.filter(i => i.state === 'selesai').length;
                    let failed = batch.filter(i => i.state === 'gagal').length;
                    let running = done + failed < batch.length;
                    let valid = batch.filter(i => i.state !== 'gagal');
                    let sent = batch.reduce((total, i) => total + i.original * (['selesai', 'gagal'].includes(i.state) ? 1 : i.loaded * 0.95), 0);
                    let percent = running ? Math.min(99, Math.floor(sent / (sum(batch, 'original') || 1) * 100)) : 100;
                    $('#mm-upload-progress-percent').text(percent + '%');
                    $('#mm-upload-progress-bar').css('width', percent + '%').attr('aria-valuenow', percent);
                    $('#mm-upload-title').text(running
                        ? `Mengunggah file: ${done + failed} dari ${batch.length} selesai`
                        : `${done} file berhasil diunggah` + (failed ? `, ${failed} gagal` : ''));
                    $('#mm-upload-summary').text((valid.length ? `Ukuran asli ${formatFileSize(sum(valid, 'original'))}, ${running ? 'perkiraan ruang yang dipakai' : 'ruang yang dipakai'} ${formatFileSize(sum(valid, 'size'))}` : '')
                        + (waiting.length ? `. ${waiting.length} file lain menunggu tombol Upload Sekarang` : ''));
                } else {
                    let before = formatFileSize(sum(waiting, 'original'));
                    let quota = tenantDiskLimit && !tenantDiskLimit.is_unmetered ? `, sisa kuota ${tenantDiskLimit.remaining_formatted}` : '';
                    $('#mm-upload-title').text(`${waiting.length} file dalam antrean`);
                    $('#mm-upload-summary').text(measuring
                        ? `Ukuran asli ${before}, menghitung ukuran setelah kompres...`
                        : `Ukuran asli ${before}, perkiraan ruang yang dipakai ${formatFileSize(sum(waiting, 'size'))}${quota}`);
                }

                let exceeded = !showBatch && !measuring && mmQuotaExceeded(sum(waiting, 'size'));
                $('#mm-upload-warning').toggle(exceeded).text(exceeded ? 'Kuota tidak cukup. Keluarkan beberapa file dari antrean atau hapus file lama.' : '');
                $('#mm-upload-progress-percent, #mm-upload-total-bar').toggle(showBatch);
                $('#mm-upload-actions').toggle(!showBatch);
                $('#mm-upload-start').prop('disabled', measuring || exceeded).find('span').text(measuring ? 'Menghitung ukuran...' : `Upload Sekarang (${waiting.length})`);
                $('#mm-upload-close').toggle(!mmSending && waiting.length === 0);
            }

            function mmFinishUploads(batch) {
                let done = batch.filter(i => i.state === 'selesai').length;
                let failed = batch.length - done;
                mmRenderUploadTotal();
                if (done > 0) {
                    notifyAlert(failed ? 'warning' : 'success', `${done} file berhasil diunggah.` + (failed ? ` ${failed} file gagal, lihat keterangannya di daftar upload.` : ''));
                    loadMedia(1, false);
                }
            }

            $(document).off('.mmUpload')
                .on('click.mmUpload', '#mm-upload-start', mmStartUploads)
                .on('click.mmUpload', '#mm-upload-close', function () {
                    $('#mm-upload-progress').hide();
                })
                .on('click.mmUpload', '#mm-upload-cancel', function () {
                    mmDropUploads(['antre', 'kompres', 'siap']);
                    if (mmUploadQueue.length) mmRenderUploadTotal();
                    else $('#mm-upload-progress').hide();
                })
                .on('click.mmUpload', '.mm-up-remove', function () {
                    let row = $(this).closest('.mm-upload-row')[0];
                    let item = mmUploadQueue.find(i => i.row[0] === row);
                    if (!item || !['antre', 'kompres', 'siap'].includes(item.state)) return;
                    mmUploadQueue = mmUploadQueue.filter(i => i !== item);
                    item.row.remove();
                    if (mmUploadQueue.length) mmRenderUploadTotal();
                    else $('#mm-upload-progress').hide();
                });

            // ==========================================
            // PREVIEW MODAL
            // ==========================================
            // Modalnya bersama dengan modal pemilih media: pratinjauBerkas() di layout/js
            function openPreviewModal(item, e) {
                if (e) e.stopPropagation();
                let url = (item.url || '').split('?')[0];
                pratinjauBerkas({
                    url: url,
                    ext: (item.extension || '').toLowerCase(),
                    gambar: url + (item.tag ? '?tag=' + item.tag : '?t=' + Date.now()),
                    ket: [item.file_size_formatted, item.created_at, item.host].filter(Boolean).join(' · '),
                    unduh: true,
                    salin: function () { copyTextToClipboard(url); },
                    edit: item.can_edit ? function () { openImageEditor(item.id, item.url, item.file_name); } : null
                });
            }

            function copyMediaUrl(url, e) {
                if (e) e.stopPropagation();
                let cleanUrl = url.split('?')[0];
                copyTextToClipboard(cleanUrl);
            }

            function copyTextToClipboard(text) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(function () {
                        notifyAlert('success', 'URL file berhasil disalin ke clipboard!');
                    });
                } else {
                    let tempInput = $('<input>');
                    $('body').append(tempInput);
                    tempInput.val(text).select();
                    document.execCommand('copy');
                    tempInput.remove();
                    notifyAlert('success', 'URL file berhasil disalin!');
                }
            }

            // ==========================================
            // VALIDASI SEBELUM MENGHAPUS (POSTS & OPTIONS)
            // ==========================================
            function confirmDeleteMedia(id, fileName, e) {
                if (e) e.stopPropagation();

                let card = $(`#media-card-${id}`);
                let btn = card.find('.btn-delete');
                let origHtml = btn.html();
                btn.html('<i class="fa fa-spinner fa-spin"></i>');

                // Panggil API check-usage untuk validasi
                $.ajax({
                    url: `${ROUTES.checkUsage}/${id}`,
                    method: 'GET',
                    success: function (res) {
                        btn.html(origHtml);

                        if (res.is_used) {
                            // FILE TERPAKAI: BLOKIR PENGHAPUSAN DAN TAMPILKAN DAFTAR PENGGUNAAN
                            $('#usage-file-name').text(fileName);

                            // Render Posts Usages
                            let postsList = $('#usage-posts-list');
                            postsList.empty();
                            if (res.post_usages && res.post_usages.length > 0) {
                                $('#usage-posts-count').text(res.post_usages.length);
                                res.post_usages.forEach(function (p) {
                                    postsList.append(`
                                                        <div class="usage-item-card">
                                                            <div class="font-weight-bold text-dark">${escapeHtml(p.title)}</div>
                                                            <div class="text-muted" style="font-size: 11px;">
                                                                Tipe: <span class="badge badge-info">${escapeHtml(p.type)}</span> &bull; 
                                                                Posisi: <span class="text-danger font-weight-bold">${escapeHtml(p.used_in)}</span>
                                                            </div>
                                                        </div>
                                                    `);
                                });
                                $('#usage-posts-section').show();
                            } else {
                                $('#usage-posts-section').hide();
                            }

                            // Render Options Usages
                            let optionsList = $('#usage-options-list');
                            optionsList.empty();
                            if (res.option_usages && res.option_usages.length > 0) {
                                $('#usage-options-count').text(res.option_usages.length);
                                res.option_usages.forEach(function (o) {
                                    optionsList.append(`
                                                        <div class="usage-item-card" style="border-left-color: #f59e0b; background: #fffbeb;">
                                                            <div class="font-weight-bold text-dark"><i class="fa fa-cog mr-1"></i> ${escapeHtml(o.name)}</div>
                                                            <div class="text-muted" style="font-size: 11px;">Digunakan sebagai pengaturan situs / template</div>
                                                        </div>
                                                    `);
                                });
                                $('#usage-options-section').show();
                            } else {
                                $('#usage-options-section').hide();
                            }

                            $('#modalUsageWarning').modal('show');
                        } else {
                            // FILE TIDAK TERPAKAI: BISA DIHAPUS DENGAN AMAN
                            konfirmasi({ title: 'Hapus berkas ini?', text: fileName + '\nTidak dipakai di konten maupun pengaturan. Berkas yang dihapus tidak bisa dikembalikan.', type: 'warning', confirmButtonText: 'Ya, hapus' }, function (ya) {
                                if (ya) executeDeleteFile(id, fileName);
                            });
                        }
                    },
                    error: function () {
                        btn.html(origHtml);
                        notifyAlert('danger', 'Gagal memeriksa status penggunaan file.');
                    }
                });
            }

            function executeDeleteFile(id, fileName) {
                $.ajax({
                    url: `${ROUTES.destroy}/${id}`,
                    method: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function (res) {
                        kabari(res.message || 'Berkas dihapus.', 'success');

                        if (res.disk_info) {
                            updateDiskStatsUI(res.disk_info);
                        }

                        $(`#media-card-${id}`).fadeOut(300, function () {
                            $(this).remove();
                            mmSegarkanPilihan();
                            let count = parseInt($('#stat-total-files').text().replace(/\./g, '')) || 0;
                            if (count > 0) {
                                $('#stat-total-files').text((count - 1).toLocaleString('id-ID'));
                            }
                        });
                    },
                    error: function (xhr) {
                        let msg = 'Gagal menghapus file.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        kabari(msg, 'danger');
                    }
                });
            }

            // ==========================================
            // EDIT GAMBAR (layout/image_editor, sama dengan modal pemilih media)
            // ==========================================
            function openImageEditor(id, url, fileName, e) {
                if (e) e.stopPropagation();
                let modal = $('#modalImageEditor');
                modal.off('.mmEdit').one('shown.bs.modal.mmEdit', function () {
                    GambarEditor.buka({ id: id, url: url, file_name: fileName }, { terpasang: mmPasangHasilEdit, tutup: function () { modal.modal('hide'); } });
                }).modal('show');
            }

            function mmPasangHasilEdit(res) {
                if (res.disk_info) updateDiskStatsUI(res.disk_info);
                res.file.thumb_url += '&t=' + Date.now(); // ukuran berkas bisa kebetulan sama
                if (res.mode === 'overwrite') return updateEditedMediaCard(res.file);

                let cocok = (currentCategory === 'all' || currentCategory === 'image') && (currentExtension === 'all' || currentExtension.toLowerCase() === res.file.extension.toLowerCase());
                if (cocok) {
                    renderGridCard(res.file, true);
                    let kartu = $(`#media-card-${res.file.id}`).addClass('mm-card-updated');
                    setTimeout(function () { kartu.removeClass('mm-card-updated'); }, 2200);
                }
                let jumlah = parseInt($('#stat-total-files').text().replace(/\./g, '')) || 0;
                $('#stat-total-files').text((jumlah + 1).toLocaleString('id-ID'));
            }

            // ==========================================
            // NOTIFIKASI
            // ==========================================
            function notifyAlert(type, message) {
                if ($.notify) {
                    $.notify({
                        icon: type === 'success' ? 'fa fa-check-circle' : 'fa fa-exclamation-circle',
                        message: message
                    }, {
                        type: type === 'success' ? 'success' : (type === 'danger' ? 'danger' : 'info'),
                        allow_dismiss: true,
                        placement: {
                            from: "top",
                            align: "right"
                        },
                        delay: 4000,
                        animate: {
                            enter: 'animated fadeInDown',
                            exit: 'animated fadeOutUp'
                        }
                    });
                } else {
                    alert(message);
                }
            }
        </script>
    @endpush
@endsection