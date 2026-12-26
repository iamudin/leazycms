/*
 * Ruang kerja editor template: panel berkas (buka-tutup folder, pencarian, navigasi keyboard, berkas/folder
 * baru, hapus), layar penuh, ukuran huruf, dan penanda perubahan yang belum disimpan.
 *
 * Disisipkan inline oleh views/backend/editortemplate.blade.php lalu dipadatkan menjadi satu baris,
 * jadi komentar hanya boleh gaya blok dan setiap pernyataan wajib diakhiri titik koma.
 */
(function (window, document, $) {
    'use strict';

    var root = document.querySelector('[data-lz-editor]');

    if (!root) {
        return;
    }

    var cm = window.editor;
    var panel = root.querySelector('[data-lz-files]');
    var body = root.querySelector('[data-lz-file-body]');
    var search = root.querySelector('[data-lz-file-search]');
    var result = root.querySelector('[data-lz-file-result]');
    var panelToggle = root.querySelector('[data-lz-files-toggle]');
    var snippetToggle = root.querySelector('[data-lz-toggle]');
    var snippetPanel = root.querySelector('[data-lz-panel]');
    var dirtyLabel = root.querySelector('[data-lz-dirty]');
    var openKey = 'lz-files-open:' + root.dataset.template;
    var scrollKey = 'lz-files-scroll:' + root.dataset.template;
    var openBeforeSearch = null;
    var leaving = false;

    function store(storage, key, value) {
        try {
            if (value === undefined) {
                return window[storage].getItem(key);
            }
            window[storage].setItem(key, value);
        } catch (error) {
            return null;
        }
        return value;
    }

    function all(selector, parent) {
        return Array.prototype.slice.call((parent || body).querySelectorAll(selector));
    }

    function notify(message, type) {
        if (typeof window.notif === 'function') {
            window.notif(message, type);
        } else {
            window.alert(message);
        }
    }

    function isNarrow() {
        return window.matchMedia('(max-width: 991px)').matches;
    }

    /*
     * Jalankan perubahan tampilan tanpa menggeser baris yang sedang dibaca. Tinggi baris terlipat baru
     * pasti setelah digambar, jadi posisinya dikoreksi beberapa kali sampai tepat.
     */
    function keepTopLine(change) {
        if (!cm) {
            change();
            return;
        }

        var line = cm.lineAtHeight(cm.getScrollInfo().top + 2, 'local');

        change();
        cm.refresh();
        for (var i = 0; i < 6; i++) {
            var target = line ? cm.heightAtLine(line, 'local') : 0;

            if (Math.abs(cm.getScrollInfo().top - target) < 1) {
                break;
            }
            cm.scrollTo(null, target);
        }
    }

    /* ---- Folder ---- */

    function folders() {
        return all('li[data-lz-dir]');
    }

    function folderButton(item) {
        return item.querySelector('[data-lz-folder]');
    }

    function isOpen(item) {
        return folderButton(item).getAttribute('aria-expanded') === 'true';
    }

    function setFolder(item, open) {
        var button = folderButton(item);

        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.querySelector('.lz-row__icon').classList.toggle('fa-folder-open', open);
        button.querySelector('.lz-row__icon').classList.toggle('fa-folder', !open);
        item.querySelector('ul').hidden = !open;
    }

    function openPaths() {
        return folders().filter(isOpen).map(function (item) { return item.dataset.lzDir; });
    }

    function rememberFolders() {
        if (openBeforeSearch === null) {
            store('localStorage', openKey, JSON.stringify(openPaths()));
        }
        updateToggleAll();
    }

    function updateToggleAll() {
        var button = body.querySelector('[data-lz-toggle-all]');
        var anyOpen = openPaths().length > 0;
        var label = anyOpen ? 'Tutup semua folder' : 'Buka semua folder';

        if (button) {
            button.title = label;
            button.setAttribute('aria-label', label);
            button.firstElementChild.className = 'fa ' + (anyOpen ? 'fa-angles-up' : 'fa-angles-down');
        }
    }

    /* Folder berkas aktif sudah dibuka dari server; yang lain mengikuti pilihan terakhir. */
    function restoreFolders() {
        var remembered = [];

        try {
            remembered = JSON.parse(store('localStorage', openKey)) || [];
        } catch (error) {
            remembered = [];
        }

        folders().forEach(function (item) {
            setFolder(item, isOpen(item) || remembered.indexOf(item.dataset.lzDir) > -1);
        });
        updateToggleAll();
    }

    /* ---- Pencarian ---- */

    function highlight(node, words) {
        var text = node.dataset.text || node.textContent;

        node.dataset.text = text;
        node.textContent = '';

        if (!words.length) {
            node.textContent = text;
            return;
        }

        var pattern = new RegExp('(' + words.map(function (word) {
            return word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }).join('|') + ')', 'gi');

        text.split(pattern).forEach(function (part, index) {
            if (part) {
                var piece = index % 2 ? document.createElement('mark') : document.createTextNode('');

                piece.textContent = part;
                node.appendChild(piece);
            }
        });
    }

    function filter() {
        /* "directory detail" dan "directory/detail" sama-sama menemukan directory/detail.blade.php */
        var words = search.value.toLowerCase().split(/[\s\/]+/).filter(Boolean);
        var found = 0;

        if (words.length && openBeforeSearch === null) {
            openBeforeSearch = openPaths();
        }

        function matches(path) {
            path = path.toLowerCase();
            return words.every(function (word) { return path.indexOf(word) > -1; });
        }

        all('li[data-lz-file]').forEach(function (item) {
            item.hidden = !matches(item.dataset.lzFile);
            found += item.hidden ? 0 : 1;
        });
        /* Dari folder terdalam ke luar, supaya induk ikut tampil bila isinya cocok. */
        folders().reverse().forEach(function (item) {
            item.hidden = !matches(item.dataset.lzDir) && !item.querySelector('li:not([hidden])');
            if (words.length) {
                setFolder(item, true);
            } else if (openBeforeSearch !== null) {
                setFolder(item, openBeforeSearch.indexOf(item.dataset.lzDir) > -1);
            }
        });
        all('.lz-files__section').forEach(function (section) {
            section.hidden = words.length > 0 && !section.querySelector('li:not([hidden])');
        });
        all('[data-lz-name]').forEach(function (node) { highlight(node, words); });

        if (!words.length) {
            openBeforeSearch = null;
        }

        result.hidden = !words.length;
        result.textContent = found ? found + ' berkas ditemukan' : 'Tidak ada berkas bernama "' + search.value.trim() + '".';
        updateToggleAll();
        body.scrollTop = words.length ? 0 : body.scrollTop;
    }

    function clearSearch() {
        if (search.value) {
            search.value = '';
            filter();
        }
    }

    /* ---- Posisi gulir ---- */

    function revealActive() {
        var row = body.querySelector('.lz-row.is-active');

        if (!row || panel.hidden) {
            return;
        }

        var box = body.getBoundingClientRect();
        var position = row.getBoundingClientRect();

        if (position.top < box.top + 40 || position.bottom > box.bottom) {
            body.scrollTop += position.top - box.top - box.height / 2;
        }
    }

    /* ---- Panel ---- */

    function setPanel(open, save) {
        keepTopLine(function () { panel.hidden = !open; });
        panelToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (save) {
            store('localStorage', 'lz-files-panel', open ? '1' : '0');
        }
        if (open && isNarrow() && snippetPanel && !snippetPanel.hidden) {
            snippetToggle.click();
        }
    }

    /* ---- Layar penuh ---- */

    var fullToggle = root.querySelector('[data-lz-full]');

    function isFull() {
        return root.classList.contains('is-full');
    }

    /* Diingat selama tab terbuka, supaya membuka berkas lain tidak keluar dari layar penuh. */
    function setFull(full) {
        var label = full ? 'Keluar dari layar penuh (Esc)' : 'Layar penuh';

        keepTopLine(function () { root.classList.toggle('is-full', full); });
        fullToggle.title = label;
        fullToggle.setAttribute('aria-label', label);
        fullToggle.firstElementChild.className = 'fa ' + (full ? 'fa-compress' : 'fa-expand');
        store('sessionStorage', 'lz-editor-full', full ? '1' : '0');
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !event.defaultPrevented && document.contains(root) && isFull()) {
            setFull(false);
        }
    });

    /* Di dalam kode, Esc lebih dulu menutup saran, isian snippet, atau kursor ganda. */
    if (cm) {
        cm.addKeyMap({
            Esc: function () {
                var busy = cm.state.completionActive || cm.listSelections().length > 1
                    || cm.getAllMarks().some(function (mark) { return mark.className === 'lz-stop'; });

                if (busy || !isFull()) {
                    return window.CodeMirror.Pass;
                }
                setFull(false);
            }
        });
    }

    /* ---- Ukuran huruf ---- */

    var fontInput = root.querySelector('[data-lz-font-size]');
    var fontMin = Number(fontInput.min);
    var fontMax = Number(fontInput.max);
    var fontSize = cm ? Math.round(parseFloat(window.getComputedStyle(cm.getWrapperElement()).fontSize)) : 14;

    function setFont(size) {
        if (!cm) {
            return;
        }

        fontSize = Math.min(fontMax, Math.max(fontMin, Math.round(size) || fontSize));
        keepTopLine(function () { cm.getWrapperElement().style.fontSize = fontSize + 'px'; });
        fontInput.value = fontSize;
        root.querySelector('[data-lz-font="-1"]').disabled = fontSize <= fontMin;
        root.querySelector('[data-lz-font="1"]').disabled = fontSize >= fontMax;
    }

    function changeFont(size) {
        setFont(size);
        store('localStorage', 'lz-editor-font', String(fontSize));
    }

    fontInput.addEventListener('change', function () { changeFont(Number(fontInput.value)); });
    fontInput.addEventListener('focus', function () { fontInput.select(); });

    /* ---- Perubahan yang belum disimpan ---- */

    var savedGeneration = cm ? cm.changeGeneration() : 0;

    function isDirty() {
        return !!cm && document.contains(root) && !cm.isClean(savedGeneration);
    }

    function updateDirty() {
        var dirty = isDirty();

        root.classList.toggle('is-dirty', dirty);
        dirtyLabel.hidden = !dirty;
    }

    function markSaved(generation) {
        savedGeneration = generation;
        updateDirty();
    }

    if (cm) {
        cm.on('change', updateDirty);
    }

    $(root).on('lz:saved', function (event, generation) { markSaved(generation); });

    window.addEventListener('beforeunload', function (event) {
        if (isDirty()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    /* Navigasi tanpa muat ulang (SPA) tidak memicu beforeunload. */
    document.addEventListener('livewire:navigate', function (event) {
        var detail = event.detail || {};

        if (leaving || detail.history || !detail.url || !isDirty() || event.defaultPrevented || !document.contains(root)) {
            return;
        }
        event.preventDefault();
        window.konfirmasi({ title: 'Tinggalkan halaman ini?', text: 'Perubahan di berkas ini belum disimpan dan akan hilang.', confirmButtonText: 'Ya, tinggalkan', cancelButtonText: 'Tetap di sini' }, function (ya) {
            if (ya) {
                leaving = true;
                window.Livewire.navigate(String(detail.url));
            }
        });
    });

    /* ---- Berkas dan folder baru, hapus ---- */

    function post(data, done, failed) {
        data._token = root.querySelector('.editorForm [name=_token]').value;

        $.post(root.dataset.url, data).done(function (response) {
            if (response && response.msg === 'success') {
                done(response);
            } else {
                failed('Server menolak permintaan ini.');
            }
        }).fail(function (xhr) {
            failed((xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'Gagal menghubungi server. Coba lagi.');
        });
    }

    /* Ambil ulang isi pohon saja, supaya kode yang sedang diketik tidak hilang. */
    function reloadTree() {
        return $.get(window.location.href).done(function (html) {
            var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-lz-file-body]');

            if (!fresh) {
                return;
            }

            var top = body.scrollTop;

            body.innerHTML = fresh.innerHTML;
            openBeforeSearch = null;
            restoreFolders();
            if (search.value) {
                filter();
            }
            body.scrollTop = top;
        });
    }

    function startCreate(button) {
        var isFile = button.dataset.lzCreate === 'file';
        var holder = button.closest('[data-lz-dir]');
        var label = isFile ? 'Nama berkas baru' : 'Nama folder baru';
        var row = document.createElement('li');
        var input = document.createElement('input');
        var sending = false;

        clearSearch();
        all('.lz-create').forEach(function (old) { old.remove(); });

        if (holder.matches('li')) {
            setFolder(holder, true);
            rememberFolders();
        }

        row.className = 'lz-create';
        input.type = 'text';
        input.placeholder = label;
        input.setAttribute('aria-label', label);
        input.autocomplete = 'off';
        input.spellcheck = false;
        row.appendChild(input);

        if (isFile) {
            var suffix = document.createElement('span');

            suffix.textContent = '.blade.php';
            row.appendChild(suffix);
        }

        holder.querySelector('ul').prepend(row);
        input.focus();

        input.addEventListener('blur', function () {
            if (!input.value.trim() && !sending) {
                row.remove();
            }
        });
        input.addEventListener('keydown', function (event) {
            event.stopPropagation();

            if (event.key === 'Escape') {
                input.value = '';
                row.remove();
                button.focus();
                return;
            }

            var name = input.value.trim().replace(/(\.blade)?\.php$/i, '');

            if (event.key !== 'Enter' || !name || sending) {
                return;
            }

            event.preventDefault();
            sending = true;
            input.readOnly = true;

            post(isFile
                ? { type: 'create_file', filepath: holder.dataset.lzDir, filename: name }
                : { type: 'create_dir', current_path: holder.dataset.lzDir, dirname: name }, function (response) {
                if (isFile && !isDirty()) {
                    window.location.href = response.url;
                    return;
                }
                reloadTree();
                notify(isFile
                    ? 'Berkas ' + response.name + ' dibuat. Simpan dulu perubahan di berkas ini sebelum membukanya.'
                    : 'Folder ' + response.name + ' dibuat.', 'success');
            }, function (message) {
                sending = false;
                input.readOnly = false;
                input.focus();
                notify(message, 'danger');
            });
        });
    }

    function remove(button) {
        var path = button.dataset.path;
        var name = path.replace(/^\//, '');
        var isFile = button.dataset.lzDelete === 'file';
        var active = body.querySelector('.lz-row.is-active');

        if (!isFile && button.closest('li').querySelector('ul li')) {
            notify('Folder ' + name + ' masih berisi berkas. Hapus isinya dulu.', 'warning');
            return;
        }
        window.konfirmasi({ title: 'Hapus ' + (isFile ? 'berkas ' : 'folder ') + name + '?', text: 'Yang sudah dihapus tidak bisa dikembalikan.', confirmButtonText: 'Ya, hapus' }, function (ya) {
            if (ya) {
                destroy(path, name, isFile, active);
            }
        });
    }

    function destroy(path, name, isFile, active) {
        post(isFile ? { type: 'delete_file', filename: path } : { type: 'delete_dir', dirname: path }, function () {
            var isCurrent = isFile && (!active || active.parentNode.dataset.lzFile === path);

            if (isCurrent) {
                markSaved(cm ? cm.changeGeneration() : 0);
                window.location.href = root.dataset.url;
                return;
            }
            reloadTree();
            notify((isFile ? 'Berkas ' : 'Folder ') + name + ' dihapus.', 'success');
        }, function (message) { notify(message, 'danger'); });
    }

    /* ---- Klik ---- */

    root.addEventListener('click', function (event) {
        var button = event.target.closest('button');

        if (!button) {
            return;
        }
        if (button.hasAttribute('data-lz-folder')) {
            setFolder(button.closest('li'), button.getAttribute('aria-expanded') !== 'true');
            rememberFolders();
        } else if (button.hasAttribute('data-lz-toggle-all')) {
            var open = !openPaths().length;

            folders().forEach(function (item) { setFolder(item, open); });
            rememberFolders();
        } else if (button.hasAttribute('data-lz-create')) {
            startCreate(button);
        } else if (button.hasAttribute('data-lz-delete')) {
            remove(button);
        } else if (button.hasAttribute('data-lz-font')) {
            changeFont(fontSize + Number(button.dataset.lzFont));
        } else if (button === fullToggle) {
            setFull(!isFull());
        } else if (button.hasAttribute('data-lz-save')) {
            $(root.querySelector('.editorForm')).trigger('submit');
        } else if (button === panelToggle) {
            setPanel(panel.hidden, !isNarrow());
        } else if (button === snippetToggle && isNarrow() && !snippetPanel.hidden) {
            setPanel(false);
        }
    });

    /* ---- Keyboard ---- */

    function rows() {
        return all('.lz-row__main').filter(function (row) { return row.offsetParent !== null; });
    }

    panel.addEventListener('keydown', function (event) {
        var list = rows();
        var current = event.target.closest('.lz-row__main');
        var index = list.indexOf(current);
        var target = null;

        if (event.target === search) {
            if (event.key === 'ArrowDown') {
                target = list[0];
            } else if (event.key === 'Enter') {
                var first = list.filter(function (row) { return row.matches('a'); })[0];

                event.preventDefault();
                if (first && search.value.trim()) {
                    first.click();
                }
                return;
            } else if (event.key === 'Escape') {
                event.preventDefault();
                if (search.value) {
                    clearSearch();
                } else if (cm) {
                    cm.focus();
                }
                return;
            }
        } else if (current) {
            var item = current.closest('li');
            var isFolder = current.matches('button');

            if (event.key === 'ArrowDown') {
                target = list[index + 1];
            } else if (event.key === 'ArrowUp') {
                target = list[index - 1] || search;
            } else if (event.key === 'Home') {
                target = list[0];
            } else if (event.key === 'End') {
                target = list[list.length - 1];
            } else if (event.key === 'ArrowRight' && isFolder) {
                if (isOpen(item)) {
                    target = list[index + 1];
                } else {
                    current.click();
                    target = current;
                }
            } else if (event.key === 'ArrowLeft') {
                if (isFolder && isOpen(item)) {
                    current.click();
                    target = current;
                } else {
                    var parent = item.parentNode.closest('li[data-lz-dir]');

                    target = parent ? folderButton(parent) : null;
                }
            }
        }

        if (target) {
            event.preventDefault();
            target.focus();
        }
    });

    /* Ctrl+P / Cmd+P membuka pencarian berkas, seperti di editor kode. */
    document.addEventListener('keydown', function (event) {
        var modifier = /Mac|iPhone|iPad/.test(window.navigator.platform) ? event.metaKey : event.ctrlKey;

        if (modifier && !event.shiftKey && !event.altKey && event.key.toLowerCase() === 'p' && document.contains(root)) {
            event.preventDefault();
            event.stopPropagation();
            setPanel(true);
            search.focus();
            search.select();
        }
    }, true);

    search.addEventListener('input', filter);
    body.addEventListener('scroll', function () { store('sessionStorage', scrollKey, String(body.scrollTop)); });

    setFont(Number(store('localStorage', 'lz-editor-font')));
    setFull(store('sessionStorage', 'lz-editor-full') === '1');
    restoreFolders();
    setPanel(!isNarrow() && store('localStorage', 'lz-files-panel') !== '0');
    body.scrollTop = Number(store('sessionStorage', scrollKey)) || 0;
    revealActive();
    updateDirty();
})(window, document, window.jQuery);
