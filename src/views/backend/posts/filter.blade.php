{{-- Pencarian dan saringan daftar modul. Pilihan per website utama diisi setelah websitenya dipilih. --}}
@php
    $perWebsite = config('modules.multisite_enabled') && is_main_domain();
    $induk = current_module()->form->post_parent;
    $tipe = get_post_type();
@endphp
<div class="tnt-saring pos-saring">
    <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" id="pos-cari" class="tnt-isian" placeholder="Cari {{ Str::lower($module->title) }}…" aria-label="Cari" autocomplete="off"></div>
    @if($perWebsite)
        @php
            $jumlah = query()->onType($tipe)->toBase()->selectRaw('tenant_id, count(*) as n')->whereNull('deleted_at')->groupBy('tenant_id')->pluck('n', 'tenant_id');
            $tanpa = $jumlah[''] ?? 0;
        @endphp
        <select id="tenant_id" class="tnt-isian" aria-label="Website" data-saring>
            <option value="">Semua website</option>
            @if($tanpa)<option value="main">Tanpa website ({{ $tanpa }})</option>@endif
            @foreach(\Leazycms\Web\Models\Tenant::whereIn('status', ['active', 'maintenance', 'suspended'])->orderBy('domain')->get(['id', 'domain']) as $t)<option value="{{ $t->id }}">{{ $t->domain }} ({{ $jumlah[$t->id] ?? 0 }})</option>@endforeach
        </select>
    @endif
    <button type="button" class="tnt-tombol" id="pos-buka-saring" aria-expanded="false" aria-controls="pos-lanjut"><i class="fa fa-filter" aria-hidden="true"></i> Saringan <span class="pos-lencana" id="pos-jumlah-saring" hidden></span></button>
    <button type="button" class="tnt-tombol" id="pos-reset" hidden><i class="fa fa-times" aria-hidden="true"></i> Hapus saringan</button>
    <input type="hidden" id="status">
</div>
<div class="pos-lanjut" id="pos-lanjut">
    @if(current_module()->form->category)
        <label>Kategori<select id="category_id" class="tnt-isian" data-saring data-pilihan="categories"><option value="">Semua kategori</option>
            @unless($perWebsite)@foreach(query()->index_category($tipe) as $row)<option value="{{ $row->id }}">{{ $row->name }} ({{ $row->posts_count }})</option>@endforeach @endunless
        </select></label>
    @endif
    @if(current_module()->form->tag)
        <label>Tag<select id="tag_id" class="tnt-isian" data-saring data-pilihan="tags"><option value="">Semua tag</option>
            @unless($perWebsite)@foreach(query()->index_tags($tipe) as $row)<option value="{{ $row->id }}">{{ $row->name }} ({{ $row->posts_count }})</option>@endforeach @endunless
        </select></label>
    @endif
    @if($induk)
        <label>{{ $induk[0] }}<select id="parent_id" class="selectpicker tnt-isian" data-live-search="true" data-saring data-pilihan="parents"><option value="">Semua</option>
            @unless($perWebsite)
                @php
                    $daftarInduk = query()->with('parent.parent.parent')->onType($induk[1])->published()->select('title', 'id', 'parent_id', 'category_id')
                        ->when(isset($induk[2]), fn ($q) => $q->whereHas('category', fn ($q) => $q->whereSlug($induk[2])))->get();
                @endphp
                @foreach($daftarInduk as $row)<option value="{{ $row->id }}">{{ $row->title }}{{ $row->parent ? ' - ' . $row->parent->title . ($row->parent->parent ? ' - ' . $row->parent->parent->title : '') : '' }}</option>@endforeach
            @endunless
        </select></label>
        @push('styles')
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
        @endpush
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-id_ID.min.js"></script>
        @endpush
    @endif
    <label>Penulis<select id="user_id" class="tnt-isian" data-saring data-pilihan="authors"><option value="">Semua penulis</option>
        @unless($perWebsite)@foreach(query()->index_author(current_module()->name) as $row)<option value="{{ $row->id }}">{{ $row->name }} ({{ $row->posts_count }})</option>@endforeach @endunless
    </select></label>
    <label>Dibuat mulai<input type="date" id="from_date" class="tnt-isian" data-saring></label>
    <label>Dibuat sampai<input type="date" id="to_date" class="tnt-isian" data-saring></label>
</div>
