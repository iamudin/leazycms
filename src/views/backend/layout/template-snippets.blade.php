{{--
    Skrip snippet dan highlight Blade untuk editor template. Gayanya di template-editor-style.blade.php.
    Dipasang di dalam .lz-editor setelah CodeMirror dibuat. Isi snippet: Support/TemplateSnippets.php
--}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.1/addon/hint/show-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.1/addon/edit/matchbrackets.min.js"></script>
<script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/template-editor.js') !!}</script>
<script>
    window.LzTemplateEditor && window.LzTemplateEditor.init({
        editor: window.editor,
        root: document.querySelector('.lz-editor'),
        variable: @json($snippetVariable),
        folder: @json($snippetFolder),
        data: {!! json_encode($snippets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}
    });
</script>
