{{-- Satu baris folder/berkas di panel berkas editor template. Data: Support/TemplateFiles.php --}}
@if($node['type'] === 'dir')
    @php
        $isOpen = str_starts_with($active, $node['path'] . '/');
        $groupId = 'lz-dir-' . md5($node['path']);
    @endphp
    <li class="lz-node" data-lz-dir="{{ $node['path'] }}">
        <div class="lz-row">
            <button type="button" class="lz-row__main" data-lz-folder aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                aria-controls="{{ $groupId }}" title="{{ ltrim($node['path'], '/') }}">
                <i class="fa fa-chevron-right lz-row__arrow" aria-hidden="true"></i>
                <i class="fa fa-folder lz-row__icon lz-icon--folder" aria-hidden="true"></i>
                <span class="lz-row__name" data-lz-name>{{ $node['name'] }}</span>
            </button>
            <span class="lz-row__actions">
                <button type="button" data-lz-create="file" title="Berkas baru di {{ $node['name'] }}" aria-label="Berkas baru di {{ $node['name'] }}"><i class="fa fa-file-circle-plus" aria-hidden="true"></i></button>
                <button type="button" data-lz-create="dir" title="Folder baru di {{ $node['name'] }}" aria-label="Folder baru di {{ $node['name'] }}"><i class="fa fa-folder-plus" aria-hidden="true"></i></button>
                <button type="button" data-lz-delete="dir" data-path="{{ $node['path'] }}" title="Hapus folder {{ $node['name'] }}" aria-label="Hapus folder {{ $node['name'] }}"><i class="fa fa-trash-alt" aria-hidden="true"></i></button>
            </span>
        </div>
        <ul id="{{ $groupId }}" class="lz-nodes" @unless($isOpen) hidden @endunless>
            @foreach($node['children'] as $child)
                @include('cms::backend.layout.template-explorer-node', ['node' => $child])
            @endforeach
        </ul>
    </li>
@else
    @php
        $isActive = $active === $node['edit'];
        // "detail.blade.php" ditulis "detail" + ekstensi redup supaya namanya cepat terbaca
        $suffix = str_ends_with($node['name'], '.blade.php') ? '.blade.php' : strrchr($node['name'], '.');
    @endphp
    <li class="lz-node" data-lz-file="{{ $node['path'] }}">
        <div class="lz-row {{ $isActive ? 'is-active' : '' }}">
            <a wire:navigate class="lz-row__main" href="{{ route('appearance.editor') . '?edit=' . enc64($node['edit']) }}"
                title="{{ $node['title'] }}{{ $node['missing'] ? ' (belum ada, dibuat saat dibuka)' : '' }}" @if($isActive) aria-current="page" @endif>
                <i class="{{ ['blade' => 'fab fa-laravel', 'php' => 'fab fa-php', 'css' => 'fab fa-css3-alt', 'js' => 'fab fa-js', 'html' => 'fab fa-html5'][$node['icon']] ?? 'fa fa-file-alt' }} lz-row__icon lz-icon--{{ $node['icon'] }}" aria-hidden="true"></i>
                <span class="lz-row__name {{ $node['missing'] ? 'is-missing' : '' }}"><span data-lz-name>{{ substr($node['name'], 0, -strlen($suffix)) }}</span><span class="lz-row__suffix">{{ $suffix }}</span></span>
                @if($node['badge'])
                    <span class="lz-row__badge">{{ $node['badge'] }}</span>
                @endif
                <span class="lz-row__dirty" aria-hidden="true"></span>
            </a>
            @if($node['deletable'])
                <span class="lz-row__actions">
                    <button type="button" data-lz-delete="file" data-path="{{ $node['path'] }}" title="Hapus {{ $node['name'] }}" aria-label="Hapus {{ $node['name'] }}"><i class="fa fa-trash-alt" aria-hidden="true"></i></button>
                </span>
            @endif
        </div>
    </li>
@endif
