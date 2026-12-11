/*
 * Editor template: highlight Blade + PHP, snippet, dan saran kode untuk CodeMirror 5.
 *
 * Berkas ini disisipkan inline oleh views/backend/layout/template-snippets.blade.php, lalu ikut
 * dipadatkan menjadi satu baris. Karena itu: komentar hanya boleh gaya blok, setiap pernyataan
 * wajib diakhiri titik koma, dan jangan mengandalkan spasi ganda di dalam string.
 */ /**/
(function (window, document) {
    'use strict';

    var CodeMirror = window.CodeMirror;

    if (!CodeMirror) {
        return;
    }

    /* ------------------------------------------------------------------
     * Mode "leazy-blade": HTML + CSS + JS, dengan PHP di @php, {{ }}, dan @directive( )
     * ------------------------------------------------------------------ */

    var DIRECTIVES = {};

    ('if elseif else endif unless endunless isset endisset empty endempty auth endauth guest endguest ' +
        'production endproduction env endenv hasSection sectionMissing switch case break default endswitch ' +
        'foreach endforeach forelse endforelse for endfor while endwhile continue include includeIf includeWhen ' +
        'includeUnless includeFirst each extends section endsection yield show stop append overwrite parent push ' +
        'endpush pushOnce endPushOnce pushIf endPushIf prepend endprepend stack once endonce php endphp csrf method ' +
        'error enderror json js class style checked selected disabled readonly required props aware component ' +
        'endcomponent slot endslot session endsession inject lang choice can elsecan endcan cannot endcannot canany ' +
        'endcanany dd dump verbatim endverbatim vite livewire livewireStyles livewireScripts')
        .split(' ').forEach(function (name) { DIRECTIVES[name] = true; });

    var NO_ARGUMENTS = /^(end\w+|else|csrf|parent|show|stop|append|overwrite|verbatim|livewireStyles|livewireScripts)$/;
    var BLADE_OPEN = /\{\{--|\{\{|\{!!|@[A-Za-z]\w*/g;

    function defineBladeMode() {
        if (CodeMirror.modes['leazy-blade']) {
            return;
        }

        CodeMirror.defineMode('leazy-blade', function (config) {
            var html = CodeMirror.getMode(config, 'application/x-httpd-php');
            var php = CodeMirror.getMode(config, 'text/x-php');
            var cache = { line: null, from: 0, hit: null };

            /* Posisi sintaks Blade berikutnya di baris ini, mulai dari kolom "from". */
            function findBlade(line, from, verbatim) {
                if (cache.line === line && cache.verbatim === verbatim && cache.from <= from && (!cache.hit || cache.hit.index >= from)) {
                    return cache.hit;
                }

                var hit = null;
                var match;

                BLADE_OPEN.lastIndex = from;

                while ((match = BLADE_OPEN.exec(line))) {
                    var before = match.index > 0 ? line.charAt(match.index - 1) : '';
                    var text = match[0];

                    if (text.charAt(0) === '@') {
                        var after = line.charAt(match.index + text.length);
                        var name = text.slice(1);

                        /* "@@if", "nama@if.com", dan atribut Alpine "@error=" bukan directive. */
                        if (/[\w@]/.test(before) || /[=:.\-]/.test(after) || !DIRECTIVES.hasOwnProperty(name)) {
                            continue;
                        }
                        if (verbatim && name !== 'endverbatim') {
                            continue;
                        }
                        hit = { index: match.index, text: text, name: name };
                        break;
                    }

                    if (verbatim || before === '@') {
                        continue;
                    }
                    hit = { index: match.index, text: text, name: null };
                    break;
                }

                cache = { line: line, from: from, verbatim: verbatim, hit: hit };

                return hit;
            }

            /* Jalankan sebuah mode hanya sampai kolom "end" di baris ini. */
            function tokenUntil(stream, end, mode, state) {
                var full = stream.string;

                if (end > -1) {
                    stream.string = full.slice(0, end);
                }

                var style = mode.token(stream, state);

                stream.string = full;

                return style;
            }

            function isInsidePhpTag(state) {
                return !!(state.html.curMode && state.html.curMode.name === 'clike');
            }

            function startPhp(type, close, base) {
                return { type: type, close: close, depth: 0, state: CodeMirror.startState(php, base || 0) };
            }

            function openBlade(stream, state, hit) {
                stream.pos += hit.text.length;

                if (hit.text === '{{--') {
                    state.inner = { type: 'comment', close: '--}}' };
                    return commentToken(stream, state);
                }
                if (hit.text === '{{') {
                    state.inner = startPhp('echo', '}}');
                    return 'lz-delim';
                }
                if (hit.text === '{!!') {
                    state.inner = startPhp('echo', '!!}');
                    return 'lz-delim';
                }

                var hasArguments = /^\s*\(/.test(stream.string.slice(stream.pos));

                if (hit.name === 'php' && !hasArguments) {
                    state.inner = startPhp('block', '@endphp', stream.indentation() + config.indentUnit);
                    return 'lz-dir line-background-lz-php-line';
                }
                if (hit.name === 'verbatim') {
                    state.verbatim = true;
                } else if (hit.name === 'endverbatim') {
                    state.verbatim = false;
                } else if (hasArguments && !NO_ARGUMENTS.test(hit.name)) {
                    state.inner = startPhp('arguments', null);
                }

                return 'lz-dir';
            }

            function commentToken(stream, state) {
                var end = stream.string.indexOf('--}}', stream.pos);

                if (end === -1) {
                    stream.skipToEnd();
                } else {
                    stream.pos = end + 4;
                    state.inner = null;
                }

                return 'comment';
            }

            function argumentsToken(stream, state) {
                var inner = state.inner;
                var style = php.token(stream, inner.state);

                if (/string|comment/.test(style || '')) {
                    return style;
                }
                if (stream.current() === '(') {
                    inner.depth++;
                    return inner.depth === 1 ? 'lz-delim' : style;
                }
                if (stream.current() === ')') {
                    inner.depth--;
                    if (inner.depth <= 0) {
                        state.inner = null;
                        return 'lz-delim';
                    }
                }

                return style;
            }

            function innerToken(stream, state) {
                var inner = state.inner;

                if (inner.type === 'comment') {
                    return commentToken(stream, state);
                }
                if (inner.type === 'arguments') {
                    return argumentsToken(stream, state);
                }

                var background = inner.type === 'block' ? ' line-background-lz-php-line' : '';
                var end = stream.string.indexOf(inner.close, stream.pos);

                if (end === stream.pos) {
                    stream.pos += inner.close.length;
                    state.inner = null;
                    return (background ? 'lz-dir' : 'lz-delim') + background;
                }

                return ((tokenUntil(stream, end, php, inner.state) || '') + background) || null;
            }

            return {
                startState: function () {
                    return { html: CodeMirror.startState(html), inner: null, verbatim: false };
                },
                copyState: function (state) {
                    var inner = state.inner;

                    return {
                        html: CodeMirror.copyState(html, state.html),
                        verbatim: state.verbatim,
                        inner: inner && {
                            type: inner.type,
                            close: inner.close,
                            depth: inner.depth,
                            state: inner.state && CodeMirror.copyState(php, inner.state)
                        }
                    };
                },
                token: function (stream, state) {
                    if (state.inner) {
                        return innerToken(stream, state);
                    }
                    if (isInsidePhpTag(state)) {
                        return html.token(stream, state.html);
                    }

                    var hit = findBlade(stream.string, stream.pos, state.verbatim);

                    if (hit && hit.index === stream.pos) {
                        return openBlade(stream, state, hit);
                    }

                    return tokenUntil(stream, hit ? hit.index : -1, html, state.html);
                },
                blankLine: function (state) {
                    if (state.inner && state.inner.type === 'block') {
                        return 'line-background-lz-php-line';
                    }
                },
                indent: function (state, textAfter, line) {
                    if (state.inner) {
                        return state.inner.state && !/^@endphp/.test(textAfter) ? php.indent(state.inner.state, textAfter, line) : CodeMirror.Pass;
                    }
                    return html.indent ? html.indent(state.html, textAfter, line) : CodeMirror.Pass;
                },
                innerMode: function (state) {
                    return state.inner && state.inner.state
                        ? { state: state.inner.state, mode: php }
                        : { state: state.html, mode: html };
                },
                electricInput: /^\s*(\}|<\/.*?>)$/,
                blockCommentStart: '{{--',
                blockCommentEnd: '--}}',
                isLeazyBlade: true
            };
        }, 'htmlmixed', 'clike', 'php');
    }

    /* "php" di dalam kode PHP, selain itu "html", "css", "javascript", atau "comment". */
    function contextAt(cm, pos) {
        var state = cm.getTokenAt(pos, true).state;

        if (cm.getMode().isLeazyBlade && state.inner) {
            return state.inner.type === 'comment' ? 'comment' : 'php';
        }

        var name = CodeMirror.innerMode(cm.getMode(), state).mode.name;

        return { clike: 'php', css: 'css', javascript: 'javascript' }[name] || 'html';
    }

    /* ------------------------------------------------------------------
     * Penyisip snippet dengan titik isian (Tab / Shift+Tab)
     * ------------------------------------------------------------------ */

    function repeat(text, times) {
        return new Array(times + 1).join(text);
    }

    /* Gaya indentasi berkas yang sedang dibuka: tab, 2 spasi, atau 4 spasi. */
    function detectIndent(cm) {
        var tabs = 0;
        var spaces = 0;
        var smallest = 8;

        cm.eachLine(0, Math.min(cm.lineCount(), 400), function (line) {
            var match = /^(\t+| +)\S/.exec(line.text);

            if (!match) {
                return;
            }
            if (match[1].charAt(0) === '\t') {
                tabs++;
            } else {
                spaces++;
                if (match[1].length > 1) {
                    smallest = Math.min(smallest, match[1].length);
                }
            }
        });

        return tabs >= spaces ? '\t' : repeat(' ', smallest < 4 ? 2 : 4);
    }

    function SnippetSession(cm) {
        this.cm = cm;
        this.stops = [];
        this.active = -1;
        this.range = null;
    }

    SnippetSession.prototype.clear = function () {
        this.stops.forEach(function (mark) { mark.clear(); });
        if (this.range) {
            this.range.clear();
        }
        this.stops = [];
        this.range = null;
        this.active = -1;
    };

    /* Pindah ke isian berikutnya (step 1) atau sebelumnya (step -1). */
    SnippetSession.prototype.move = function (step) {
        var range = this.range && this.range.find();
        var cursor = this.cm.getCursor();

        if (!range || CodeMirror.cmpPos(cursor, range.from) < 0 || CodeMirror.cmpPos(cursor, range.to) > 0) {
            this.clear();
            return false;
        }

        var next = this.active + step;
        var target = this.stops[next] && this.stops[next].find();

        if (!target) {
            if (step > 0) {
                this.clear();
            }
            return step < 0;
        }

        this.active = next;
        this.cm.setSelection(target.from, target.to);

        if (next === this.stops.length - 1) {
            this.clear();
        }

        return true;
    };

    SnippetSession.prototype.insert = function (code, from, to) {
        var cm = this.cm;
        var base = /^\s*/.exec(cm.getLine(from.line))[0].slice(0, from.ch);
        var unit = detectIndent(cm);
        var stops = [];
        var text = '';
        var last = 0;
        var pattern = /\$\{(\d+)(?::([^}]*))?\}/g;
        var match;

        this.clear();

        code = code.split('\n').map(function (line, index) {
            return (index && line ? base : '') + line.replace(/^\t+/, function (tabs) { return repeat(unit, tabs.length); });
        }).join('\n');

        while ((match = pattern.exec(code))) {
            text += code.slice(last, match.index);
            stops.push({ order: Number(match[1]) || 999, from: text.length, to: text.length + (match[2] || '').length });
            text += match[2] || '';
            last = pattern.lastIndex;
        }
        text += code.slice(last);

        var self = this;
        var start = cm.indexFromPos(from);

        cm.operation(function () {
            cm.replaceRange(text, from, to, '+snippet');

            var end = cm.posFromIndex(start + text.length);

            if (!stops.length) {
                cm.setCursor(end);
                return;
            }

            stops.sort(function (a, b) { return a.order - b.order; });
            self.range = cm.markText(from, end, { inclusiveLeft: true, inclusiveRight: true, clearWhenEmpty: false });
            self.stops = stops.map(function (stop) {
                return cm.markText(cm.posFromIndex(start + stop.from), cm.posFromIndex(start + stop.to), {
                    className: 'lz-stop', inclusiveLeft: true, inclusiveRight: true, clearWhenEmpty: false
                });
            });
            cm.setCursor(from);
            self.move(1);
        });
    };

    /* ------------------------------------------------------------------
     * Penutup otomatis untuk {{ }}, {!! !!}, dan {{-- --}}
     * ------------------------------------------------------------------ */

    /*
     * Penutup yang dipasang otomatis diingat selama kursor masih di dalamnya. Karena itu mengetik penutupnya
     * sendiri hanya melewati yang sudah ada, dan Backspace saat masih kosong menghapus keduanya.
     */
    function TagCloser(cm) {
        var CLOSERS = { '{{': '}}', '{!!': '!!}', '{{--': '--}}' };
        var pair = null;
        var skip = null;

        function forget() {
            if (pair) {
                pair.open.clear();
                pair.close.clear();
                pair = null;
            }
        }

        function insert(opener, from, to) {
            var closer = CLOSERS[opener];
            var inside = from.ch + opener.length + 1;

            function mark(start, length) {
                return cm.markText({ line: from.line, ch: start }, { line: from.line, ch: start + length });
            }

            forget();
            cm.replaceRange(opener + repeat(' ', 2) + closer, from, to, '+autoclose');
            cm.setCursor(from.line, inside, { origin: '+autoclose' });
            pair = { opener: opener, closer: closer, open: mark(from.ch, opener.length), close: mark(inside + 1, closer.length) };
        }

        /* Letak pasangan beserta isi di kiri dan kanan kursor, atau null bila kursor sudah di luarnya. */
        function around(cursor) {
            var open = pair && pair.open.find();
            var close = pair && pair.close.find();

            if (!open || !close || CodeMirror.cmpPos(cursor, open.to) < 0 || CodeMirror.cmpPos(cursor, close.from) > 0) {
                forget();
                return null;
            }

            return { open: open, close: close, left: cm.getRange(open.to, cursor), right: cm.getRange(cursor, close.from) };
        }

        function canOpen(cursor, opener) {
            var rest = cm.getLine(cursor.line).slice(cursor.ch);
            var close = rest.search(/\}\}|!!\}/);
            var open = rest.search(/\{\{|\{!!/);

            /* Sedang membungkus kode yang sudah ada, atau melengkapi tanda yang penutupnya sudah ada. */
            if (/^[\w$(\['"]*[\w$(\[]/.test(rest) || (close > -1 && (open < 0 || close < open))) {
                return false;
            }

            return !/php|comment/.test(contextAt(cm, { line: cursor.line, ch: cursor.ch - opener.length }));
        }

        /* Banyaknya huruf penutup yang baru diketik, atau 0 bila itu bagian dari isinya. */
        function typedCloser(place) {
            var left = place.left;

            if (/\S/.test(place.right)) {
                return 0;
            }
            if (pair.closer === '}}') {
                /* Kurung kurawal milik isinya, mis. function () { }, tetap ditulis. */
                return /\}$/.test(left) && left.split('}').length > left.split('{').length ? 1 : 0;
            }

            return left.slice(-2) === pair.closer.slice(0, 2) && /\S/.test(left.slice(0, -2)) ? 2 : 0;
        }

        function leave(cursor, place, typed) {
            var before = cm.getLine(cursor.line).slice(0, cursor.ch - typed);
            var text = before.replace(/\s+$/, '');
            var rest = pair.closer.slice(typed);
            var end;

            cm.replaceRange(text ? ' ' : '', { line: cursor.line, ch: text ? text.length : before.length }, place.close.from, '+autoclose');
            end = pair.close.find().to;
            cm.setCursor(end, null, { origin: '+autoclose' });
            forget();
            skip = { at: end, rest: rest };
        }

        function typed(text) {
            var cursor = cm.getCursor();
            var line = cm.getLine(cursor.line).slice(0, cursor.ch);
            var place;
            var count;

            if (skip) {
                /* Sisa penutup yang diketik setelah kursor melewatinya. */
                if (text === skip.rest.charAt(0) && cursor.line === skip.at.line && cursor.ch === skip.at.ch + 1) {
                    cm.replaceRange('', skip.at, cursor, '+autoclose');
                    skip.rest = skip.rest.slice(1);
                    if (!skip.rest) {
                        skip = null;
                    }
                    return;
                }
                skip = null;
            }

            place = around(cursor);
            if (place) {
                if (text === ' ' && place.left === repeat(' ', 2) && place.right === ' ') {
                    /* Spasinya sudah ada. */
                    cm.replaceRange('', { line: cursor.line, ch: cursor.ch - 1 }, cursor, '+autoclose');
                } else if (pair.opener === '{{' && /^\s*\{$/.test(place.left)) {
                    /* {{{ }}} adalah tanda lain, bukan isi dari {{ }}. */
                    cm.replaceRange('{{{', place.open.from, place.close.to, '+autoclose');
                    forget();
                } else if (pair.opener === '{{' && /^\s*--$/.test(place.left) && !/\S/.test(place.right)) {
                    insert('{{--', place.open.from, place.close.to);
                } else if ((count = typedCloser(place))) {
                    leave(cursor, place, count);
                }
                return;
            }

            ['{{', '{!!'].some(function (opener) {
                if (line.slice(-opener.length) !== opener || line.slice(-3) === '{{{' || !canOpen(cursor, opener)) {
                    return false;
                }
                insert(opener, { line: cursor.line, ch: cursor.ch - opener.length }, cursor);
                return true;
            });
        }

        cm.on('inputRead', function (editor, change) {
            if (change.origin === '+input' && change.text.length === 1 && cm.listSelections().length === 1) {
                cm.operation(function () { typed(change.text[0]); });
            }
        });

        cm.addKeyMap({
            Backspace: function () {
                var place = cm.somethingSelected() || cm.listSelections().length > 1 ? null : around(cm.getCursor());

                if (!place || /\S/.test(place.left + place.right)) {
                    return CodeMirror.Pass;
                }
                cm.replaceRange('', { line: place.open.to.line, ch: place.open.to.ch - 1 }, place.close.to, '+autoclose');
                forget();
            }
        });
    }

    /* ------------------------------------------------------------------
     * Panel dan saran kode
     * ------------------------------------------------------------------ */

    /* Directive yang tidak ada di panel, tetapi tetap disarankan setelah mengetik "@". */
    var EXTRA_DIRECTIVES = [
        ['else', 'Selain itu', '@else'],
        ['elseif', 'Selain itu, jika', '@elseif (${1:$kondisi})'],
        ['isset', 'Jika variabel ada', '@isset(${1:$data})\n\t${0}\n@endisset'],
        ['empty', 'Pesan saat data kosong', '@empty'],
        ['for', 'Ulangi sejumlah kali', '@for ($i = 1; $i <= ${1:5}; $i++)\n\t${0}\n@endfor'],
        ['csrf', 'Wajib di form method post', '@csrf'],
        ['endif', 'Penutup @if', '@endif'],
        ['endforeach', 'Penutup @foreach', '@endforeach'],
        ['endforelse', 'Penutup @forelse', '@endforelse'],
        ['endphp', 'Penutup @php', '@endphp']
    ];

    function remember(key, value) {
        try {
            if (value === undefined) {
                return window.localStorage.getItem(key);
            }
            window.localStorage.setItem(key, value);
        } catch (error) {
            return null;
        }
        return value;
    }

    function element(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    function functionName(call) {
        var match = /^(?:query\(\)->)?(\w+)\(/.exec(call || '');

        return match ? match[1].toLowerCase() : '';
    }

    function init(options) {
        var cm = options.editor;
        var data = options.data;
        var root = options.root;
        var session = new SnippetSession(cm);
        var isBlade = data.language === 'blade';
        var panel = root.querySelector('[data-lz-panel]');
        var toggle = root.querySelector('[data-lz-toggle]');
        var search = root.querySelector('[data-lz-search]');
        var moduleSelect = root.querySelector('[data-lz-module]');
        var list = root.querySelector('[data-lz-list]');
        var preview = root.querySelector('[data-lz-preview]');
        var status = root.querySelector('[data-lz-context]');
        var visible = [];

        if (isBlade) {
            defineBladeMode();
            cm.setOption('mode', 'leazy-blade');
            TagCloser(cm);
        }

        var unit = detectIndent(cm);

        cm.setOption('indentWithTabs', unit === '\t');
        cm.setOption('indentUnit', unit === '\t' ? 4 : unit.length);
        /* Opsi ini sudah dinyalakan sebelum add-on-nya dimuat, jadi perlu dipasang ulang. */
        cm.setOption('matchBrackets', false);
        cm.setOption('matchBrackets', true);

        function moduleName() {
            return moduleSelect.value || 'berita';
        }

        function currentModule() {
            return data.modules.filter(function (row) { return row.name === moduleName(); })[0] || null;
        }

        function fill(code) {
            return code.replace(/\$\{modul\}/g, moduleName());
        }

        /* Contoh kode untuk dibaca: titik isian diganti teks bawaannya. */
        function plain(code) {
            return fill(code).replace(/\$\{\d+(?::([^}]*))?\}/g, '$1').replace(/\t/g, repeat(' ', 2));
        }

        /* Field milik modul yang dipilih, mis. $row->field('link_survei') */
        function fieldGroup() {
            var module = currentModule();

            if (!isBlade || !module || (!module.fields.length && !module.loop.length)) {
                return null;
            }

            var items = module.fields.map(function (field) {
                var call = '$${1:' + options.variable + "}->field('" + field.key + "')";

                return { label: field.label, prefix: '', note: 'Field ' + field.key, code: '{{ ' + call + ' }}', call: call };
            });

            if (module.loop.length) {
                items.push({
                    label: 'Data berulang', prefix: '', note: module.loop.map(function (field) { return field.label; }).join(', '),
                    code: '@foreach ($${1:' + options.variable + '}->data as $item)\n' + module.loop.map(function (field) {
                        return '\t{{ $item->' + field.key + " ?? '' }}\n";
                    }).join('') + '@endforeach',
                    call: '$${1:' + options.variable + '}->data'
                });
            }

            return { title: 'Field ' + module.title, icon: 'fa fa-tags', items: items };
        }

        function groups() {
            var all = data.groups.slice();
            var fields = fieldGroup();

            if (fields) {
                var position = all.findIndex(function (group) { return group.title === 'Ambil Data'; });

                all.splice(position + 1, 0, fields);
            }

            return all;
        }

        function allItems() {
            return groups().reduce(function (items, group) { return items.concat(group.items); }, []);
        }

        function notify(message) {
            if (typeof window.notif === 'function') {
                window.notif(message, 'warning');
            } else {
                window.alert(message);
            }
        }

        /* ---- Menyisipkan dari panel ---- */

        function insertItem(item) {
            var cursor = cm.getCursor('to');
            var insidePhp = contextAt(cm, cursor) === 'php';

            if (insidePhp && !item.call) {
                notify('Kursor sedang berada di dalam kode PHP. Klik dulu baris HTML di editor, lalu pilih snippet ini lagi.');
                cm.focus();
                return;
            }

            var code = fill(insidePhp ? item.call : item.code);
            var line = cm.getLine(cursor.line);

            /* Kode beberapa baris selalu dimulai di baris sendiri. */
            if (code.indexOf('\n') > -1 && /\S/.test(line)) {
                var indent = /^\s*/.exec(line)[0];

                cursor = { line: cursor.line, ch: line.length };
                cm.replaceRange('\n' + indent, cursor, cursor, '+snippet');
                cursor = { line: cursor.line + 1, ch: indent.length };
            }

            session.insert(code, cursor, cursor);
            cm.focus();
            cm.scrollIntoView(null, 80);

            if (isNarrow()) {
                setOpen(false);
            }
        }

        /* ---- Panel ---- */

        function showPreview(item) {
            var insidePhp = contextAt(cm, cm.getCursor('to')) === 'php';

            preview.textContent = plain(insidePhp && item.call ? item.call : item.code);
        }

        function matches(item, words) {
            var haystack = [item.label, item.prefix, item.note, item.call, item.code].join(' ').toLowerCase();

            return words.every(function (word) { return haystack.indexOf(word) > -1; });
        }

        function render() {
            var words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
            var openGroups = {};

            list.querySelectorAll('details').forEach(function (node) { openGroups[node.dataset.title] = node.open; });
            list.textContent = '';
            visible = [];

            groups().forEach(function (group, index) {
                var items = words.length ? group.items.filter(function (item) { return matches(item, words); }) : group.items;

                if (!items.length) {
                    return;
                }

                var box = element('details', 'lz-group');
                var head = element('summary');
                var icon = element('i', group.icon);

                box.dataset.title = group.title;
                box.open = words.length > 0 || (openGroups[group.title] === undefined ? index === 0 : openGroups[group.title]);
                icon.setAttribute('aria-hidden', 'true');
                head.appendChild(icon);
                head.appendChild(element('span', '', group.title));
                head.appendChild(element('small', '', String(items.length)));
                box.appendChild(head);

                items.forEach(function (item) {
                    var button = element('button', 'lz-item');
                    var title = element('span', 'lz-item__title', item.label);

                    button.type = 'button';
                    if (item.prefix) {
                        title.appendChild(element('kbd', '', item.prefix));
                    }
                    button.appendChild(title);
                    if (item.note) {
                        button.appendChild(element('span', 'lz-item__note', item.note));
                    }
                    button.addEventListener('click', function () { insertItem(item); });
                    button.addEventListener('mouseenter', function () { showPreview(item); });
                    button.addEventListener('focus', function () { showPreview(item); });
                    box.appendChild(button);
                    visible.push(item);
                });

                list.appendChild(box);
            });

            if (!visible.length) {
                list.appendChild(element('p', 'lz-empty', 'Tidak ada snippet yang cocok. Coba kata lain, misalnya "menu" atau "berita".'));
            }
        }

        function isNarrow() {
            return window.matchMedia('(max-width: 991px)').matches;
        }

        function setOpen(open, save) {
            root.classList.toggle('is-open', open);
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (save) {
                remember('lz-snippet-panel', open ? '1' : '0');
            }
            cm.refresh();
        }

        data.modules.forEach(function (module) {
            moduleSelect.appendChild(new Option(module.title, module.name));
        });

        /* Berkas /layanan/index.blade.php langsung memakai modul "layanan". */
        [options.folder, remember('lz-snippet-module'), 'berita'].some(function (name) {
            var known = name && data.modules.some(function (module) { return module.name === name; });

            if (known) {
                moduleSelect.value = name;
            }
            return known;
        });

        moduleSelect.addEventListener('change', function () {
            remember('lz-snippet-module', moduleSelect.value);
            preview.textContent = '';
            render();
        });
        search.addEventListener('input', render);
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (visible.length) {
                    insertItem(visible[0]);
                }
            } else if (event.key === 'Escape') {
                /* Cukup kembali ke kode; layar penuh tetap terbuka. */
                event.stopPropagation();
                cm.focus();
            }
        });
        toggle.addEventListener('click', function () {
            var open = panel.hidden;

            setOpen(open, !isNarrow());
            if (open) {
                search.focus();
            }
        });

        /* ---- Saran kode saat mengetik ---- */

        function hint(word, label, note, code) {
            return {
                text: word,
                word: word,
                code: code,
                render: function (node) {
                    node.appendChild(element('b', '', word));
                    node.appendChild(element('span', '', label + (note ? ' · ' + note : '')));
                },
                hint: function (editor, chosen, choice) {
                    session.insert(fill(choice.code), choice.from || chosen.from, choice.to || chosen.to);
                }
            };
        }

        function propertyHints(name, typed) {
            var sets = data.properties;
            var key = Object.keys(sets).filter(function (id) { return sets[id].vars.indexOf(name) > -1; })[0] || 'post';
            var hints = Object.keys(sets[key].items).map(function (property) {
                return hint(property, sets[key].items[property], '', property);
            });
            var module = currentModule();

            if (key === 'post' && module) {
                module.fields.forEach(function (field) {
                    var call = "field('" + field.key + "')";

                    hints.push(hint(call, field.label, 'field ' + module.title, call));
                });
            }

            return hints.filter(function (row) { return row.word.toLowerCase().indexOf(typed) === 0; });
        }

        function collectHints(manual) {
            var cursor = cm.getCursor();
            var before = cm.getLine(cursor.line).slice(0, cursor.ch);
            var context = contextAt(cm, cursor);
            var type = cm.getTokenTypeAt(cursor) || '';
            var match;
            var found = [];

            if (context === 'comment' || /string|comment/.test(type)) {
                return null;
            }

            if (context === 'php') {
                if ((match = /query\(\)->(\w*)$/.exec(before))) {
                    allItems().forEach(function (item) {
                        if (/^query\(\)->/.test(item.call || '') && functionName(item.call).indexOf(match[1].toLowerCase()) === 0) {
                            found.push(hint(functionName(item.call), item.label, '', item.call.replace('query()->', '')));
                        }
                    });
                } else if ((match = /\$(\w+)\??->(\w*)$/.exec(before))) {
                    found = propertyHints(match[1], match[2].toLowerCase());
                    match = [match[2], match[2]];
                } else if ((match = /(?:^|[^\w$>])(\w+)$/.exec(before)) && (manual || match[1].length > 2)) {
                    allItems().forEach(function (item) {
                        var word = match[1].toLowerCase();
                        var name = functionName(item.call) || item.prefix;

                        if (item.call && item.prefix && (name.indexOf(word) === 0 || item.prefix.indexOf(word) === 0)) {
                            found.push(hint(name, item.label, '', item.call));
                        }
                    });
                } else if (manual && !match) {
                    match = ['', ''];
                    allItems().forEach(function (item) {
                        if (item.call && item.prefix) {
                            found.push(hint(functionName(item.call) || item.prefix, item.label, '', item.call));
                        }
                    });
                }
            } else if (isBlade && (match = /(?:^|[^\w@])(@(\w*))$/.exec(before)) && context === 'html') {
                var typed = match[2].toLowerCase();

                data.groups.forEach(function (group) {
                    group.items.forEach(function (item) {
                        if (group.title === 'Blade Dasar' || item.prefix === 'include') {
                            if (/^@/.test(item.code) && item.prefix.indexOf(typed) === 0) {
                                found.push(hint('@' + item.prefix, item.label, '', item.code));
                            }
                        }
                    });
                });
                EXTRA_DIRECTIVES.forEach(function (row) {
                    if (row[0].indexOf(typed) === 0) {
                        found.push(hint('@' + row[0], row[1], '', row[2]));
                    }
                });
            } else if (manual && context === 'html' && !/tag|attribute/.test(type)) {
                match = /([\w-]*)$/.exec(before);
                allItems().forEach(function (item) {
                    if (item.prefix && item.prefix.indexOf(match[1].toLowerCase()) === 0) {
                        found.push(hint(item.prefix, item.label, '', item.code));
                    }
                });
            }

            if (!found.length) {
                return null;
            }

            return { list: found, from: { line: cursor.line, ch: cursor.ch - match[1].length }, to: cursor };
        }

        function suggest(manual) {
            if (!CodeMirror.showHint) {
                return;
            }

            CodeMirror.showHint(cm, function () { return collectHints(manual); }, {
                completeSingle: false,
                closeCharacters: /[\s()\[\]{};,]/,
                extraKeys: {
                    /* Kata yang sudah lengkap: Enter tetap membuat baris baru. */
                    Enter: function (editor, handle) {
                        var result = handle.data;
                        var typed = editor.getRange(result.from, editor.getCursor());

                        if (result.list.some(function (row) { return row.word === typed; })) {
                            handle.close();
                            return CodeMirror.Pass;
                        }
                        handle.pick();
                    }
                }
            });
        }

        function expandPrefix() {
            var cursor = cm.getCursor();
            var context = contextAt(cm, cursor);
            var type = cm.getTokenTypeAt(cursor) || '';
            var match = /@?[\w-]+$/.exec(cm.getLine(cursor.line).slice(0, cursor.ch));

            if (!match || (context !== 'php' && context !== 'html')) {
                return false;
            }
            if (/string|comment/.test(type) || (context === 'html' && /tag|attribute/.test(type))) {
                return false;
            }

            var word = match[0].replace('@', '');
            var item = allItems().filter(function (row) {
                var code = context === 'php' ? row.call : row.code;

                return code && row.prefix === word && (match[0] === word || code.charAt(0) === '@');
            })[0];

            if (!item) {
                return false;
            }

            session.insert(fill(context === 'php' ? item.call : item.code), { line: cursor.line, ch: cursor.ch - match[0].length }, cursor);
            return true;
        }

        cm.addKeyMap({
            Tab: function () {
                if (session.active > -1 && session.move(1)) {
                    return;
                }
                if (cm.somethingSelected() || !expandPrefix()) {
                    return CodeMirror.Pass;
                }
            },
            'Shift-Tab': function () {
                if (session.active > -1 && session.move(-1)) {
                    return;
                }
                return CodeMirror.Pass;
            },
            Esc: function () {
                session.clear();
                return CodeMirror.Pass;
            },
            'Ctrl-Space': function () { suggest(true); },
            'Alt-Space': function () { suggest(true); }
        });

        cm.on('inputRead', function (editor, change) {
            if (!cm.state.completionActive && change.origin === '+input' && /[\w>@]$/.test(change.text[0])) {
                suggest(false);
            }
        });

        var statusTimer = null;

        cm.on('cursorActivity', function () {
            window.clearTimeout(statusTimer);
            statusTimer = window.setTimeout(function () {
                var context = contextAt(cm, cm.getCursor('to'));

                root.dataset.context = context;
                status.textContent = {
                    php: 'Kursor di dalam PHP: yang disisipkan fungsinya saja',
                    css: 'Kursor di dalam CSS',
                    javascript: 'Kursor di dalam JavaScript',
                    comment: 'Kursor di dalam catatan'
                }[context] || 'Kursor di HTML: yang disisipkan blok lengkap';
            }, 120);
        });

        render();
        setOpen(!isNarrow() && remember('lz-snippet-panel') !== '0');

        return { insert: insertItem, suggest: suggest, session: session, context: function () { return contextAt(cm, cm.getCursor('to')); } };
    }

    window.LzTemplateEditor = { init: init, defineBladeMode: defineBladeMode };
})(window, document);
