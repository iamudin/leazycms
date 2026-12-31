<style>
    .note-editor .note-editable iframe {
        pointer-events: none;
    }

    .note-editable img {
        cursor: pointer;
    }

    .note-editable img.selected-img {
        outline: 2px solid #007bff;
    }

    .sn-image-preloader {
        display: inline-block;
        position: relative;
        margin: 6px 4px;
        vertical-align: middle;
        max-width: 100%;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        border: 1px solid rgba(0, 0, 0, 0.1);
        background: #f8f9fa;
        user-select: none;
    }
    .sn-image-preloader img {
        display: block;
        max-width: 100%;
        max-height: 280px;
        object-fit: contain;
        filter: brightness(0.85) blur(1px);
        opacity: 0.85;
        pointer-events: none;
    }
    .sn-image-preloader .sn-preloader-badge {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        color: #ffffff;
        padding: 7px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 500;
        letter-spacing: 0.3px;
        white-space: nowrap;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
        pointer-events: none;
    }
</style>

@if (function_exists('current_module') && isset(current_module()?->form?->editor_mode) && current_module()?->form?->editor_mode == 'simple')
    <style>
        .note-editor .note-editable iframe {
            pointer-events: none;
        }

        .btn-summernote-gmedia {
            display: none !important;
        }
    </style>

@endif
<input type="file" id="replaceImageInput" accept="image/*" style="display:none;">
<input type="file" id="fileUploadInput" style="display:none;" accept="{{ allow_mime() }}">
<div class="modal fade" id="editImageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Edit Gambar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <input type="text" id="edit-image-url" class="form-control mb-2" placeholder="URL">
                <input type="text" id="edit-image-alt" class="form-control mb-2" placeholder="ALT">
                <input type="text" id="edit-image-caption" class="form-control" placeholder="Caption">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button class="btn btn-primary" type="button" id="btnSaveImageEdit">Simpan</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="embedModal" tabindex="-1" role="dialog" aria-labelledby="embedModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="embedModalLabel">Embed URL</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="embed-url">URL</label>
                    <input type="text" class="form-control" id="embed-url" placeholder="Enter URL">
                </div>
                <div class="form-group">
                    <label for="embed-width">Width</label>
                    <input type="text" class="form-control" id="embed-width"
                        placeholder="Sample : 100%, 100px or other" value="100%">
                </div>
                <div class="form-group">
                    <label for="embed-height">Height</label>
                    <input type="text" class="form-control" id="embed-height"
                        placeholder="Sample : 500px, 100% or other" value="500px">
                </div>
                <div class="form-group">
                    <label for="embed-style-attr">Style Attribute</label>
                    <input type="text" class="form-control" id="embed-style-attr"
                        placeholder="Sample : border: 1px solid #ccc; border-radius: 10px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="embedModalSave">Save changes</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade aiModal" id="aiModal" tabindex="-1" role="dialog" aria-labelledby="aiModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="aiModalLabel">Generate Artikel dengan AI</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <textarea id="aiPrompt" class="form-control" rows="4"
                    placeholder="Masukkan perintah artikel..."></textarea>
            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" id="btnGenerateAI" data-dismiss="modal" class="btn btn-primary">Generate</button>
            </div>

        </div>
    </div>
</div>
<!-- Table Style Modal -->
<div class="modal fade" id="tableStyleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Properti Tabel</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" id="tableStyleTabs">
                    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabStyleTable">Table</a>
                    </li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabStyleTr">Baris (TR)</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabStyleTd">Sel (TD)</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabStyleTable">
                        <div class="form-group">
                            <label>Width</label>
                            <input type="text" class="form-control form-control-sm" id="tblStyleWidth"
                                placeholder="100%, 500px, auto">
                        </div>
                        <div class="form-group">
                            <label>Border</label>
                            <input type="text" class="form-control form-control-sm" id="tblStyleBorder"
                                placeholder="1px solid #ccc">
                        </div>
                        <div class="form-group">
                            <label>Style Lainnya</label>
                            <input type="text" class="form-control form-control-sm" id="tblStyleExtra"
                                placeholder="background:#fff; padding:5px;">
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tabStyleTr">
                        <p class="text-muted small">Mengubah style pada baris (TR) yang sedang aktif/diklik.</p>
                        <div class="form-group">
                            <label>Background</label>
                            <input type="text" class="form-control form-control-sm" id="trStyleBg"
                                placeholder="#f5f5f5, transparent">
                        </div>
                        <div class="form-group">
                            <label>Style Lainnya</label>
                            <input type="text" class="form-control form-control-sm" id="trStyleExtra"
                                placeholder="border-bottom:1px solid #ccc;">
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tabStyleTd">
                        <p class="text-muted small">Mengubah style pada sel (TD/TH) yang sedang aktif/diklik.</p>
                        <div class="form-group">
                            <label>Width</label>
                            <input type="text" class="form-control form-control-sm" id="tdStyleWidth"
                                placeholder="200px, 30%">
                        </div>
                        <div class="form-group">
                            <label>Background</label>
                            <input type="text" class="form-control form-control-sm" id="tdStyleBg"
                                placeholder="#fff, transparent">
                        </div>
                        <div class="form-group">
                            <label>Text Align</label>
                            <select class="form-control form-control-sm" id="tdStyleAlign">
                                <option value="">-- Tidak diubah --</option>
                                <option value="left">Kiri</option>
                                <option value="center">Tengah</option>
                                <option value="right">Kanan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Vertical Align</label>
                            <select class="form-control form-control-sm" id="tdStyleVAlign">
                                <option value="">-- Tidak diubah --</option>
                                <option value="top">Atas</option>
                                <option value="middle">Tengah</option>
                                <option value="bottom">Bawah</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Border</label>
                            <input type="text" class="form-control form-control-sm" id="tdStyleBorder"
                                placeholder="1px solid #ccc">
                        </div>
                        <div class="form-group">
                            <label>Padding</label>
                            <input type="text" class="form-control form-control-sm" id="tdStylePadding"
                                placeholder="5px, 10px 15px">
                        </div>
                        <div class="form-group">
                            <label>Style Lainnya</label>
                            <input type="text" class="form-control form-control-sm" id="tdStyleExtra"
                                placeholder="font-weight:bold; color:red;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" id="btnSaveTableStyle">Terapkan</button>
            </div>
        </div>
    </div>
</div>
@include('cms::backend.layout.summernote-cari')
@push('scripts')
    <script src="https://js.puter.com/v2/"></script>
@endpush
<script type="text/javascript">
    function sanitizeVideoIframe($node) {
        if (!$node) return $node;
        var $iframe = $node.is('iframe') ? $node : $node.find('iframe');
        if ($iframe.length) {
            $iframe.each(function() {
                var $this = $(this);
                $this.removeAttr('width')
                     .removeAttr('height')
                     .attr('style', 'width:100%;height:500px;')
                     .attr('allowfullscreen', 'true')
                     .attr('frameborder', '0');
            });
        }
        return $node;
    }

    function createCustomVideoNode(url) {
        if (!url) return null;
        url = url.trim();

        // 1. YouTube (watch, embed, youtu.be, shorts, v)
        var ytRegExp = /^(?:https?:\/\/)?(?:www\.)?(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})(?:\S+)?$/;
        var ytMatch = url.match(ytRegExp);
        if (ytMatch && ytMatch[1].length === 11) {
            var youtubeId = ytMatch[1];
            return $('<iframe>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', '//www.youtube.com/embed/' + youtubeId)
                .attr('style', 'width:100%;height:500px;');
        }

        // 2. Instagram
        var igRegExp = /(?:instagram\.com|instagr\.am)\/p\/([\w-]+)\/?/i;
        var igMatch = url.match(igRegExp);
        if (igMatch && igMatch[0].length) {
            return $('<iframe>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('scrolling', 'no')
                .attr('allowtransparency', 'true')
                .attr('src', 'https://instagram.com/p/' + igMatch[1] + '/embed/')
                .attr('style', 'width:100%;height:500px;');
        }

        // 3. Vimeo
        var vimeoRegExp = /(?:https?:)?\/\/(?:www\.)?(?:player\.)?vimeo.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|video\/|)(\d+)(?:$|\/|\?)/;
        var vimeoMatch = url.match(vimeoRegExp);
        if (vimeoMatch && vimeoMatch[3].length) {
            return $('<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', '//player.vimeo.com/video/' + vimeoMatch[3])
                .attr('style', 'width:100%;height:500px;');
        }

        // 4. Dailymotion
        var dmRegExp = /^(?:https?:\/\/)?(?:www\.)?(?:dailymotion\.com\/(?:embed\/video\/|video\/)|dai\.ly\/)([\w-]+)/;
        var dmMatch = url.match(dmRegExp);
        if (dmMatch && dmMatch[1].length) {
            return $('<iframe>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', '//www.dailymotion.com/embed/video/' + dmMatch[1])
                .attr('style', 'width:100%;height:500px;');
        }

        // 5. Youku
        var youkuRegExp = /^(?:https?:\/\/)?(?:v\.youku\.com\/v_show\/id_|embed\.youku\.com\/embed\/)([\w==]+)/;
        var youkuMatch = url.match(youkuRegExp);
        if (youkuMatch && youkuMatch[1].length) {
            return $('<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', '//player.youku.com/embed/' + youkuMatch[1])
                .attr('style', 'width:100%;height:500px;');
        }

        // 6. QQ
        var qqRegExp = /^(?:https?:\/\/)?(?:v\.qq\.com\/x\/cover\/|v\.qq\.com\/x\/page\/|v\.qq\.com\/play\/)([\w==]+)/;
        var qqMatch = url.match(qqRegExp);
        if (qqMatch && qqMatch[1].length) {
            return $('<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', '//v.qq.com/iframe/player.html?vid=' + qqMatch[1] + '&tiny=0&auto=0')
                .attr('style', 'width:100%;height:500px;');
        }

        // 7. Vine
        var vineRegExp = /\/\/vine\.co\/v\/([a-zA-Z0-9]+)/;
        var vineMatch = url.match(vineRegExp);
        if (vineMatch && vineMatch[0].length) {
            return $('<iframe>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', vineMatch[0] + '/embed/simple')
                .attr('style', 'width:100%;height:500px;');
        }

        // 8. Raw <iframe> pasted into dialog or arbitrary URL
        if (url.indexOf('<iframe') !== -1) {
            var $parsed = $(url);
            return sanitizeVideoIframe($parsed);
        } else if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('//')) {
            return $('<iframe>')
                .attr('frameborder', 0)
                .attr('allowfullscreen', 'true')
                .attr('src', url)
                .attr('style', 'width:100%;height:500px;');
        }

        return null;
    }

    function dataURLtoFile(dataurl, filename) {
        var arr = dataurl.split(','),
            mimeMatch = arr[0].match(/:(.*?);/),
            mime = mimeMatch ? mimeMatch[1] : 'image/png',
            bstr = atob(arr[1]),
            n = bstr.length,
            u8arr = new Uint8Array(n);
        while (n--) {
            u8arr[n] = bstr.charCodeAt(n);
        }
        var ext = (mime.split('/')[1] || 'png').replace('+xml', '');
        if (!filename.includes('.')) filename += '.' + ext;
        return new File([u8arr], filename, { type: mime });
    }

    function extractImagesFromRtf(rtfData) {
        if (!rtfData) return [];
        var images = [];
        var imageGroupRegex = /\{\\pict[\s\S]+?\}/g;
        var matches = rtfData.match(imageGroupRegex);
        if (!matches) return images;

        for (var i = 0; i < matches.length; i++) {
            var group = matches[i];
            var mimeType = 'image/png';
            if (group.indexOf('\\jpegblip') !== -1) mimeType = 'image/jpeg';
            else if (group.indexOf('\\pngblip') !== -1) mimeType = 'image/png';

            var hexMatch = group.match(/(?:\\pngblip|\\jpegblip|\\emfblip|\\wmetafile\d+)\s+([0-9a-fA-F\s\r\n]+)/);
            if (!hexMatch) {
                hexMatch = group.match(/\\pict[^{}]*?\s+([0-9a-fA-F\s\r\n]+)/);
            }
            if (hexMatch && hexMatch[1]) {
                var hex = hexMatch[1].replace(/\s+/g, '');
                if (hex.length > 0 && hex.length % 2 === 0) {
                    try {
                        var binary = '';
                        for (var j = 0; j < hex.length; j += 2) {
                            binary += String.fromCharCode(parseInt(hex.substr(j, 2), 16));
                        }
                        var base64 = btoa(binary);
                        images.push('data:' + mimeType + ';base64,' + base64);
                    } catch(e) {}
                }
            }
        }
        return images;
    }

    var SN_LOADING_SVG = "data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22120%22%20height%3D%2280%22%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22%23f3f4f6%22%20rx%3D%226%22%2F%3E%3Ctext%20x%3D%2250%25%22%20y%3D%2250%25%22%20dominant-baseline%3D%22middle%22%20text-anchor%3D%22middle%22%20font-size%3D%2211%22%20fill%3D%22%239ca3af%22%20font-family%3D%22sans-serif%22%3E%E2%8F%B3%20Mengunggah...%3C%2Ftext%3E%3C%2Fsvg%3E";

    function cleanCssStyle(styleText, tagName) {
        if (!styleText || typeof styleText !== 'string') return '';
        var parts = styleText.split(';');
        var cleanRules = [];

        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].trim();
            if (!part) continue;
            var colonIdx = part.indexOf(':');
            if (colonIdx === -1) continue;

            var prop = part.substring(0, colonIdx).trim().toLowerCase();
            var val = part.substring(colonIdx + 1).trim();
            var valLower = val.toLowerCase();

            // Khusus tag p (terutama sumber paste dari MS Word): bersihkan semua style inline bawaan Word
            // (margin, padding, font-family, font-size, line-height, color, background, float, dsb).
            // Hanya pertahankan text-align jika eksplisit center atau right (bukan default left/justify).
            if (tagName === 'p') {
                if (prop === 'text-align' && (valLower === 'center' || valLower === 'right')) {
                    cleanRules.push('text-align: ' + valLower);
                }
                continue;
            }

            // 1. Discard MSO properties, expressions, script injections, and invalid Word colors
            if (prop.startsWith('mso-') || prop.startsWith('-mso-') || prop.startsWith('panose-')) continue;
            if (valLower.includes('windowtext') || valLower.includes('expression(') || valLower.includes('javascript:')) continue;

            // 2. Discard typography overrides from any external source (font-family, pt font sizes, line heights)
            if (prop === 'font-family') continue;
            if (prop === 'font-size') {
                if (valLower.includes('pt') || valLower.includes('in') || valLower.includes('cm')) continue;
                if (tagName === 'p' || tagName === 'span' || tagName === 'div') continue;
            }
            if (prop === 'line-height') {
                if (valLower === 'normal' || valLower.endsWith('%') || valLower.includes('pt') || valLower.includes('in') || valLower.includes('cm')) continue;
            }

            // 3. Discard external margins and paddings
            if (prop.startsWith('margin')) {
                if (valLower.includes('cm') || valLower.includes('pt') || valLower.includes('in') || valLower.includes('0.0001')) continue;
            }
            if (prop.startsWith('padding') && (tagName === 'p' || tagName === 'span')) {
                if (valLower.includes('cm') || valLower.includes('pt') || valLower.includes('in')) continue;
            }

            // 4. Discard Word page/tab artifacts and external positioning
            if (prop === 'tab-interval' || (prop === 'text-indent' && valLower.includes('-')) || prop === 'word-wrap' || prop === 'white-space') continue;
            if (prop === 'position' || prop === 'z-index' || prop === 'top' || prop === 'left' || prop === 'right' || prop === 'bottom') continue;

            // 5. Safe alignment
            if (prop === 'text-align') {
                if (['left', 'center', 'right', 'justify'].indexOf(valLower) !== -1) {
                    cleanRules.push('text-align: ' + valLower);
                }
                continue;
            }

            // 6. Safe vertical alignment
            if (prop === 'vertical-align') {
                if (['top', 'middle', 'bottom', 'sub', 'super', 'baseline'].indexOf(valLower) !== -1) {
                    cleanRules.push('vertical-align: ' + valLower);
                }
                continue;
            }

            // 7. Safe float
            if (prop === 'float') {
                if (['left', 'right', 'none'].indexOf(valLower) !== -1) {
                    cleanRules.push('float: ' + valLower);
                }
                continue;
            }

            // 8. Table, cell & container styling
            if (tagName === 'table' || tagName === 'td' || tagName === 'th' || tagName === 'tr' || tagName === 'div') {
                if (prop.startsWith('border') || prop.startsWith('padding') || prop.startsWith('background') || prop === 'width' || prop === 'height') {
                    cleanRules.push(prop + ': ' + val);
                    continue;
                }
            }

            // 9. Image styling
            if (tagName === 'img') {
                if (prop === 'width' || prop === 'height' || prop === 'max-width' || prop === 'display' || prop.startsWith('margin')) {
                    cleanRules.push(prop + ': ' + val);
                    continue;
                }
            }

            // 10. Safe custom text color (exclude default dark/black/grey colors that break theme)
            if (prop === 'color') {
                if (['#000000', '#000', 'black', '#111111', '#222222', '#333333', '#444444', 'rgb(0, 0, 0)', 'rgb(0,0,0)', 'rgb(34, 34, 34)', 'rgb(34,34,34)'].indexOf(valLower) === -1) {
                    cleanRules.push('color: ' + val);
                }
                continue;
            }

            // 11. Safe custom background color (exclude white/transparent that clash with dark theme)
            if (prop === 'background-color' || prop === 'background') {
                if (['transparent', '#ffffff', '#fff', 'white', 'rgb(255, 255, 255)', 'rgb(255,255,255)'].indexOf(valLower) === -1) {
                    cleanRules.push(prop + ': ' + val);
                }
                continue;
            }
        }

        return cleanRules.join('; ');
    }

    function cleanPlainText(text) {
        if (!text || typeof text !== 'string') return '';
        return text
            // Clean zero-width spaces, BOM, invisible marks, directional controls
            .replace(/[\u200B-\u200D\uFEFF\u200E\u200F\u202A-\u202E\u2060]/g, '')
            // Clean non-printable control characters (keep \r, \n, \t)
            .replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '')
            // Replace non-breaking spaces with standard space
            .replace(/\u00A0/g, ' ')
            .trim();
    }

    function cleanWordHtml(html) {
        if (!html) return '';

        var clean = html;

        // 1. Convert VML imagedata to <img> if present (e.g. Word drawing/vml images)
        clean = clean.replace(/<v:imagedata[^>]*src=["']?([^"'>\s]+)["']?[^>]*>/gi, function(match, src) {
            return '<img src="' + src + '">';
        });

        // 2. Remove VML conditional blocks and shapes completely (eliminates duplicate text from Word fallback)
        clean = clean.replace(/<v:(?:shape|shapetype|group|rect|oval|line|polyline|curve|roundrect|textbox)[\s\S]*?<\/v:(?:shape|shapetype|group|rect|oval|line|polyline|curve|roundrect|textbox)>/gi, '');
        clean = clean.replace(/<!--\[if[\s\S]*?<!\[endif\]-->/gi, '');
        clean = clean.replace(/<!\[if[\s\S]*?\]>/gi, '');
        clean = clean.replace(/<!\[endif\]>/gi, '');

        // 3. Remove Word fields and revisions
        clean = clean.replace(/<!--\[if supportFields\]>[\s\S]*?<!\[endif\]-->/gi, '');
        clean = clean.replace(/<del[^>]*class=["']?msoDel["']?[^>]*>[\s\S]*?<\/del>/gi, '');

        // 4. Remove Word reviewer comments and comment strings completely
        clean = clean.replace(/<div[^>]*style=["'][^"']*mso-element:\s*comment-list[^"']*["'][\s\S]*?<\/div>/gi, '');
        clean = clean.replace(/<div[^>]*style=["'][^"']*mso-element:\s*comment[^"']*["'][\s\S]*?<\/div>/gi, '');
        clean = clean.replace(/<div[^>]*class=["']?msocomtxt["']?[^>]*>[\s\S]*?<\/div>/gi, '');
        clean = clean.replace(/<span[^>]*class=["']?MsoCommentReference["']?[^>]*>[\s\S]*?<\/span>/gi, '');
        clean = clean.replace(/<a[^>]*class=["']?msocomanchor["']?[^>]*>[\s\S]*?<\/a>/gi, '');
        clean = clean.replace(/<a[^>]*href=["']?#_msocom_\d+["']?[^>]*>[\s\S]*?<\/a>/gi, '');
        clean = clean.replace(/<hr[^>]*class=["']?msocomoff["']?[^>]*>/gi, '');

        // 5. Remove fake list bullets and spaces inside conditional comments
        clean = clean.replace(/<!--\[if\s+!supportLists\]>[\s\S]*?<!\[endif\]-->/gi, '');
        clean = clean.replace(/<!\[if\s+!supportLists\]>[\s\S]*?<!\[endif\]>/gi, '');

        // 6. Remove all standard HTML comments (including StartFragment/EndFragment, WordPress Gutenberg comments)
        clean = clean.replace(/<!--[\s\S]*?-->/gi, '');

        // 8. Remove unwanted document structure, styles, scripts, and XML metadata
        clean = clean.replace(/<xml[\s\S]*?<\/xml>/gi, '');
        clean = clean.replace(/<style[\s\S]*?<\/style>/gi, '');
        clean = clean.replace(/<script[\s\S]*?<\/script>/gi, '');
        clean = clean.replace(/<head[\s\S]*?<\/head>/gi, '');
        clean = clean.replace(/<title[\s\S]*?<\/title>/gi, '');
        clean = clean.replace(/<meta[^>]*>/gi, '');
        clean = clean.replace(/<link[^>]*>/gi, '');
        clean = clean.replace(/<!DOCTYPE[^>]*>/gi, '');
        clean = clean.replace(/<\?xml[^>]*\?>/gi, '');

        // 9. Remove namespaced tags (e.g. <o:p>, </o:p>, <w:sdt>, etc.)
        clean = clean.replace(/<\/?\w+:[^>]*>/gi, '');

        // 10. Clean zero-width spaces, invisible characters, and control characters
        clean = clean.replace(/[\u200B-\u200D\uFEFF\u200E\u200F\u202A-\u202E\u2060]/g, '');
        clean = clean.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '');

        var container = document.createElement('div');
        container.innerHTML = clean;

        // Convert Word list paragraphs (MsoListParagraph) into semantic <ul> / <ol> lists
        var msoListItems = container.querySelectorAll('p.MsoListParagraph, p.MsoListParagraphCxSpFirst, p.MsoListParagraphCxSpMiddle, p.MsoListParagraphCxSpLast, p[style*="mso-list"]');
        if (msoListItems.length > 0) {
            var currentList = null;
            msoListItems.forEach(function(p) {
                var text = p.textContent.trim();
                var isNumbered = /^\d+[\.\)]\s*/.test(text);
                var listType = isNumbered ? 'ol' : 'ul';

                var prev = p.previousElementSibling;
                if (!prev || prev.tagName.toLowerCase() !== listType) {
                    currentList = document.createElement(listType);
                    p.parentNode.insertBefore(currentList, p);
                } else {
                    currentList = prev;
                }
                var li = document.createElement('li');
                while (p.firstChild) {
                    li.appendChild(p.firstChild);
                }
                if (isNumbered && li.firstChild && li.firstChild.nodeType === 3) {
                    li.firstChild.textContent = li.firstChild.textContent.replace(/^\s*\d+[\.\)]\s*/, '');
                }
                currentList.appendChild(li);
                p.remove();
            });
        }

        // Allowed tags definition in LeazyCMS for Summernote
        var ALLOWED_TAGS = {
            'div': true,
            'p': true,
            'h1': true, 'h2': true, 'h3': true, 'h4': true, 'h5': true, 'h6': true,
            'b': true, 'strong': true,
            'i': true, 'em': true,
            'u': true,
            's': true, 'strike': true,
            'sub': true, 'sup': true, 'small': true,
            'ul': true, 'ol': true, 'li': true,
            'br': true, 'hr': true,
            'img': true, 'a': true, 'iframe': true,
            'figcaption': true, 'figure': true,
            'blockquote': true, 'quote': true,
            'table': true, 'thead': true, 'tbody': true, 'tfoot': true,
            'tr': true, 'th': true, 'td': true,
            'caption': true, 'colgroup': true, 'col': true,
            'span': true,
            'pre': true, 'code': true
        };

        // Tags to completely discard along with their contents
        var DISCARD_TAGS = {
            'script': true, 'style': true, 'meta': true, 'link': true,
            'xml': true, 'title': true, 'head': true,
            'applet': true, 'object': true, 'form': true,
            'input': true, 'button': true, 'select': true, 'textarea': true,
            'canvas': true, 'audio': true
        };

        // Allowed attributes per tag
        var ALLOWED_ATTRS = {
            'div': ['class', 'style', 'id'],
            'p': ['class', 'style', 'align'],
            'h1': ['class', 'style', 'align'],
            'h2': ['class', 'style', 'align'],
            'h3': ['class', 'style', 'align'],
            'h4': ['class', 'style', 'align'],
            'h5': ['class', 'style', 'align'],
            'h6': ['class', 'style', 'align'],
            'a': ['href', 'target', 'title', 'rel', 'class', 'id'],
            'img': ['src', 'alt', 'title', 'class', 'style', 'id', 'data-uploading'],
            'iframe': ['src', 'frameborder', 'allowfullscreen', 'allow', 'style', 'scrolling', 'title'],
            'table': ['class', 'style', 'border', 'cellpadding', 'cellspacing', 'width', 'align'],
            'thead': ['class', 'style', 'align', 'valign'],
            'tbody': ['class', 'style', 'align', 'valign'],
            'tfoot': ['class', 'style', 'align', 'valign'],
            'tr': ['class', 'style', 'align', 'valign'],
            'th': ['class', 'style', 'colspan', 'rowspan', 'width', 'height', 'align', 'valign'],
            'td': ['class', 'style', 'colspan', 'rowspan', 'width', 'height', 'align', 'valign'],
            'caption': ['class', 'style', 'align'],
            'colgroup': ['class', 'style', 'span', 'width'],
            'col': ['class', 'style', 'span', 'width'],
            'ol': ['class', 'style', 'start', 'type'],
            'ul': ['class', 'style'],
            'li': ['class', 'style'],
            'blockquote': ['class', 'style', 'cite'],
            'quote': ['class', 'style'],
            'figure': ['class', 'style'],
            'figcaption': ['class', 'style'],
            'span': ['class', 'style'],
            'b': [], 'strong': [], 'i': [], 'em': [], 'u': [], 's': [], 'strike': [],
            'sub': [], 'sup': [], 'small': [], 'code': [], 'pre': [], 'hr': [], 'br': []
        };

        // Allowed class patterns (only standard Bootstrap & CMS classes)
        var ALLOWED_CLASS_PATTERNS = [
            /^table(?:-(?:bordered|striped|hover|sm|dark|light|responsive))?$/,
            /^thead-(?:dark|light)$/,
            /^text-(?:left|center|right|justify|muted|primary|secondary|success|danger|warning|info|dark|light)$/,
            /^float-(?:left|right|none)$/,
            /^d-(?:block|inline|inline-block|flex)$/,
            /^img-(?:fluid|thumbnail)$/,
            /^rounded(?:-(?:top|right|bottom|left|circle|pill|0))?$/,
            /^alert(?:-(?:primary|secondary|success|danger|warning|info|light|dark))?$/,
            /^badge(?:-(?:primary|secondary|success|danger|warning|info|light|dark))?$/,
            /^lead$/,
            /^blockquote-footer$/,
            /^summernote-content$/,
            /^selected-img$/
        ];

        function isClassAllowed(className) {
            if (!className) return false;
            for (var p = 0; p < ALLOWED_CLASS_PATTERNS.length; p++) {
                if (ALLOWED_CLASS_PATTERNS[p].test(className)) return true;
            }
            return false;
        }

        function sanitizeNode(node) {
            if (!node) return;

            // Clean text nodes from zero-width spaces and control characters
            if (node.nodeType === 3) {
                if (node.nodeValue) {
                    node.nodeValue = node.nodeValue
                        .replace(/[\u200B-\u200D\uFEFF\u200E\u200F\u202A-\u202E\u2060]/g, '')
                        .replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '');
                }
                return;
            }

            if (node.nodeType === 1) {
                var tagName = node.tagName.toLowerCase();

                // 1. Discard non-allowed dangerous / metadata nodes
                if (DISCARD_TAGS[tagName]) {
                    if (node.parentNode) node.parentNode.removeChild(node);
                    return;
                }

                // 2. Remove Word comment elements & bookmark anchors
                if (node.id && (/^(?:_com_|_msocom_)/i.test(node.id))) {
                    if (node.parentNode) node.parentNode.removeChild(node);
                    return;
                }
                if (tagName === 'a') {
                    var nameAttr = node.getAttribute('name') || '';
                    var hrefAttr = node.getAttribute('href') || '';
                    if (/^(?:_GoBack|_Toc|_Hlk)/i.test(nameAttr) || /^#_msocom_/i.test(hrefAttr)) {
                        if (node.parentNode) node.parentNode.removeChild(node);
                        return;
                    }
                }

                // 3. Unwrap Google Docs wrapper element (<b id="docs-internal-guid-..."> or <span id="docs-internal-guid-...">)
                if (node.id && node.id.indexOf('docs-internal-guid') !== -1) {
                    var parent = node.parentNode;
                    if (parent) {
                        var children = Array.from(node.childNodes);
                        for (var g = 0; g < children.length; g++) {
                            parent.insertBefore(children[g], node);
                            sanitizeNode(children[g]);
                        }
                        parent.removeChild(node);
                        return;
                    }
                }

                // 4. Word Section wrapper <div>: unwrap if it is Word's outer page wrapper (WordSection1)
                if (tagName === 'div' && node.className && /^wordsection\d*$/i.test(node.className.trim())) {
                    var parent = node.parentNode;
                    if (parent) {
                        var children = Array.from(node.childNodes);
                        for (var c = 0; c < children.length; c++) {
                            parent.insertBefore(children[c], node);
                            sanitizeNode(children[c]);
                        }
                        parent.removeChild(node);
                        return;
                    }
                }

                // 5. If tag is NOT in ALLOWED_TAGS, unwrap it (preserve inner text & elements)
                if (!ALLOWED_TAGS[tagName]) {
                    var parent = node.parentNode;
                    if (parent) {
                        var children = Array.from(node.childNodes);
                        for (var c = 0; c < children.length; c++) {
                            parent.insertBefore(children[c], node);
                            sanitizeNode(children[c]);
                        }
                        parent.removeChild(node);
                        return;
                    }
                }

                // 6. Convert styled <span> to semantic formatting tags (b, i, u, s, sup, sub)
                if (tagName === 'span' && node.style) {
                    var s = node.style;
                    var isBold = (s.fontWeight === 'bold' || parseInt(s.fontWeight, 10) >= 700);
                    var isItalic = (s.fontStyle === 'italic');
                    var isUnderline = (s.textDecoration && s.textDecoration.indexOf('underline') !== -1);
                    var isStrike = (s.textDecoration && s.textDecoration.indexOf('line-through') !== -1);
                    var isSuper = (s.verticalAlign === 'super');
                    var isSub = (s.verticalAlign === 'sub');

                    if (isBold || isItalic || isUnderline || isStrike || isSuper || isSub) {
                        var wrapper = null;
                        var target = null;
                        function addWrap(tag) {
                            var el = document.createElement(tag);
                            if (!wrapper) {
                                wrapper = el;
                                target = el;
                            } else {
                                target.appendChild(el);
                                target = el;
                            }
                        }
                        if (isBold) addWrap('strong');
                        if (isItalic) addWrap('em');
                        if (isUnderline) addWrap('u');
                        if (isStrike) addWrap('s');
                        if (isSuper) addWrap('sup');
                        if (isSub) addWrap('sub');

                        while (node.firstChild) {
                            target.appendChild(node.firstChild);
                        }
                        node.appendChild(wrapper);
                        s.fontWeight = '';
                        s.fontStyle = '';
                        s.textDecoration = '';
                        s.verticalAlign = '';
                    }
                }

                // 7. Clean attributes
                var allowedList = ALLOWED_ATTRS[tagName] || [];
                var attrs = Array.from(node.attributes);

                for (var i = 0; i < attrs.length; i++) {
                    var attrName = attrs[i].name.toLowerCase();
                    var attrVal = attrs[i].value;

                    // Remove on* event handlers (XSS protection)
                    if (attrName.startsWith('on')) {
                        node.removeAttribute(attrs[i].name);
                        continue;
                    }

                    // Remove namespaced attributes (v:*, o:*, w:*, m:*, x:*, xmlns:*, mso-*, data-react*, etc.)
                    if (attrName.includes(':') || attrName.startsWith('xmlns') || attrName.startsWith('mso-') || attrName === 'v:shapes' || attrName.startsWith('data-react') || attrName.startsWith('data-v-') || attrName.startsWith('ng-')) {
                        node.removeAttribute(attrs[i].name);
                        continue;
                    }

                    // Remove attributes not in the allowed list for this tag
                    if (allowedList.indexOf(attrName) === -1) {
                        node.removeAttribute(attrs[i].name);
                        continue;
                    }

                    // Tag-specific attribute sanitization
                    if (attrName === 'class') {
                        var classes = attrVal.split(/\s+/).filter(function(cls) {
                            return isClassAllowed(cls);
                        });
                        if (classes.length > 0) {
                            node.setAttribute('class', classes.join(' '));
                        } else {
                            node.removeAttribute('class');
                        }
                    } else if (attrName === 'style') {
                        var cleanedStyle = cleanCssStyle(attrVal, tagName);
                        if (cleanedStyle) {
                            node.setAttribute('style', cleanedStyle);
                        } else {
                            node.removeAttribute('style');
                        }
                    } else if (attrName === 'href') {
                        if (attrVal.trim().toLowerCase().startsWith('javascript:')) {
                            node.removeAttribute('href');
                        }
                    } else if (attrName === 'id') {
                        if (/^(?:_com_|_msocom_|_GoBack|docs-internal-guid|div-gpt-ad|post-|attachment_)/i.test(attrVal)) {
                            node.removeAttribute('id');
                        }
                    } else if (attrName === 'align') {
                        var al = attrVal.trim().toLowerCase();
                        if (tagName === 'p') {
                            if (al === 'center' || al === 'right') {
                                node.setAttribute('align', al);
                            } else {
                                node.removeAttribute('align');
                            }
                        } else if (['left', 'center', 'right', 'justify'].indexOf(al) === -1) {
                            node.removeAttribute('align');
                        }
                    }
                }

                // 8. Enforce LeazyCMS iframe rules
                if (tagName === 'iframe') {
                    node.removeAttribute('width');
                    node.removeAttribute('height');
                    node.setAttribute('style', 'width:100%;height:500px;');
                }

                // 9. Unwrap empty span tags
                if (tagName === 'span' && node.attributes.length === 0) {
                    var parentSpan = node.parentNode;
                    if (parentSpan) {
                        var children = Array.from(node.childNodes);
                        for (var s = 0; s < children.length; s++) {
                            parentSpan.insertBefore(children[s], node);
                            sanitizeNode(children[s]);
                        }
                        parentSpan.removeChild(node);
                        return;
                    }
                }

                // Recurse over child nodes
                var childNodes = Array.from(node.childNodes);
                for (var j = 0; j < childNodes.length; j++) {
                    sanitizeNode(childNodes[j]);
                }
            }
        }

        var rootNodes = Array.from(container.childNodes);
        for (var k = 0; k < rootNodes.length; k++) {
            sanitizeNode(rootNodes[k]);
        }

        // 10. Clean empty paragraphs / divs at the beginning and end
        var first = container.firstElementChild;
        while (first && (first.tagName.toLowerCase() === 'p' || first.tagName.toLowerCase() === 'div') && (!first.textContent.trim() && !first.querySelector('img, iframe'))) {
            var next = first.nextElementSibling;
            first.remove();
            first = next;
        }
        var last = container.lastElementChild;
        while (last && (last.tagName.toLowerCase() === 'p' || last.tagName.toLowerCase() === 'div') && (!last.textContent.trim() && !last.querySelector('img, iframe'))) {
            var prev = last.previousElementSibling;
            last.remove();
            last = prev;
        }

        // 11. Pembersihan style pada seluruh tag p hasil paste MS Word
        container.querySelectorAll('p').forEach(function(p) {
            var styleAttr = p.getAttribute('style');
            if (styleAttr) {
                var cleanedPStyle = cleanCssStyle(styleAttr, 'p');
                if (cleanedPStyle) {
                    p.setAttribute('style', cleanedPStyle);
                } else {
                    p.removeAttribute('style');
                }
            }
            var alignAttr = p.getAttribute('align');
            if (alignAttr && (alignAttr.toLowerCase() === 'left' || alignAttr.toLowerCase() === 'justify')) {
                p.removeAttribute('align');
            }
        });

        return container.innerHTML;
    }

    var cleanPastedHtml = cleanWordHtml;

    function normalizeClipboardFile(file) {
        if (!file) return file;
        var name = file.name || '';
        if (!name || name === 'blob' || /^image\.(png|jpe?g|webp|gif)$/i.test(name)) {
            var ext = file.type ? (file.type.split('/')[1] || 'png') : 'png';
            if (ext === 'jpeg') ext = 'jpg';
            var rand = Math.random().toString(36).substring(2, 7);
            var timestamp = new Date().toISOString().replace(/\D/g, '').slice(0, 14);
            var newName = 'screenshot_' + timestamp + '_' + rand + '.' + ext;
            try {
                return new File([file], newName, { type: file.type, lastModified: Date.now() });
            } catch(e) {
                return file;
            }
        }
        return file;
    }

    function createImagePreloaderNode(file, tempId) {
        var previewUrl = '';
        try {
            previewUrl = URL.createObjectURL(file);
        } catch(err) {
            previewUrl = '';
        }
        var imgOrPlaceholder = previewUrl 
            ? '<img src="' + previewUrl + '" alt="Mengunggah..." />' 
            : '<div style="width: 180px; height: 100px; display: flex; align-items: center; justify-content: center; background: #e9ecef;"><i class="fa fa-picture-o fa-2x text-muted"></i></div>';

        var preloaderHtml = '<span id="' + tempId + '" class="sn-image-preloader" contenteditable="false">' +
            imgOrPlaceholder +
            '<span class="sn-preloader-badge"><i class="fa fa-circle-o-notch fa-spin text-white"></i> <span>Mengunggah...</span></span>' +
            '</span>';

        return { $node: $(preloaderHtml), previewUrl: previewUrl };
    }

    function getFileCacheKey(file, base64Src) {
        if (base64Src) {
            var len = base64Src.length;
            if (len < 500) return base64Src;
            var mid = Math.floor(len / 2);
            return 'b64_' + len + '_' + base64Src.substring(0, 80) + '_' + base64Src.substring(mid, mid + 80) + '_' + base64Src.substring(len - 80);
        }
        if (file) {
            return 'file_' + file.size + '_' + file.type + '_' + (file.name || '');
        }
        return null;
    }

    var base64UploadCache = {};

    function uploadSummernoteImage(file, successCallback, errorCallback, base64Src) {
        var cacheKey = getFileCacheKey(file, base64Src);

        if (cacheKey && base64UploadCache[cacheKey]) {
            var cached = base64UploadCache[cacheKey];
            if (typeof cached === 'string') {
                if (typeof successCallback === 'function') successCallback(cached);
                return Promise.resolve(cached);
            } else if (cached && typeof cached.then === 'function') {
                return cached.then(function(url) {
                    if (url && typeof successCallback === 'function') successCallback(url);
                    return url;
                });
            }
        }

        let formData = new FormData();
        formData.append('file', file);
        formData.append('_token', '{{ csrf_token() }}');
        @if(isset($edit) && isset($edit->post_id))
            formData.append('post', '{{ $edit->post_id }}');
        @elseif(isset($post) && isset($post->id))
            formData.append('post', '{{ $post->id }}');
        @endif

        var promise = $.ajax({
            url: "{{ route('upload_image_summernote') }}",
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false
        }).then(function(res) {
            if (res && res.status === 'success' && res.url) {
                if (cacheKey) base64UploadCache[cacheKey] = res.url;
                if (typeof successCallback === 'function') successCallback(res.url);
                return res.url;
            } else {
                if (cacheKey) delete base64UploadCache[cacheKey];
                if (typeof errorCallback === 'function') errorCallback(res);
            }
        }, function(err) {
            if (cacheKey) delete base64UploadCache[cacheKey];
            if (typeof errorCallback === 'function') errorCallback(err);
        });

        if (cacheKey) {
            base64UploadCache[cacheKey] = promise;
        }

        return promise;
    }

    var _tblStyleTarget = { table: null, tr: null, td: null };
    // Pakai var (bukan let/const) di level teratas: script ini dijalankan ulang saat
    // navigasi wire:navigate, dan let/const global yang dideklarasi ulang membuat
    // seluruh script gagal (SyntaxError) sehingga summernote tidak diinisialisasi.
    var currentImage = null;

    $(document).ready(function () {
        $(document).on('mousedown', '.note-editable img', function () {
            $('.note-editable img').removeClass('selected-img');
            $(this).addClass('selected-img');
            currentImage = $(this);
        });

        $('form').on('submit', function (e) {
            if ($('#editor').length) {
                if ($('.sn-image-preloader').length) {
                    e.preventDefault();
                    if (typeof notif === 'function') {
                        notif('Harap tunggu, gambar masih dalam proses upload!', 'warning');
                    } else {
                        kabari('Harap tunggu, gambar masih dalam proses upload!', 'warning');
                    }
                    return false;
                }
                var code = $('#editor').summernote('code');
                if (code) {
                    var needsUpdate = false;
                    var cleanCode = code;
                    if (cleanCode.includes('sn-image-preloader')) {
                        cleanCode = cleanCode.replace(/<span[^>]*class=["'][^"']*sn-image-preloader[^"']*["'][^>]*>[\s\S]*?<\/span>/gi, '');
                        needsUpdate = true;
                    }
                    if (cleanCode.includes('data:image/')) {
                        cleanCode = cleanCode
                            .replace(/<img[^>]*src=["']data:image\/svg\+xml[^"']*["'][^>]*\/?>/gi, '')
                            .replace(/<img[^>]*src=["']data:image\/[^"']+["'][^>]*\/?>/gi, '');
                        needsUpdate = true;
                    }
                    if (cleanCode.includes('<iframe')) {
                        var tempDiv = document.createElement('div');
                        tempDiv.innerHTML = cleanCode;
                        var iframes = tempDiv.querySelectorAll('iframe');
                        if (iframes.length) {
                            iframes.forEach(function(ifr) {
                                ifr.removeAttribute('width');
                                ifr.removeAttribute('height');
                                if (!ifr.getAttribute('style')) {
                                    ifr.setAttribute('style', 'width:100%;height:500px;');
                                } else {
                                    ifr.style.width = '100%';
                                    ifr.style.height = '500px';
                                }
                            });
                            cleanCode = tempDiv.innerHTML;
                            needsUpdate = true;
                        }
                    }
                    if (needsUpdate) {
                        $('#editor').summernote('code', cleanCode);
                    }
                }
            }
        });

        let firstRequest = true;

        function aiButton(context) {
            var ui = $.summernote.ui;
            return ui.button({
                contents: '<i class="note-icon-magic"></i> AI Generate',
                tooltip: 'Generate Artikel dengan AI',
                click: function () {
                    $('#btnGenerateAI').removeAttr('disabled');
                    $('#btnGenerateAI').text('Generate');
                    var myModal = new bootstrap.Modal(document.getElementById('aiModal'));
                    myModal.show();
                }
            }).render();
        }
        $('#btnGenerateAI').on('click', async function () {
            let prompt = $('#aiPrompt').val().trim();
            if (!prompt) {
                kabari("Masukkan prompt terlebih dahulu!", 'warning');
                return;
            } else {
                $('#btnGenerateAI').attr('disabled', true);
                $('#btnGenerateAI').text('Generating...');
            }

            let current = $('#editor').summernote('code');

            if (!firstRequest) {
                current += "<br><br>";
                $('#editor').summernote('code', current);
            }
            firstRequest = false;

            const resp = await puter.ai.chat(prompt, {
                model: 'gpt-4o-mini',
                stream: true
            });

            let carry = "";
            for await (const part of resp) {
                if (part?.text) {
                    carry += part.text;
                    if ((carry.match(/\*\*/g) || []).length % 2 === 0) {
                        let processed = carry
                            .replaceAll('\n', '<br>')
                            .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>');
                        current += processed;
                        $('#editor').summernote('code', current);
                        carry = "";
                    }
                }
            }

            if (carry) {
                let processed = carry
                    .replaceAll('\n', '<br>')
                    .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>');
                current += processed;
                $('#editor').summernote('code', current);
                updateSummernoteCounter();
            }
            $('#aiModal').hide();
            $('.modal-backdrop').hide();
            
            updateSummernoteCounter();
        });

        let defaultPlaceholder = 'Tuliskan keterangan tentang {{ current_module()->datatable->data_title }} disini...';
        let initialTitle = $('[name="title"]').val();
        let initPlaceholder = initialTitle ? 'Tuliskan keterangan tentang ' + initialTitle + ' disini...' : defaultPlaceholder;

        function setSummernoteEditable(editable) {
            var $sn = (window.currentSummernoteObj && window.currentSummernoteObj.context) ? window.currentSummernoteObj.context : $('#editor');
            if ($sn && $sn.length && typeof $sn.summernote === 'function') {
                try {
                    $sn.summernote(editable ? 'enable' : 'disable');
                } catch(e) {}
            }
        }

        function updateSummernoteCounter() {
            var $editor = $('#editor');
            if (!$editor.length) return;

            var $noteEditor = $editor.next('.note-editor');
            var text = '';

            if ($noteEditor.length && $noteEditor.hasClass('codeview')) {
                var codeText = $noteEditor.find('.note-codable').val() || '';
                var temp = document.createElement('div');
                temp.innerHTML = codeText;
                text = temp.innerText || temp.textContent || '';
            } else if ($noteEditor.length && $noteEditor.find('.note-editable').length) {
                var $editable = $noteEditor.find('.note-editable');
                text = $editable[0].innerText || $editable[0].textContent || '';
            } else {
                var code = $editor.val() || '';
                var temp = document.createElement('div');
                temp.innerHTML = code;
                text = temp.innerText || temp.textContent || '';
            }

            // Clean up zero-width spaces and control chars
            var cleanText = text.replace(/[\u200B-\u200D\uFEFF]/g, '').trim();

            if (!cleanText || cleanText === '\n') {
                $('#sn-word-count').text('0');
                $('#sn-char-count').text('0');
                $('#sn-char-no-space-count').text('0');
                $('#sn-reading-time').text('0');
                return;
            }

            var totalChars = cleanText.length;
            var charsNoSpace = cleanText.replace(/\s+/g, '').length;
            var words = cleanText.split(/\s+/).filter(function (w) { return w.length > 0; });
            var wordCount = words.length;
            var readingTime = wordCount > 0 ? Math.ceil(wordCount / 200) : 0;

            $('#sn-word-count').text(wordCount.toLocaleString('id-ID'));
            $('#sn-char-count').text(totalChars.toLocaleString('id-ID'));
            $('#sn-char-no-space-count').text(charsNoSpace.toLocaleString('id-ID'));
            $('#sn-reading-time').text(readingTime);
        }

        $("#editor").summernote({
            placeholder: initPlaceholder,
            height: 600,
            codeviewFilter: true,
            codeviewIframeFilter: false,
            disableDragAndDrop: true,
            callbacks: {
                onInit: function (context) {
                    var ctx = context || (window.currentSummernoteObj && window.currentSummernoteObj.context ? window.currentSummernoteObj.context.data('summernote') : $('#editor').data('summernote'));
                    if (ctx && ctx.modules && ctx.modules.video) {
                        var videoModule = ctx.modules.video;
                        videoModule.createVideoNode = function (url) {
                            return createCustomVideoNode(url);
                        };
                        videoModule.insertVideo = function (url) {
                            var $node = this.createVideoNode(url);
                            if ($node) {
                                sanitizeVideoIframe($node);
                                ctx.invoke('editor.insertNode', $node[0]);

                                var pNode = document.createElement('p');
                                pNode.innerHTML = '<br>';
                                ctx.invoke('editor.insertNode', pNode);
                            }
                        };
                    }

                    var $editor = $('#editor');
                    var $noteEditor = $editor.next('.note-editor');
                    if ($noteEditor.length && !$noteEditor.find('.note-counter-bar').length) {
                        var counterHtml = `
                            <div class="note-counter-bar d-flex justify-content-between align-items-center px-3 py-1 bg-light border-top" style="font-size: 12px; color: #6c757d; user-select: none;">
                                <div class="d-flex align-items-center flex-wrap">
                                    <span class="mr-3 sn-stat-words"><i class="fa fa-file-text-o mr-1"></i> <strong id="sn-word-count">0</strong> Kata</span>
                                    <span class="mr-3 sn-stat-chars"><i class="fa fa-font mr-1"></i> <strong id="sn-char-count">0</strong> Karakter</span>
                                    <span class="mr-3 sn-stat-chars-nospace text-muted">(<strong id="sn-char-no-space-count">0</strong> tanpa spasi)</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="sn-stat-reading-time"><i class="fa fa-clock-o mr-1"></i> Estimasi baca: ~<strong id="sn-reading-time">0</strong> menit</span>
                                </div>
                            </div>
                        `;
                        var $statusbar = $noteEditor.find('.note-statusbar');
                        if ($statusbar.length) {
                            $statusbar.before(counterHtml);
                        } else {
                            $noteEditor.append(counterHtml);
                        }
                    }

                    var ctxCari = $editor.data('summernote');
                    if (ctxCari && window.pasangCariEditor) window.pasangCariEditor(ctxCari);

                    // MutationObserver for iframes to enforce style="width:100%;height:500px;" and no width/height attributes
                    var $editable = $noteEditor.find('.note-editable');
                    if ($editable.length && window.MutationObserver) {
                        var iframeObserver = new MutationObserver(function (mutations) {
                            mutations.forEach(function (mutation) {
                                if (mutation.addedNodes) {
                                    mutation.addedNodes.forEach(function (node) {
                                        if (node.nodeType === 1) {
                                            var $iframes = $(node).is('iframe') ? $(node) : $(node).find('iframe');
                                            $iframes.each(function () {
                                                sanitizeVideoIframe($(this));
                                            });
                                        }
                                    });
                                }
                            });
                        });
                        iframeObserver.observe($editable[0], { childList: true, subtree: true });
                    }

                    // Capture-phase paste listener on $editable to flag paste events before Summernote's internal modules run
                    if ($editable.length) {
                        $editable[0].addEventListener('paste', function (e) {
                            var cd = e.clipboardData || window.clipboardData;
                            if (!cd) return;
                            var hasImg = false;
                            if (cd.files && cd.files.length > 0) {
                                for (var i = 0; i < cd.files.length; i++) {
                                    if (cd.files[i].type && cd.files[i].type.startsWith('image/')) {
                                        hasImg = true;
                                        break;
                                    }
                                }
                            }
                            if (!hasImg && cd.items && cd.items.length > 0) {
                                for (var j = 0; j < cd.items.length; j++) {
                                    if (cd.items[j].type && cd.items[j].type.startsWith('image/')) {
                                        hasImg = true;
                                        break;
                                    }
                                }
                            }
                            if (hasImg) {
                                window.isSummernotePasting = true;
                                window.lastSummernotePasteTime = Date.now();
                            }
                        }, true);
                    }

                    updateSummernoteCounter();
                },
                onKeyup: function () {
                    updateSummernoteCounter();
                },
                onChange: function (contents, $editable) {
                    updateSummernoteCounter();
                    if ($editable && $editable.length) {
                        $editable.find('iframe').each(function() {
                            var $ifr = $(this);
                            if ($ifr.is('[width]') || $ifr.is('[height]')) {
                                sanitizeVideoIframe($ifr);
                            }
                        });

                        $editable.find('img[src^="data:image/"], img[src^="file://"]').each(function() {
                            var $img = $(this);
                            var src = $img.attr('src');
                            if (src.includes('svg+xml') || $img.attr('data-uploading')) return;

                            if (src.startsWith('data:image/')) {
                                $img.attr('data-uploading', '1');
                                setSummernoteEditable(false);
                                try {
                                    var fileObj = dataURLtoFile(src, 'img_' + Math.random().toString(36).substr(2, 7));
                                    uploadSummernoteImage(fileObj, function(uploadedUrl) {
                                        $img.attr('src', uploadedUrl)
                                            .removeAttr('data-uploading')
                                            .removeAttr('height')
                                            .removeAttr('width')
                                            .css({ height: '', width: '' });
                                        setSummernoteEditable(true);
                                    }, function() {
                                        $img.remove();
                                        setSummernoteEditable(true);
                                    }, src);
                                } catch(e) {
                                    $img.remove();
                                    setSummernoteEditable(true);
                                }
                            } else {
                                $img.remove();
                            }
                        });
                    }
                },

                onPaste: function (e) {
                    var now = Date.now();
                    if (window.isSummernotePastingInProgress && (now - (window.lastSummernotePasteStartTime || 0) < 250)) {
                        if (e && e.preventDefault) e.preventDefault();
                        var ev = e.originalEvent || e;
                        if (ev && ev.preventDefault) ev.preventDefault();
                        return;
                    }
                    window.isSummernotePastingInProgress = true;
                    window.lastSummernotePasteStartTime = now;
                    setTimeout(function() { window.isSummernotePastingInProgress = false; }, 300);

                    // Mencegah aksi paste bawaan browser sepenuhnya agar konten kotor tidak tertempel
                    if (e && e.preventDefault) e.preventDefault();
                    var event = e.originalEvent || e;
                    if (event && event.preventDefault) event.preventDefault();
                    if (e && e.stopPropagation) e.stopPropagation();
                    if (event && event.stopPropagation) event.stopPropagation();
                    if (e && e.stopImmediatePropagation) e.stopImmediatePropagation();
                    if (event && event.stopImmediatePropagation) event.stopImmediatePropagation();

                    var clipboardData = event.clipboardData || window.clipboardData;
                    if (!clipboardData) return;

                    var html = clipboardData.getData('text/html') || '';
                    var rtf = clipboardData.getData('text/rtf') || '';
                    var plainText = clipboardData.getData('text/plain') || '';
                    var files = clipboardData.files;
                    var items = clipboardData.items;

                    var $target = (window.currentSummernoteObj && window.currentSummernoteObj.context) ? window.currentSummernoteObj.context : ($('#editor').length ? $('#editor') : $(this));

                    // Periksa apakah terdapat file gambar dari clipboard (screenshot / file)
                    var imageFiles = [];
                    if (files && files.length > 0) {
                        for (var f = 0; f < files.length; f++) {
                            if (files[f].type && files[f].type.startsWith('image/')) {
                                imageFiles.push(normalizeClipboardFile(files[f]));
                            }
                        }
                    } else if (items && items.length > 0) {
                        for (var it = 0; it < items.length; it++) {
                            if (items[it].type && items[it].type.startsWith('image/')) {
                                var blob = items[it].getAsFile();
                                if (blob) imageFiles.push(normalizeClipboardFile(blob));
                            }
                        }
                    }

                    var hasHtmlImages = /<img[^>]*>|data:image\/|file:\/\//i.test(html);
                    var rtfImages = extractImagesFromRtf(rtf);
                    var hasRtfImages = rtfImages.length > 0;
                    var hasTables = /<table[^>]*>[\s\S]*?<\/table>/i.test(html);
                    var isWordHtml = /class="?Mso|xmlns:o=|xmlns:w=|progid:Word\.|style="[^"]*mso-|<!--\[if\s+gte\s+mso/i.test(html);

                    // KASUS 1: Pure Image Paste (Screenshot, Snipping Tool, Salin File Gambar)
                    if ((!html || html.trim().length === 0) && imageFiles.length > 0) {
                        window.isSummernotePasting = true;
                        window.lastSummernotePasteTime = Date.now();

                        var pureUploadPromises = imageFiles.map(function(imgFile) {
                            var tempId = 'sn-img-preload-' + Math.random().toString(36).substring(2, 9);
                            var preloaderObj = createImagePreloaderNode(imgFile, tempId);
                            $target.summernote('insertNode', preloaderObj.$node[0]);

                            return new Promise(function(resolve) {
                                uploadSummernoteImage(imgFile, function(uploadedUrl) {
                                    var $newImg = $('<img>').attr('src', uploadedUrl);
                                    var $ph = $('#' + tempId);
                                    if ($ph.length) {
                                        $ph.replaceWith($newImg);
                                    } else {
                                        $target.summernote('insertNode', $newImg[0]);
                                    }
                                    if (preloaderObj.previewUrl) {
                                        try { URL.revokeObjectURL(preloaderObj.previewUrl); } catch(e) {}
                                    }
                                    resolve(uploadedUrl);
                                }, function() {
                                    var $ph = $('#' + tempId);
                                    if ($ph.length) $ph.remove();
                                    if (preloaderObj.previewUrl) {
                                        try { URL.revokeObjectURL(preloaderObj.previewUrl); } catch(e) {}
                                    }
                                    if (typeof notif === 'function') {
                                        notif('Gagal mengunggah gambar!', 'error');
                                    }
                                    resolve(null);
                                });
                            });
                        });

                        Promise.all(pureUploadPromises).then(function() {
                            updateSummernoteCounter();
                            setTimeout(function() { window.isSummernotePasting = false; }, 300);
                        }).catch(function() {
                            updateSummernoteCounter();
                            setTimeout(function() { window.isSummernotePasting = false; }, 300);
                        });
                        return;
                    }

                    // KASUS 2: Konten Word / HTML yang memiliki Gambar, Tabel, atau Format Dokumen Word
                    if (html && (hasHtmlImages || hasRtfImages || imageFiles.length > 0 || hasTables || isWordHtml)) {
                        window.isSummernotePasting = true;
                        window.isPastingHtml = true;
                        window.lastSummernotePasteTime = Date.now();

                        var cleanedHtml = cleanWordHtml(html);
                        var tempContainer = document.createElement('div');
                        tempContainer.innerHTML = cleanedHtml;
                        var imgElements = tempContainer.querySelectorAll('img');

                        function pasteFinalHtml() {
                            tempContainer.querySelectorAll('img').forEach(function(img) {
                                img.removeAttribute('height');
                                img.removeAttribute('width');
                                img.style.height = '';
                                img.style.width = '';
                            });
                            tempContainer.querySelectorAll('p').forEach(function(p) {
                                var styleAttr = p.getAttribute('style');
                                if (styleAttr) {
                                    var cleanedPStyle = cleanCssStyle(styleAttr, 'p');
                                    if (cleanedPStyle) {
                                        p.setAttribute('style', cleanedPStyle);
                                    } else {
                                        p.removeAttribute('style');
                                    }
                                }
                                var alignAttr = p.getAttribute('align');
                                if (alignAttr && (alignAttr.toLowerCase() === 'left' || alignAttr.toLowerCase() === 'justify')) {
                                    p.removeAttribute('align');
                                }
                            });
                            var finalCleanHtml = tempContainer.innerHTML;
                            setSummernoteEditable(true);
                            $target.summernote('pasteHTML', finalCleanHtml);
                            updateSummernoteCounter();
                            setTimeout(function() {
                                window.isSummernotePasting = false;
                                window.isPastingHtml = false;
                            }, 300);
                        }

                        var pendingUploads = [];
                        var fileImgIndex = 0;

                        imgElements.forEach(function(imgEl) {
                            var src = imgEl.getAttribute('src') || '';

                            if (src.startsWith('data:image/')) {
                                try {
                                    var fileObj = dataURLtoFile(src, 'word_img_' + Math.random().toString(36).substr(2, 7));
                                    pendingUploads.push({ imgEl: imgEl, fileObj: fileObj, cacheSrc: src });
                                } catch(err) {
                                    imgEl.remove();
                                }
                            } else if (src.startsWith('file://') || src.includes('file:///')) {
                                var fileObj = null;
                                var cacheSrc = null;

                                if (rtfImages && rtfImages[fileImgIndex]) {
                                    cacheSrc = rtfImages[fileImgIndex];
                                    fileObj = dataURLtoFile(cacheSrc, 'word_img_' + Math.random().toString(36).substr(2, 7));
                                } else if (imageFiles && imageFiles[fileImgIndex]) {
                                    fileObj = imageFiles[fileImgIndex];
                                }

                                fileImgIndex++;

                                if (fileObj) {
                                    pendingUploads.push({ imgEl: imgEl, fileObj: fileObj, cacheSrc: cacheSrc });
                                } else {
                                    imgEl.remove();
                                }
                            }
                        });

                        if (pendingUploads.length > 0) {
                            setSummernoteEditable(false);
                            var totalImgs = pendingUploads.length;
                            var completedImgs = 0;
                            var uploadPromises = [];

                            $('#word-paste-progress').remove();
                            var $progressAlert = $('<div id="word-paste-progress" class="alert alert-info d-flex align-items-center justify-content-between mb-2 py-2 px-3" style="font-size: 13px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">' +
                                '<div><i class="fa fa-spinner fa-spin mr-2 text-primary"></i> <span id="word-paste-progress-text">Mengonversi & mengunggah <b>0 / ' + totalImgs + '</b> gambar dari MS Word...</span></div>' +
                                '<div class="progress" style="width: 140px; height: 10px; margin: 0; border-radius: 5px;"><div id="word-paste-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 0%;"></div></div>' +
                                '</div>');

                            var $targetEditor = $target.next('.note-editor').length ? $target.next('.note-editor') : $('.note-editor').first();
                            if ($targetEditor.length) {
                                $targetEditor.before($progressAlert);
                            }

                            function updateProgress() {
                                completedImgs++;
                                var percent = Math.round((completedImgs / totalImgs) * 100);
                                $('#word-paste-progress-bar').css('width', percent + '%');
                                $('#word-paste-progress-text').html('Mengonversi & mengunggah <b>' + completedImgs + ' / ' + totalImgs + '</b> gambar dari MS Word...');
                            }

                            pendingUploads.forEach(function(item) {
                                var promise = new Promise(function(resolve) {
                                    uploadSummernoteImage(item.fileObj, function(uploadedUrl) {
                                        item.imgEl.setAttribute('src', uploadedUrl);
                                        item.imgEl.removeAttribute('height');
                                        item.imgEl.removeAttribute('width');
                                        item.imgEl.style.height = '';
                                        item.imgEl.style.width = '';
                                        updateProgress();
                                        resolve();
                                    }, function() {
                                        item.imgEl.remove();
                                        updateProgress();
                                        resolve();
                                    }, item.cacheSrc);
                                });
                                uploadPromises.push(promise);
                            });

                            Promise.all(uploadPromises).then(function() {
                                $('#word-paste-progress').removeClass('alert-info').addClass('alert-success').html('<i class="fa fa-check-circle mr-2 text-success"></i> <b>' + totalImgs + ' gambar dari MS Word berhasil dikonversi & diunggah!</b>');
                                setTimeout(function() {
                                    $('#word-paste-progress').fadeOut(400, function() { $(this).remove(); });
                                }, 3000);

                                if (typeof notif === 'function') {
                                    notif(totalImgs + ' gambar dari Word berhasil dikonversi & diunggah!', 'success');
                                }

                                pasteFinalHtml();
                            }).catch(function() {
                                $('#word-paste-progress').fadeOut(300, function() { $(this).remove(); });
                                pasteFinalHtml();
                            });
                        } else {
                            pasteFinalHtml();
                        }
                        return;
                    }

                    // KASUS 3: Teks Murni / Konten Standar (Mode Cerdas: Pertahankan Teks Bersih yang sudah di-clear)
                    var textToClean = plainText;
                    if (!textToClean || textToClean.trim().length === 0) {
                        if (html && html.trim().length > 0) {
                            var tempDiv = document.createElement('div');
                            tempDiv.innerHTML = html;
                            textToClean = tempDiv.textContent || tempDiv.innerText || '';
                        }
                    }

                    if (textToClean && textToClean.trim().length > 0) {
                        window.isSummernotePasting = true;
                        window.lastSummernotePasteTime = Date.now();

                        var cleanText = cleanPlainText(textToClean);
                        var htmlResult = '';

                        function escapeHtml(str) {
                            return str
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;')
                                .replace(/"/g, '&quot;')
                                .replace(/'/g, '&#039;');
                        }

                        if (!cleanText.includes('\n')) {
                            htmlResult = escapeHtml(cleanText);
                        } else {
                            var paragraphs = cleanText.split(/\r?\n\r?\n+/);
                            for (var p = 0; p < paragraphs.length; p++) {
                                var trimmedP = paragraphs[p].trim();
                                if (trimmedP.length > 0) {
                                    var withBreaks = escapeHtml(trimmedP).replace(/\r?\n/g, '<br>');
                                    htmlResult += '<p>' + withBreaks + '</p>';
                                }
                            }
                            if (!htmlResult) {
                                htmlResult = '<p><br></p>';
                            }
                        }

                        $target.summernote('pasteHTML', htmlResult);
                        updateSummernoteCounter();
                        setTimeout(function() { window.isSummernotePasting = false; }, 300);
                        return;
                    }
                },

                onImageUpload: function(files) {
                    if (window.isSummernotePasting || window.isPastingHtml || (Date.now() - (window.lastSummernotePasteTime || 0) < 1500)) return;
                    if (files && files.length > 0) {
                        var $target = (window.currentSummernoteObj && window.currentSummernoteObj.context) ? window.currentSummernoteObj.context : ($(this).length ? $(this) : $('#editor'));
                        var uploadPromises = [];
                        for (var i = 0; i < files.length; i++) {
                            (function(file) {
                                var tempId = 'sn-img-preload-' + Math.random().toString(36).substring(2, 9);
                                var preloaderObj = createImagePreloaderNode(file, tempId);
                                $target.summernote('insertNode', preloaderObj.$node[0]);

                                var p = new Promise(function(resolve) {
                                    uploadSummernoteImage(file, function(uploadedUrl) {
                                        var $newImg = $('<img>').attr('src', uploadedUrl);
                                        var $ph = $('#' + tempId);
                                        if ($ph.length) {
                                            $ph.replaceWith($newImg);
                                        } else {
                                            $target.summernote('insertNode', $newImg[0]);
                                        }
                                        if (preloaderObj.previewUrl) {
                                            try { URL.revokeObjectURL(preloaderObj.previewUrl); } catch(e) {}
                                        }
                                        resolve();
                                    }, function() {
                                        var $ph = $('#' + tempId);
                                        if ($ph.length) {
                                            $ph.remove();
                                        }
                                        if (preloaderObj.previewUrl) {
                                            try { URL.revokeObjectURL(preloaderObj.previewUrl); } catch(e) {}
                                        }
                                        resolve();
                                    });
                                });
                                uploadPromises.push(p);
                            })(files[i]);
                        }
                        Promise.all(uploadPromises).then(function() {
                            updateSummernoteCounter();
                        }).catch(function() {
                            updateSummernoteCounter();
                        });
                    }
                },

                onMediaDelete: function (target) {
                    var img = $(target).is('img') ? $(target) : $(target).find('img');

                    if (img.length > 0) {
                        var src = img.attr('src') || '';
                        if (!src.startsWith('http://') && !src.startsWith('https://')) {
                            deleteImage(src);
                        }
                    }
                    removeFigure(target);
                },


            },

            lang: 'en-EN',
            popover: {
                video: [
                    ['custom', ['editEmbed']],
                    ['remove', ['removeVideo']]
                ],
                image: [
                    ['image', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
                    ['float', ['floatLeft', 'floatRight', 'floatNone']],
                    ['custom', ['editImage']],
                    ['remove', ['removeMedia']],
                ],
                link: [
                    ['link', ['linkDialogShow', 'unlink']],
                    ['custom', ['removeFile']]
                ],
                table: [
                    ['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']],
                    ['delete', ['deleteRow', 'deleteCol', 'deleteTable']],
                    ['custom', ['tableProps', 'addParagraphBelow']],
                ]
            },
            toolbar: [
                @if(function_exists('current_module') && isset(current_module()?->form?->editor_mode) && current_module()?->form?->editor_mode == 'simple')
                    ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
                    ['para', ['paragraph']],
                    ['cari', ['cariKata']],
                    ['view', ['fullscreen', 'codeview']],
                @else
                    ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
                    ['fontsize', ['fontsize']],
                    ['font', ['strikethrough', 'superscript', 'subscript']],
                    ['fontname', ['fontname']],
                    ['height', ['height']],
                    ['color', ['color']],
                    ['para', ['paragraph', 'ul', 'ol']],
                    ['insert', ['link', 'video', 'hr']],
                    ['embed', ['embedUrl']],
                    ['table', ['table']],
                    ['cari', ['cariKata']],
                    ['view', ['fullscreen', 'codeview']],
                    ['custom', ['aiGenerate']],
                @endif
            ],


            buttons: {
                editEmbed: function (context) {
                    var ui = $.summernote.ui;
                    var button = ui.button({
                        contents: '<i class="fa fa-pencil"></i> Edit Embed',
                        tooltip: 'Edit Embed',
                        click: function () {
                            var $node = $(context.invoke('restoreTarget') || window.getSelection().anchorNode);
                            var $iframe = $node.is('iframe') ? $node : $node.closest('iframe');
                            if (!$iframe.length) $iframe = $(context.invoke('restoreTarget'));
                            if ($iframe.length && $iframe.is('iframe')) {
                                $('#embed-url').val($iframe.attr('src'));
                                $('#embed-width').val($iframe[0].style.width || $iframe.attr('width'));
                                $('#embed-height').val($iframe[0].style.height || $iframe.attr('height'));
                                $('#embed-border').val($iframe.css('border') || '');

                                // Store the active iframe so we can update it instead of inserting a new one
                                window.activeSummernoteIframe = $iframe;

                                $('#embedModal').modal('show');
                            }
                        }
                    });
                    return button.render();
                },
                aiGenerate: aiButton,
                cariKata: function (context) {
                    return $.summernote.ui.button({
                        contents: '<i class="fa fa-search" aria-hidden="true"></i>',
                        tooltip: 'Cari & ganti kata (' + (/Mac/.test(navigator.platform || '') ? '⌘F' : 'Ctrl+F') + ')',
                        click: function () { if (context.cariKata) context.cariKata(); }
                    }).render();
                },
                embedUrl: function () {
                    var ui = $.summernote.ui;
                    var button = ui.button({
                        contents: '<i class="fa fa-globe"></i>',
                        tooltip: 'Embed URL',
                        click: function () {
                            $('#editor').summernote('editor.saveRange');
                            $('#embedModal').modal('show');
                        }
                    });
                    return button.render();
                },
                tableProps: function (context) {
                    var ui = $.summernote.ui;
                    return ui.button({
                        contents: '<i class="fa fa-cogs"></i> Properti',
                        tooltip: 'Ubah Properti Tabel / Baris / Sel',
                        click: function () {
                            var anchor = window.getSelection().anchorNode;
                            var $td = $(anchor).closest('td, th');
                            var $tr = $(anchor).closest('tr');
                            var $table = $(anchor).closest('table');
                            if (!$table.length) return;

                            _tblStyleTarget = { table: $table, tr: $tr.length ? $tr : null, td: $td.length ? $td : null };

                            /* Populate Table tab */
                            $('#tblStyleWidth').val($table[0].style.width || '');
                            $('#tblStyleBorder').val($table[0].style.border || '');
                            var tableExtra = $table.attr('style') || '';
                            tableExtra = tableExtra.replace(/width\s*:[^;]+;?/gi, '').replace(/border\s*:[^;]+;?/gi, '').trim();
                            $('#tblStyleExtra').val(tableExtra);

                            /* Populate TR tab */
                            if ($tr.length) {
                                $('#trStyleBg').val($tr[0].style.background || $tr[0].style.backgroundColor || '');
                                var trExtra = $tr.attr('style') || '';
                                trExtra = trExtra.replace(/background[^;]*;?/gi, '').trim();
                                $('#trStyleExtra').val(trExtra);
                            } else {
                                $('#trStyleBg, #trStyleExtra').val('');
                            }

                            /* Populate TD tab */
                            if ($td.length) {
                                $('#tdStyleWidth').val($td[0].style.width || '');
                                $('#tdStyleBg').val($td[0].style.background || $td[0].style.backgroundColor || '');
                                $('#tdStyleAlign').val($td[0].style.textAlign || '');
                                $('#tdStyleVAlign').val($td[0].style.verticalAlign || '');
                                $('#tdStyleBorder').val($td[0].style.border || '');
                                $('#tdStylePadding').val($td[0].style.padding || '');
                                var tdExtra = $td.attr('style') || '';
                                tdExtra = tdExtra.replace(/width\s*:[^;]+;?/gi, '').replace(/background[^;]*;?/gi, '').replace(/text-align\s*:[^;]+;?/gi, '').replace(/vertical-align\s*:[^;]+;?/gi, '').replace(/border\s*:[^;]+;?/gi, '').replace(/padding\s*:[^;]+;?/gi, '').trim();
                                $('#tdStyleExtra').val(tdExtra);
                            } else {
                                $('#tdStyleWidth, #tdStyleBg, #tdStyleBorder, #tdStylePadding, #tdStyleExtra').val('');
                                $('#tdStyleAlign, #tdStyleVAlign').val('');
                            }

                            $('#tableStyleTabs a:first').tab('show');
                            $('#tableStyleModal').modal('show');
                        }
                    }).render();
                },
                addParagraphBelow: function (context) {
                    var ui = $.summernote.ui;
                    return ui.button({
                        contents: '<i class="fa fa-level-down"></i> Baris Baru',
                        tooltip: 'Tambah paragraf di bawah tabel',
                        click: function () {
                            var $table = $(window.getSelection().anchorNode).closest('table');
                            if ($table.length) {
                                var $p = $('<p><br></p>');
                                $table.after($p);

                                var range = document.createRange();
                                var sel = window.getSelection();
                                range.setStart($p[0], 0);
                                range.collapse(true);
                                sel.removeAllRanges();
                                sel.addRange(range);
                            }
                        }
                    }).render();
                },

                removeFile: function () {
                    var ui = $.summernote.ui;

                    return ui.button({
                        contents: '<i class="fa fa-trash"></i>',
                        tooltip: 'Hapus File',

                        click: function () {

                            let link = window.getSelection().anchorNode;

                            if (!link) return;

                            let $link = $(link).closest('a');

                            if (!$link.length) {
                                kabari('Bukan link', 'warning');
                                return;
                            }

                            let href = $link.attr('href');

                            let fileExt = href.split('.').pop().toLowerCase();
                            let allowed = @json(flc_ext());

                            if (!allowed.includes(fileExt)) {
                                kabari('Hanya untuk hapus link file', 'warning');
                                return;
                            }

                            $.post("{{ route('media.destroy') }}", {
                                media: href,
                                _token: "{{ csrf_token() }}"
                            });

                            $link.remove();
                        }
                    }).render();
                },

                editImage: function () {
                    var ui = $.summernote.ui;

                    return ui.button({
                        contents: '<i class="fa fa-edit"></i>',
                        tooltip: 'Edit Image',

                        click: function () {

                            if (!currentImage || !currentImage.length) {
                                kabari('Klik gambar dulu', 'warning');
                                return;
                            }

                            let src = currentImage.attr('src') || '';
                            let alt = currentImage.attr('alt') || '';
                            let caption = currentImage.closest('figure').find(
                                'figcaption').text().trim();

                            $('#edit-image-url').val(src);
                            $('#edit-image-alt').val(alt);
                            $('#edit-image-caption').val(caption);

                            $('#editImageModal').modal('show');
                        }
                    }).render();
                }
            },
            tableClassName: function () {
                $(this).addClass('table table-bordered table-hover')

                    .attr('cellpadding', 12)
                    .attr('cellspacing', 0)
                    .attr('border', 1)
                    .css('borderCollapse', 'collapse');

                $(this).find('td')
                    .css('borderColor', '#ccc')
                    .css('padding', '5px');
            },
        });

        $('[name="title"]').on('input', function() {
            let val = $(this).val();
            let newPlaceholder = val ? 'Tuliskan keterangan tentang ' + val + ' disini...' : defaultPlaceholder;
            $('#editor').next('.note-editor').find('.note-placeholder').html(newPlaceholder);
        });

        $(document).on('input keyup change paste', '.note-editable, .note-codable', function () {
            updateSummernoteCounter();
        });

        $('#btnSaveImageEdit').on('click', function () {
            if (!currentImage || !currentImage.length) return;

            let url = $('#edit-image-url').val().trim();
            let alt = $('#edit-image-alt').val().trim();
            let caption = $('#edit-image-caption').val().trim();

            if (url) currentImage.attr('src', url);
            currentImage.attr('alt', alt);

            let figure = currentImage.closest('figure');

            if (figure.length) {
                let cap = figure.children('figcaption');
                if (caption) {
                    if (cap.length) {
                        cap.html(`<small>${caption}</small>`);
                    } else {
                        figure.append(`<figcaption style="font-style: italic; color: #666;"><small>${caption}</small></figcaption>`);
                    }
                } else {
                    if (cap.length) {
                        cap.remove();
                    }
                    if (currentImage.parent().is('figure')) {
                        currentImage.unwrap();
                    }
                }
            } else if (caption) {
                let $fig = $('<figure style="text-align: center; margin: 10px 0;"></figure>');
                let $cap = $(`<figcaption style="font-style: italic; color: #666;"><small>${caption}</small></figcaption>`);

                currentImage.css({ 'max-width': '100%', 'height': 'auto' });

                let $parentP = currentImage.parent('p');
                if ($parentP.length && $parentP.text().trim() === '' && $parentP.children().length === 1) {
                    $parentP.replaceWith($fig);
                    $fig.append(currentImage);
                    $fig.append($cap);
                } else {
                    currentImage.wrap($fig);
                    currentImage.after($cap);
                }

                if (!$fig.next().length) {
                    $fig.after('<p><br></p>');
                }
            }

            updateSummernoteCounter();

            $('#editImageModal').modal('hide');

            try {
                var modalEl = document.getElementById('editImageModal');
                if (window.bootstrap && bootstrap.Modal && typeof bootstrap.Modal.getInstance === 'function') {
                    var modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                }
            } catch(e) {}

            setTimeout(function() {
                if ($('#editImageModal').is(':visible')) {
                    $('#editImageModal').removeClass('show').hide();
                }
                if (!$('.modal.show').length) {
                    $('body').removeClass('modal-open').css({ 'overflow': '', 'padding-right': '' });
                    $('.modal-backdrop').remove();
                }
            }, 200);
        });

        /* Save Table Style Modal */
        $('#btnSaveTableStyle').on('click', function () {
            var t = _tblStyleTarget;
            if (!t.table) return;

            /* Build style string helper */
            function buildStyle(parts) {
                return parts.filter(function (p) { return p; }).join(' ').replace(/;?\s*$/, '').trim();
            }

            /* === TABLE === */
            var tblParts = [];
            var w = $('#tblStyleWidth').val().trim();
            if (w) tblParts.push('width:' + w + ';');
            var b = $('#tblStyleBorder').val().trim();
            if (b) tblParts.push('border:' + b + ';');
            var ex = $('#tblStyleExtra').val().trim();
            if (ex) tblParts.push(ex);
            var tblStyle = buildStyle(tblParts);
            if (tblStyle) {
                t.table.attr('style', tblStyle);
            } else {
                t.table.removeAttr('style');
            }

            /* === TR === */
            if (t.tr) {
                var trParts = [];
                var trBg = $('#trStyleBg').val().trim();
                if (trBg) trParts.push('background:' + trBg + ';');
                var trEx = $('#trStyleExtra').val().trim();
                if (trEx) trParts.push(trEx);
                var trStyle = buildStyle(trParts);
                if (trStyle) {
                    t.tr.attr('style', trStyle);
                } else {
                    t.tr.removeAttr('style');
                }
            }

            /* === TD === */
            if (t.td) {
                var tdParts = [];
                var tdW = $('#tdStyleWidth').val().trim();
                if (tdW) tdParts.push('width:' + tdW + ';');
                var tdBg = $('#tdStyleBg').val().trim();
                if (tdBg) tdParts.push('background:' + tdBg + ';');
                var tdA = $('#tdStyleAlign').val();
                if (tdA) tdParts.push('text-align:' + tdA + ';');
                var tdVA = $('#tdStyleVAlign').val();
                if (tdVA) tdParts.push('vertical-align:' + tdVA + ';');
                var tdB = $('#tdStyleBorder').val().trim();
                if (tdB) tdParts.push('border:' + tdB + ';');
                var tdP = $('#tdStylePadding').val().trim();
                if (tdP) tdParts.push('padding:' + tdP + ';');
                var tdEx = $('#tdStyleExtra').val().trim();
                if (tdEx) tdParts.push(tdEx);
                var tdStyle = buildStyle(tdParts);
                if (tdStyle) {
                    t.td.attr('style', tdStyle);
                } else {
                    t.td.removeAttr('style');
                }
            }

            $('#tableStyleModal').modal('hide');
        });

    });

    function removeFigure(target) {
        if (!target) return;
        var $target = $(target);
        var $fig = $target.closest('figure');
        if ($fig.length) {
            $fig.remove();
        } else if ($target.is('figure')) {
            $target.remove();
        }
    }

    function deleteImage(src) {
        var data = new FormData();
        data.append("media", src);
        data.append("_token", "{{ csrf_token() }}");
        $.ajax({
            data: data,
            type: "POST",
            url: "{{ route('media.destroy') }}",
            contentType: false,
            processData: false,
            success: function (response) {
                console.log(response);
            }
        });
    }
    $('#embedModalSave').click(function () {
        var url = $('#embed-url').val();
        var width = $('#embed-width').val() || '100%';
        var height = $('#embed-height').val() || '500px';
        var styleAttr = $('#embed-style-attr').val() || '';

        if (url) {
            if (window.activeSummernoteIframe && window.activeSummernoteIframe.length) {
                // Updating existing iframe
                var $iframe = window.activeSummernoteIframe;
                $iframe.attr('src', url);
                $iframe.removeAttr('width').removeAttr('height');

                // Reset style and apply new styles
                $iframe.attr('style', '');
                $iframe.css({
                    'width': width,
                    'height': height
                });

                if (styleAttr) {
                    var currentStyle = $iframe.attr('style') || '';
                    $iframe.attr('style', currentStyle + (currentStyle.endsWith(';') ? ' ' : '; ') + styleAttr);
                }

                window.activeSummernoteIframe = null; // reset
                $('#embed-custom-popover').hide();
            } else {
                // Inserting new iframe
                $('#editor').summernote('editor.restoreRange');
                $('#editor').summernote('editor.focus');

                var iframeNode = document.createElement('iframe');
                iframeNode.src = url;
                $(iframeNode).css({
                    'width': width,
                    'height': height
                });

                if (styleAttr) {
                    var currentStyle = iframeNode.getAttribute('style') || '';
                    iframeNode.setAttribute('style', currentStyle + (currentStyle.endsWith(';') ? ' ' : '; ') + styleAttr);
                }

                iframeNode.setAttribute('frameborder', '0');
                iframeNode.setAttribute('allowfullscreen', 'true');

                $('#editor').summernote('insertNode', iframeNode);

                // Add a small paragraph after it so the user can continue typing
                var pNode = document.createElement('p');
                pNode.innerHTML = '<br>';
                $('#editor').summernote('insertNode', pNode);
            }

            $('#embedModal').modal('hide');
            $('#embed-url').val('');
            $('#embed-width').val('100%');
            $('#embed-height').val('500px');
            $('#embed-style-attr').val('');
        } else {
            kabari("Please enter a URL.", 'warning');
        }
    });

    // Custom Popover Logic for Iframes
    $(document).ready(function () {
        var $customPopover = $('<div id="embed-custom-popover" class="note-popover popover in note-video-popover bottom" style="display: none; position: absolute; z-index: 1060; background: #fff; border: 1px solid rgba(0,0,0,.2); padding: 5px; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,.2);"><div class="arrow" style="left: 50%; margin-left: -5px; top: -11px; border-bottom-color: #fff; border-width: 0 5px 5px;"></div><div class="popover-content note-children-container"><div class="note-btn-group btn-group note-custom"><button type="button" class="note-btn btn btn-light btn-sm" id="btn-edit-embed" title="Edit Embed" style="margin-right:2px;"><i class="fa fa-pencil"></i> Edit</button><button type="button" class="note-btn btn btn-danger btn-sm" id="btn-remove-embed" title="Remove Embed"><i class="fa fa-trash"></i></button></div></div></div>');
        $('body').append($customPopover);

        $(document).on('mousedown', '.note-editable', function (e) {
            var $iframes = $(this).find('iframe');
            var clickedIframe = null;
            $iframes.each(function () {
                var rect = this.getBoundingClientRect();
                if (e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom) {
                    clickedIframe = this;
                    return false; // break loop
                }
            });

            if (clickedIframe) {
                var $iframe = $(clickedIframe);
                window.activeSummernoteIframe = $iframe;
                var rect = clickedIframe.getBoundingClientRect();

                $customPopover.css({
                    display: 'block',
                    left: rect.left + window.scrollX + (rect.width / 2) - ($customPopover.outerWidth() / 2),
                    top: rect.bottom + window.scrollY + 5
                });
            } else {
                $customPopover.hide();
            }
        });

        // Hide popover if clicking outside
        $(document).on('mousedown', function (e) {
            if (!$(e.target).closest('#embed-custom-popover').length && !$(e.target).closest('.note-editable').length) {
                $('#embed-custom-popover').hide();
            }
        });

        $('#btn-edit-embed').click(function () {
            var $iframe = window.activeSummernoteIframe;
            if ($iframe && $iframe.length) {
                $('#embed-url').val($iframe.attr('src'));
                $('#embed-width').val($iframe[0].style.width || $iframe.attr('width') || '');
                $('#embed-height').val($iframe[0].style.height || $iframe.attr('height') || '');

                // Extract custom styles (excluding width and height which are handled separately)
                var fullStyle = $iframe.attr('style') || '';
                var styles = fullStyle.split(';').map(s => s.trim()).filter(s => s.length > 0);
                var customStyles = [];
                for (var i = 0; i < styles.length; i++) {
                    var parts = styles[i].split(':').map(s => s.trim());
                    if (parts[0] !== 'width' && parts[0] !== 'height') {
                        customStyles.push(styles[i]);
                    }
                }

                $('#embed-style-attr').val(customStyles.length > 0 ? customStyles.join('; ') + ';' : '');
                $('#embedModal').modal('show');
            }
        });

        $('#btn-remove-embed').click(function () {
            if (window.activeSummernoteIframe && window.activeSummernoteIframe.length) {
                window.activeSummernoteIframe.remove();
                $('#embed-custom-popover').hide();
                window.activeSummernoteIframe = null;
            }
        });
    });
</script>

<!-- Modal -->