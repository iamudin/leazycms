<script>
    /**
     * Modal pratinjau bersama (modal pemilih media, isian form, dan Media Manager).
     * opsi: { url, ext, gambar?: alamat gambar, ket?: teks di bawah nama, unduh?: selalu tampilkan Unduh, salin?: function, edit?: function }
     */
    window.pratinjauBerkas = function (opsi) {
        const url = opsi.url, ext = opsi.ext, imgUrl = opsi.gambar || url;
        const fileName = $('<i>').text(url.split('/').pop().split('?')[0]).html().replace(/"/g, '&quot;');

        const extensions = {
            image: ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'svg'],
            pdf: ['pdf'],
            office: [
                'docx', 'doc', 'docm', 'dotm', 'dotx',
                'xlsx', 'xlsb', 'xls', 'xlsm',
                'pptx', 'ppsx', 'ppt', 'pps', 'pptm', 'potm', 'ppam', 'potx', 'ppsm'
            ]
        };

        let content = '';
        let viewerUrl = '';
        let showDownloadBtn = !!opsi.unduh;

        /* ========================= */
        /* TYPE HANDLER */
        /* ========================= */

        if (extensions.image.includes(ext)) {

            content = `
            <img src="${imgUrl}" alt="${fileName}">
        `;

        } else if (['mp4', 'webm', 'mov'].includes(ext)) {

            content = `<video controls preload="metadata" src="${url}"></video>`;
            showDownloadBtn = true;

        } else if (['mp3', 'wav', 'ogg'].includes(ext)) {

            content = `<audio controls class="w-100 px-4" src="${url}"></audio>`;
            showDownloadBtn = true;

        } else if (extensions.pdf.includes(ext)) {

            content = `
            <div class="pm-dokumen">
                <embed id="dynamicPdfEmbed" data-src="${url}" type="application/pdf" width="100%" height="100%" style="border:none;">
            </div>
            `;
            showDownloadBtn = true;

        } else if (extensions.office.includes(ext)) {

            viewerUrl = `https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(url)}`;
            showDownloadBtn = true;
        }

        /* ========================= */
        /* IFRAME VIEWER HANDLER */
        /* ========================= */

        if (viewerUrl) {
            content = `
            <div class="pm-dokumen">
                <div id="mediaLoader"
                     class="d-flex justify-content-center align-items-center position-absolute w-100 h-100 bg-white" style="z-index: 10;">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>

                <iframe
                    data-src="${viewerUrl}"
                    id="dynamicPdfIframe"
                    width="100%"
                    height="100%"
                    style="border:none; position:relative; z-index: 1;">
                </iframe>
            </div>
        `;
        }

        /* ========================= */
        /* FALLBACK */
        /* ========================= */

        if (!content) {
            content = `
            <div class="text-center p-4">
                <p>Berkas ini tidak bisa dipratinjau.</p>
                <a href="${url}" class="btn btn-primary" download>
                    Unduh berkas
                </a>
            </div>
        `;
        }

        /* ========================= */
        /* DOWNLOAD BUTTON HEADER */
        /* ========================= */

        const downloadButton = showDownloadBtn ? `
        <a href="${url}" class="btn btn-sm btn-outline-primary mr-2 pm-unduh" style="border-radius: 9px" title="Unduh" download>
            <i class="fa fa-download"></i> <span>Unduh</span>
        </a>
    ` : '';

        /* ========================= */
        /* BUILD MODAL */
        /* ========================= */

        $('#dynamicMediaModal').remove();

        const copyButton = opsi.salin ? `
        <button type="button" class="btn btn-sm btn-outline-secondary mr-2 pm-unduh pm-salin" style="border-radius: 9px" title="Salin URL" aria-label="Salin URL">
            <i class="fa fa-link"></i> <span>Salin URL</span>
        </button>
    ` : '';

        /* Tombol edit hanya ada bila medianya memang bisa diedit */
        const editButton = opsi.edit ? `
        <button type="button" class="btn btn-sm btn-outline-primary mr-2 pm-unduh pm-edit" style="border-radius: 9px" title="Edit gambar" aria-label="Edit gambar">
            <i class="fa fa-crop"></i> <span>Edit</span>
        </button>
    ` : '';

        const modalHtml = `
        <div class="modal fade" id="dynamicMediaModal" tabindex="-1" role="dialog" aria-label="Pratinjau berkas">
            <style>
                /* Tinggi mengikuti isi dan tidak pernah melebihi layar */
                #dynamicMediaModal .modal-dialog { max-width: ${viewerUrl || ext === 'pdf' ? '960px' : '760px'}; }
                #dynamicMediaModal .modal-content { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 24px 60px -12px rgba(15, 23, 42, .5); }
                #dynamicMediaModal .pm-kepala { display: flex; align-items: center; gap: 10px; padding: 10px 14px 10px 18px; border-bottom: 1px solid #e8edf3; }
                #dynamicMediaModal .pm-kepala strong { font-size: 14px; color: #0f172a; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                #dynamicMediaModal .pm-nama { min-width: 0; line-height: 1.35; }
                #dynamicMediaModal .pm-ket { display: block; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                #dynamicMediaModal .pm-ket:empty { display: none; }
                #dynamicMediaModal .pm-tutup { width: 32px; height: 32px; border: 0; border-radius: 9px; background: #f1f5f9; color: #475569; flex-shrink: 0; }
                #dynamicMediaModal .pm-tutup:hover { background: #fee2e2; color: #dc2626; }
                #dynamicMediaModal .pm-isi { padding: 14px; background: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 140px; }
                #dynamicMediaModal .pm-isi > img, #dynamicMediaModal .pm-isi > video { max-width: 100%; max-height: calc(100vh - 190px); max-height: min(62vh, calc(100vh - 150px)); object-fit: contain; border-radius: 10px; }
                #dynamicMediaModal .pm-dokumen { position: relative; width: 100%; height: 68vh; height: min(68vh, 620px); border-radius: 10px; overflow: hidden; background: #fff; }
                @media (max-width: 575px) {
                    #dynamicMediaModal .pm-unduh span { display: none; }
                    /* Tombolnya banyak: nama dan keterangan mendapat baris sendiri supaya terbaca utuh */
                    #dynamicMediaModal .pm-lengkap { flex-wrap: wrap; }
                    #dynamicMediaModal .pm-lengkap .pm-nama { order: 2; flex: 1 1 100%; }
                    #dynamicMediaModal .pm-lengkap .pm-ket { white-space: normal; }
                }
            </style>
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="pm-kepala ${opsi.ket ? 'pm-lengkap' : ''}">
                        <div class="pm-nama">
                            <div class="d-flex align-items-center">
                                <strong title="${fileName}">${fileName}</strong>
                                <span class="badge badge-light border text-uppercase ml-2">${ext || '?'}</span>
                            </div>
                            <small class="pm-ket text-muted"></small>
                        </div>
                        <div class="d-flex align-items-center ml-auto">
                            ${copyButton}
                            ${editButton}
                            ${downloadButton}
                            <button type="button" class="pm-tutup" data-dismiss="modal" aria-label="Tutup"><i class="fa fa-times"></i></button>
                        </div>

                    </div>

                    <div class="pm-isi">
                        ${content}
                    </div>

                </div>
            </div>
        </div>
    `;

        $('body').append(modalHtml);

        const modal = $('#dynamicMediaModal');
        const tulisKet = function (resolusi) {
            const teks = [resolusi, opsi.ket].filter(Boolean).join(' · ');
            modal.find('.pm-ket').text(teks).attr('title', teks);
        };
        tulisKet('');
        /* Resolusi dibaca dari gambar aslinya; SVG tidak punya ukuran piksel tetap */
        const gambar = modal.find('.pm-isi > img')[0];
        if (gambar && ext !== 'svg') {
            const isiResolusi = function () { if (gambar.naturalWidth) tulisKet(gambar.naturalWidth + ' × ' + gambar.naturalHeight + ' px'); };
            gambar.addEventListener('load', isiResolusi);
            if (gambar.complete) isiResolusi();
        }
        modal.on('click', '.pm-salin', function () { opsi.salin(); });
        modal.modal('show');

        modal.on('shown.bs.modal', function () {
            var embed = document.getElementById('dynamicPdfEmbed');
            if (embed && embed.getAttribute('data-src')) {
                embed.src = embed.getAttribute('data-src');
            }

            var iframe = document.getElementById('dynamicPdfIframe');
            if (iframe && iframe.getAttribute('data-src')) {
                var loader = document.getElementById('mediaLoader');
                var iframeLoaded = false;

                iframe.onload = function () {
                    iframeLoaded = true;
                    if (loader) loader.remove();
                };

                iframe.onerror = function () {
                    iframeLoaded = true;
                    if (loader) {
                        loader.classList.remove('d-flex', 'align-items-center');
                        loader.innerHTML = '<p class="text-danger pt-5">Gagal memuat file.</p>';
                    }
                };

                // Fallback timeout in case onload fails to fire
                setTimeout(function () {
                    if (!iframeLoaded && loader) {
                        loader.remove();
                    }
                }, 8000);

                iframe.src = iframe.getAttribute('data-src');
            }
        });

        modal.on('click', '.pm-edit', function () {
            /* Bootstrap mengabaikan hide selama animasi buka, jadi diulang begitu animasinya selesai */
            modal.off('.pmEdit').one('shown.bs.modal.pmEdit', function () { setTimeout(function () { modal.modal('hide'); }, 0); })
                .one('hidden.bs.modal.pmEdit', function () { setTimeout(opsi.edit, 0); }).modal('hide');
        });

        modal.on('hidden.bs.modal', function () {
            modal.remove();
            // Modal pemilih media masih terbuka di belakangnya: gulirannya dikembalikan
            if ($('.modal.show').length) $('body').addClass('modal-open');
        });

    };
</script>
