/*
 * Pencarian kata di editor template (Cmd+F / Ctrl+F). Pencarian bawaan browser tidak cukup karena
 * CodeMirror hanya menggambar baris yang sedang terlihat.
 *
 * Disisipkan inline oleh views/backend/editortemplate.blade.php lalu dipadatkan menjadi satu baris,
 * jadi komentar hanya boleh gaya blok dan setiap pernyataan wajib diakhiri titik koma.
 */
(function (window, document) {
    'use strict';

    var root = document.querySelector('[data-lz-editor]');
    var bar = root && root.querySelector('[data-lz-find]');
    var cm = window.editor;

    if (!bar || !cm) {
        return;
    }

    var input = bar.querySelector('[data-lz-find-input]');
    var count = bar.querySelector('[data-lz-find-count]');
    var caseToggle = bar.querySelector('[data-lz-find-case]');
    var opener = root.querySelector('[data-lz-find-open]');
    var steps = Array.prototype.slice.call(bar.querySelectorAll('[data-lz-find-step]'));
    var compare = window.CodeMirror.cmpPos;
    var expression = null;
    var overlay = null;
    var marker = null;
    var matches = [];
    var anchor = null;
    var timer = null;

    function isOpen() {
        return !bar.hidden;
    }

    /* ---- Cari ---- */

    /* Hanya baris yang terlihat yang diwarnai, jadi tetap ringan di berkas panjang. */
    function highlight() {
        var search = expression;

        if (overlay) {
            cm.removeOverlay(overlay);
            overlay = null;
        }
        if (!search) {
            return;
        }

        overlay = {
            token: function (stream) {
                search.lastIndex = stream.pos;
                var match = search.exec(stream.string);

                if (match && match.index === stream.pos) {
                    stream.pos += match[0].length;
                    return 'lz-found';
                }
                if (match) {
                    stream.pos = match.index;
                } else {
                    stream.skipToEnd();
                }
                return null;
            }
        };
        cm.addOverlay(overlay);
    }

    function collect() {
        var line = 0;

        matches = [];
        if (!expression) {
            return;
        }

        cm.eachLine(function (handle) {
            var match;

            expression.lastIndex = 0;
            while ((match = expression.exec(handle.text))) {
                matches.push({ from: { line: line, ch: match.index }, to: { line: line, ch: match.index + match[0].length } });
            }
            line += 1;
        });
    }

    function currentIndex() {
        var from = cm.getCursor('from');
        var to = cm.getCursor('to');

        return matches.findIndex(function (match) {
            return compare(match.from, from) === 0 && compare(match.to, to) === 0;
        });
    }

    function paint() {
        var index = currentIndex();
        var text = '';

        if (marker) {
            marker.clear();
            marker = null;
        }
        if (index > -1) {
            marker = cm.markText(matches[index].from, matches[index].to, { className: 'lz-found-now' });
            text = (index + 1) + ' dari ' + matches.length;
        } else if (expression) {
            text = matches.length ? matches.length + ' ditemukan' : 'Tidak ditemukan';
        }

        if (count.textContent !== text) {
            count.textContent = text;
        }
        bar.classList.toggle('is-empty', !!expression && !matches.length);
        steps.forEach(function (button) { button.disabled = !matches.length; });
    }

    function prepare() {
        var query = input.value;

        expression = query
            ? new RegExp(query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), caseToggle.getAttribute('aria-pressed') === 'true' ? 'g' : 'gi')
            : null;
        highlight();
        collect();
    }

    /* ---- Pindah antar hasil ---- */

    function go(index) {
        var match = matches[(index + matches.length) % matches.length];

        cm.setSelection(match.from, match.to, { scroll: false });
        cm.scrollIntoView(match, 80);
        paint();
    }

    function firstFrom(position) {
        var index = matches.findIndex(function (match) { return compare(match.from, position) >= 0; });

        return index < 0 ? 0 : index;
    }

    function step(direction) {
        if (!matches.length) {
            return;
        }
        if (direction > 0) {
            go(firstFrom(cm.getCursor('to')));
        } else {
            var start = cm.getCursor('from');
            var before = matches.filter(function (match) { return compare(match.to, start) <= 0; });

            go(before.length - 1);
        }
        anchor = cm.getCursor('from');
    }

    /* Selama mengetik, pencarian selalu dimulai dari letak kursor saat kolom cari dibuka atau diklik. */
    function type() {
        prepare();
        if (matches.length) {
            go(firstFrom(anchor));
        } else {
            paint();
        }
    }

    /* ---- Buka dan tutup ---- */

    /* Bilah ini mengambil tempat di atas kode, jadi gulirannya digeser supaya baris yang dibaca tidak bergerak. */
    function show(visible) {
        var top = cm.getScrollInfo().top;
        var height = bar.offsetHeight;

        bar.hidden = !visible;
        height = bar.offsetHeight || height;
        cm.refresh();
        if (top > 0) {
            cm.scrollTo(null, Math.max(0, top + (visible ? height : -height)));
        }
    }

    /* Di layar sempit, panel berkas dan snippet menutupi kode. */
    function uncover() {
        if (window.matchMedia('(max-width: 991px)').matches) {
            root.querySelectorAll('[data-lz-files-toggle][aria-expanded="true"], [data-lz-toggle][aria-expanded="true"]').forEach(function (button) {
                button.click();
            });
        }
    }

    function open() {
        var selected = document.activeElement === input ? '' : cm.getSelection();

        uncover();
        if (selected && selected.length <= 200 && selected.indexOf('\n') < 0) {
            input.value = selected;
        }
        if (!isOpen()) {
            show(true);
        }
        anchor = cm.getCursor('from');
        input.focus();
        input.select();
        prepare();
        paint();
    }

    function close() {
        expression = null;
        highlight();
        collect();
        paint();
        show(false);
        cm.focus();
    }

    /* ---- Tombol dan pintasan ---- */

    document.addEventListener('keydown', function (event) {
        if (!(event.metaKey || event.ctrlKey) || event.altKey || !event.key || !document.contains(root)) {
            return;
        }

        var key = event.key.toLowerCase();

        if (key === 'f' && !event.shiftKey) {
            open();
        } else if (key === 'g' && isOpen()) {
            step(event.shiftKey ? -1 : 1);
        } else {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
    }, true);

    /* preventDefault juga mencegah Enter menyimpan berkas dan Esc keluar dari layar penuh. */
    bar.addEventListener('keydown', function (event) {
        if (event.isComposing) {
            return;
        }
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Enter' && event.target === input) {
            event.preventDefault();
            step(event.shiftKey ? -1 : 1);
        }
    });

    cm.addKeyMap({
        Esc: function () {
            var busy = cm.state.completionActive || cm.listSelections().length > 1
                || cm.getAllMarks().some(function (mark) { return mark.className === 'lz-stop'; });

            if (busy || !isOpen()) {
                return window.CodeMirror.Pass;
            }
            close();
        }
    });

    cm.on('cursorActivity', function () {
        if (isOpen()) {
            paint();
        }
    });
    cm.on('changes', function () {
        window.clearTimeout(timer);
        if (isOpen()) {
            timer = window.setTimeout(function () {
                collect();
                paint();
            }, 120);
        }
    });

    /* Kursor bisa dipindah dengan klik di kode selagi bilah ini terbuka. */
    input.addEventListener('focus', function () { anchor = cm.getCursor('from'); });
    input.addEventListener('input', type);
    caseToggle.addEventListener('click', function () {
        caseToggle.setAttribute('aria-pressed', caseToggle.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
        type();
        input.focus();
    });
    steps.forEach(function (button) {
        button.addEventListener('click', function () { step(Number(button.dataset.lzFindStep)); });
    });
    bar.querySelector('[data-lz-find-close]').addEventListener('click', close);
    opener.addEventListener('click', open);

    if (/Mac|iPhone|iPad/.test(window.navigator.platform)) {
        opener.title = opener.title.replace('Ctrl', 'Cmd');
    }
})(window, document);
