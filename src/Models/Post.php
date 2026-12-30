<?php

namespace Leazycms\Web\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Leazycms\FLC\Traits\Commentable;
use Leazycms\Web\Models\BaseModel;

class Post extends BaseModel
{
    use SoftDeletes, Commentable;
    protected static $requestCache = [];
    protected static $registryChecked = [];

    /** Hasil pemeriksaan isi pada penyimpanan terakhir, lihat ContentGuard. */
    public ?array $pemeriksaan = null;

    public $selected = ['id', 'description', 'redirect_to', 'short_content', 'type', 'category_id', 'user_id', 'title', 'created_at', 'updated_at', 'deleted_at', 'parent_id', 'media', 'media_description', 'url', 'slug', 'data_field', 'data_loop', 'pinned', 'sort', 'status', 'shortcut', 'shortcut_counter', 'custom_page', 'visited', 'allow_comment', 'password'];

    protected $fillable = [
        'custom_page',
        'slug_edited',
        'short_content',
        'title',
        'slug',
        'content',
        'url',
        'media',
        'media_description',
        'keyword',
        'description',
        'parent_id',
        'category_id',
        'user_id',
        'pinned',
        'parent_type',
        'type',
        'redirect_to',
        'status',
        'allow_comment',
        'mime',
        'data_field',
        'data_loop',
        'created_at',
        'sort',
        'password',
        'deleteable',
        'shortcut',
        'visited'
    ];
    protected $casts = [
        'data_field' => 'array',
        'data_loop' => 'array',
        'allow_comment' => 'string',
        'pinned' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function boot()
    {
        parent::boot();

        static::deleting(function ($post) {
            if ($post->isForceDeleting()) {
                $post->tags()->detach();
                foreach ($post->files as $row) {
                    $row->deleteFile();
                }

                // Hapus file pada kolom media (jika ada) apabila tidak digunakan oleh post lain
                if (!empty($post->media)) {
                    $fileName = basename(parse_url($post->media, PHP_URL_PATH));
                    $isUsedElsewhere = self::where('media', 'like', "%{$fileName}%")
                        ->where('id', '!=', $post->id)
                        ->exists();

                    if (!$isUsedElsewhere) {
                        $fileModel = \Leazycms\FLC\Models\File::where('file_name', $fileName)->first();
                        if ($fileModel) {
                            $fileModel->deleteFile();
                        }
                    }
                }
            }
            // Flush cache dilakukan sekali di event "deleted" (setelah data benar-benar terhapus).
        });

        static::saving(function ($post) {
            $isExternalMedia = $post->media && str_starts_with($post->media, 'http');
            if (empty($post->media) && !empty($post->content) || ($post->media && !$isExternalMedia && !media_exists($post->media))) {
                if (!empty($post->media) && !$isExternalMedia && !media_exists($post->media)) {
                    $post->media = null;
                }

                libxml_use_internal_errors(true);
                $dom = new \DOMDocument();
                $dom->loadHTML('<?xml encoding="utf-8" ?>' . $post->content);
                $imgs = $dom->getElementsByTagName('img');

                foreach ($imgs as $img) {
                    $src = $img->getAttribute('src');
                    if (strpos($src, 'data:image') !== 0) {
                        // Simpan ke dalam cache langsung saat saving
                        Cache::put($post->getCacheHost() . ':thumbnail:' . $post->id, $src);
                        break;
                    }
                }
            }
            \Leazycms\Web\Support\ContentGuard::sebelumSimpan($post);
            // Flush cache dilakukan sekali di event "saved" (Eloquent selalu memicu "saved"
            // setelah "created"/"updated"), sebelumnya cache di-flush 2-3x per penyimpanan.
        });

        static::saved(function ($post) {
            \Leazycms\Web\Support\ContentGuard::sesudahSimpan($post);
            if (!empty($post->media) && media_exists($post->media)) {
                // Jika ada media baru, hapus cache thumbnail karena sudah tidak diperlukan
                Cache::forget($post->getCacheHost() . ':thumbnail:' . $post->id);
            }

            try {
                self::flushCacheTags(self::postCacheTags($post));
            } catch (\Exception $e) {
                Log::warning('Cache flush error on saved: ' . $e->getMessage());
            }
        });

        static::deleted(function ($post) {
            if ($post->isForceDeleting()) {
                \Leazycms\Web\Support\ContentGuard::lupakan($post);
            }
            try {
                self::flushCacheTags(self::postCacheTags($post));
            } catch (\Exception $e) {
                Log::warning('Cache flush error on deleted: ' . $e->getMessage());
            }
        });
    }

    public function getTenantDomainAttribute()
    {
        if (!config('modules.multisite_enabled') || empty($this->tenant_id)) {
            return null;
        }

        static $tenantDomains = [];
        if (array_key_exists($this->tenant_id, $tenantDomains)) {
            return $tenantDomains[$this->tenant_id];
        }

        if (app()->has('tenant') && function_exists('tenant')) {
            $currentTenant = tenant();
            if ($currentTenant && $currentTenant->id == $this->tenant_id) {
                $tenantDomains[$this->tenant_id] = $currentTenant->domain;
                return $currentTenant->domain;
            }
        }

        $domain = \Illuminate\Support\Facades\Cache::rememberForever("tenant_domain_{$this->tenant_id}", function () {
            return \Leazycms\Web\Models\Tenant::find($this->tenant_id)?->domain ?: '';
        });

        $domain = $domain === '' ? null : $domain;
        $tenantDomains[$this->tenant_id] = $domain;
        return $domain;
    }

    private static function getCurrentHost(): string
    {
        if (app()->runningInConsole()) {
            return config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) : 'localhost';
        }
        return config('modules.multisite_enabled') && app()->has('tenant') ? tenant()->domain : request()->getHost();
    }

    public function getCacheHost(): string
    {
        if (config('modules.multisite_enabled') && $this->tenant_domain) {
            return $this->tenant_domain;
        }
        return self::getCurrentHost();
    }

    private static function postCacheTags(self $post): array
    {
        return ['posts', "type_{$post->type}", 'categories', 'tags', 'authors'];
    }
    public function user()
    {
        return $this->belongsTo(User::class)->select(['id', 'name', 'url', 'photo', 'level']);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function parent()
    {
        return $this->belongsTo(Post::class, 'parent_id', 'id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class)->select(['id', 'name', 'url', 'slug']);
    }

    public function childs()
    {
        return $this->hasMany(Post::class, 'parent_id', 'id')->select($this->selected);
    }

    public function child()
    {
        return $this->hasOne(Post::class, 'parent_id', 'id')->select($this->selected);
    }

    public function setContentAttribute($value)
    {
        if (config('modules.multisite_enabled') && !empty($this->tenant_id) && is_main_domain()) {
            if ($this->tenant_domain) {
                $domain = $this->tenant_domain;
                $value = preg_replace('/src="https?:\/\/' . preg_quote($domain, '/') . '\/media\//i', 'src="/media/', (string) $value);
            }
        }
        $this->attributes['content'] = $value;
    }

    public function getContentAttribute($value)
    {
        return \Leazycms\Web\Support\PageExtras::tandai($this, $this->isiTampil($value));
    }

    /**
     * Isi untuk $detail->content (Ultra-High Performance)
     */
    private function isiTampil($value)
    {
        if (empty($value)) {
            return $value;
        }

        // 1. Lewatkan jika sedang di halaman Admin panel / CLI Console
        if (request()->is(admin_path() . '*') || app()->runningInConsole()) {
            return $value;
        }

        // 2. Bungkus dengan summernote-content jika belum dibungkus
        if ($this->type != 'docs' && function_exists('wrap_summernote_content')) {
            $trimmed = trim($value);
            $isWrapped = (str_starts_with($trimmed, '<div class="summernote-content">') && str_ends_with($trimmed, '</div>'))
                || (bool) preg_match('/^<div\s+class=["\'](?:[^"\']*\s+)?summernote-content(?:\s+[^"\']*)?["\']\s*>(.*)<\/div>$/si', $trimmed);

            if (!$isWrapped) {
                $value = wrap_summernote_content($value);
            }
        }

        // 3. Abaikan iklan jika Singlesite (multisite tidak aktif)
        if (!config('modules.multisite_enabled')) {
            return $value;
        }

        // 4. Pengecualian jika Tenant Bebas Iklan
        $isBebasIklan = in_array(get_option('bebas_iklan', '0'), ['1', 1, 'true', true, 'Y', 'y'], true);
        if ($isBebasIklan) {
            return $value;
        }

        // 5. Render banner iklan khusus untuk kategori 'in_article'
        $adHtml = function_exists('render_master_ad') ? render_master_ad('in_article') : '';
        if (empty($adHtml)) {
            return $value;
        }

        // 6. Cek cepat sebelum regex (Short-circuit optimization: jika artikel tidak punya tag </p>)
        if (stripos($value, '</p>') === false) {
            return $value . $adHtml;
        }

        // 7. Ambil posisi target paragraf (default: 2)
        $targetParagraph = (int) (get_option('master_ad_paragraph') ?? 2);

        return $this->insertAdAfterParagraph($value, $adHtml, $targetParagraph);
    }

    /**
     * Helper untuk menyisipkan HTML setelah tag </p> ke-N
     */
    protected function insertAdAfterParagraph(string $content, string $adHtml, int $paragraphNumber = 2): string
    {
        $count = 0;

        $modified = preg_replace_callback('/(<\/p>)/i', function ($matches) use (&$count, $paragraphNumber, $adHtml) {
            $count++;
            if ($count === $paragraphNumber) {
                return $matches[1] . $adHtml;
            }
            return $matches[1];
        }, $content);

        // Jika paragraf kurang dari target (misal artikel hanya 1 paragraf), sisipkan di akhir
        if ($count < $paragraphNumber && $count > 0) {
            $modified .= $adHtml;
        }

        return $modified;
    }

    public function getThumbnailAttribute()
    {
        if ($this->media) {
            if (str_starts_with($this->media, 'http')) {
                return $this->media;
            }

            // url() sudah otomatis mengecek isExists() via cache MediaHandler
            $tenantDomain = (config('modules.multisite_enabled') && app()->has('tenant')) ? $this->tenant_domain : null;
            $url = media($this->media, $tenantDomain)->url();

            return $url ?: noimage();
        }

        // Cek cache fallback dari first-image content
        $cacheKey = $this->getCacheHost() . ':thumbnail:' . $this->id;
        $media = Cache::get($cacheKey);

        if ($media) {
            if (str_starts_with($media, 'http')) {
                return $media;
            }
            $tenantDomain = (config('modules.multisite_enabled') && app()->has('tenant')) ? $this->tenant_domain : null;
            $url = media($media, $tenantDomain)->url();
            return $url ?: noimage();
        }

        return noimage();
    }
    public function getThumbnailTextAttribute()
    {
        return $this->media_description ? $this->media_description : null;
    }
    public function getCreatedAttribute()
    {
        return $this->created_at->translatedFormat('d F Y H:i T');
    }

    public function getUpdatedAttribute()
    {
        return $this->updated_at->format('d F Y H:i T');
    }
    public function getDateAttribute()
    {
        return $this->created_at->format('d');
    }
    public function getYearAttribute()
    {
        return $this->created_at->format('Y');
    }
    /**
     * URL publik post. Saat multisite aktif, domain diambil dari tenant pemilik post
     * (atau tenant aktif jika post tidak punya tenant_id): parked domain jika ada,
     * selain itu domain tenant.
     */
    public function getLinkAttribute()
    {
        $path = ltrim((string) ($this->url ?? ''), '/');

        if (!config('modules.multisite_enabled')) {
            return url($path);
        }

        $tenantId = $this->tenant_id;
        if (empty($tenantId) && app()->has('tenant') && function_exists('tenant') && tenant()) {
            $tenantId = tenant()->id;
        }

        $domain = Tenant::activeDomainOf($tenantId);
        if (!$domain || strcasecmp($domain, request()->getHost()) === 0) {
            return url($path);
        }

        $scheme = parse_url(url('/'), PHP_URL_SCHEME) ?: 'https';
        return $scheme . '://' . $domain . ($path !== '' ? '/' . $path : '');
    }
    public function getMonthAttribute()
    {
        return $this->created_at->format('F');
        ;
    }
    public function getFieldAttribute()
    {
        return is_array($this->data_field) ? (object) $this->data_field : $this->data_field;
    }

    public function field(?string $key = null, $default = null)
    {
        if (is_null($key)) {
            return null;
        }

        return data_get($this->data_field, $key, $default);
    }
    public function getDataAttribute()
    {
        return collect($this->data_loop)->map(fn($item) => is_array($item) ? (object) $item : $item);
    }
    public function getThumbnailDescriptionAttribute()
    {
        return $this->media_description;
    }

    public function getTtsButtonAttribute()
    {
        if (empty($this->content)) {
            return null;
        }
        return new \Illuminate\Support\HtmlString(view('cms::layouts.detail_tts', ['post' => $this])->render());
    }

    function count($type)
    {
        return $this->onType($type)->published()->count();
    }
    function scopeOnType($query, $type)
    {
        return $query->whereType($type);
    }
    function scopeFieldFilter($query, $arr)
    {

        foreach ($arr as $key => $value) {
            $query = $query->where('data_field->' . $key, $value);
        }
        return $query;
    }
    function scopePublished($query)
    {
        return $query->whereStatus('publish');
    }
    function scopePinned($query)
    {
        return $query->wherePinned('Y');
    }

    function scopeWithCountVisitors($query)
    {
        return $query->withCount('visitors');
    }

    function scopeSelectedColumn($query)
    {
        return $query->select(array_merge($this->selected, app()->has('tenant') ? ['tenant_id'] : []));
    }
    function scopeLikeSlug($query, $slug)
    {
        return $query->where('slug', 'like', $slug . '%');
    }
    function cachedpost($type = null)
    {
        if (!$type)
            return collect([]);
        $cacheKey = self::getCurrentHost() . ":cachedpost:{$type}";
        if (app()->has('tenant')) {
            $cacheKey .= ':tenant';
        }
        if (isset(self::$requestCache[$cacheKey])) {
            return self::$requestCache[$cacheKey];
        }
        $data = Cache::get($cacheKey, []);
        return self::$requestCache[$cacheKey] = collect($data);
    }

    public function categories($type)
    {
        $cacheKey = self::getCurrentHost() . ":categories_list:{$type}";
        $tags = ['categories', "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type) {
            return Category::select('id', 'name', 'url', 'slug', 'icon', 'description')
                ->onType($type)
                ->published()
                ->orderBy('sort', 'ASC')
                ->get();
        });
    }



    function index_limit($type, $limit)
    {
        $module = get_module($type);
        $category = $module?->form?->category ? ['category'] : [];
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:limit:{$limit}";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type, $limit, $category) {
            return $this->selectedColumn()
                ->with(array_merge(['user'], $category))
                ->withTenant()
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->limit($limit)
                ->get();
        });
    }
    function index_author($type = false)
    {
        $typeKey = $type ?: 'all';
        $cacheKey = self::getCurrentHost() . ":authors:{$typeKey}";
        $tags = $type ? ['authors', "type_{$type}"] : ['authors'];

        return $this->getCached($cacheKey, $tags, function () use ($type) {
            if ($type) {
                return User::whereHas('posts')->withCount([
                    'posts' => function ($q) use ($type) {
                        $q->published()->onType($type);
                    }
                ])->get();
            }

            return User::whereHas('posts', function ($q) {
                $q->published();
            })
                ->withCountPosts()
                ->get();
        });
    }
    function index_sort_by_category($type, $sortby = 'sort', $sort = 'ASC')
    {
        $sort = strtoupper($sort) === 'DESC' ? 'DESC' : 'ASC';
        $cacheKey = self::getCurrentHost() . ":categories:{$type}:sortby:{$sortby}:order:{$sort}";
        $tags = ['categories', "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $sortby, $sort) {
            return $this->runSortByCategoryQuery($type, $sortby, $sort);
        });
    }
    private function runSortByCategoryQuery($type, $sortby, $sort)
    {
        return Category::withWhereHas('posts', function ($q) use ($sortby, $sort) {
            $q->with('user')
                ->published()
                ->orderBy($sortby, $sort);
        })
            ->onType($type)
            ->published()
            ->withCountPosts()
            ->orderBy('sort', 'ASC')
            ->get();
    }
    private static function cacheTag($type)
    {
        return ["posts", "type_{$type}"];
    }

    /**
     * Check if the current cache store supports tagging.
     */
    private static function cacheSupportsTag(): bool
    {
        try {
            return Cache::getStore() instanceof \Illuminate\Cache\TaggableStore;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Flush cache by tags — works for both taggable and non-taggable drivers.
     * For taggable drivers (Redis, Memcached): uses native Cache::tags()->flush().
     * For non-taggable drivers (file, database, array): forgets all registered keys for those tags.
     */
    /** Untuk perubahan yang ditulis langsung ke tabel, tanpa event model. */
    public static function segarkanCache(string $type): void
    {
        rescue(fn () => self::flushCacheTags(['posts', "type_{$type}", 'categories', 'tags', 'authors']));
    }

    private static function flushCacheTags(array $tags): void
    {
        self::$requestCache = [];
        self::$registryChecked = [];

        if (self::cacheSupportsTag()) {
            Cache::tags($tags)->flush();
            return;
        }

        // Non-taggable: forget all keys registered under any of the given tags
        $allKeys = [];
        foreach ($tags as $tag) {
            $registryKey = "cache_registry:{$tag}";
            $keys = Cache::get($registryKey, []);
            $allKeys = array_merge($allKeys, $keys);
            Cache::forget($registryKey);
        }

        foreach (array_unique($allKeys) as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Register a cache key under its associated tags (for non-taggable drivers).
     */
    private static function registerCacheKey(string $cacheKey, array $tags): void
    {
        foreach ($tags as $tag) {
            $registryKey = "cache_registry:{$tag}";
            // Hindari membaca registry yang sama berulang kali dalam satu request.
            if (isset(self::$registryChecked[$registryKey][$cacheKey])) {
                continue;
            }
            $keys = Cache::get($registryKey, []);
            if (!is_array($keys)) {
                $keys = [];
            }
            if (!in_array($cacheKey, $keys, true)) {
                $keys[] = $cacheKey;
                Cache::put($registryKey, $keys, now()->addHours(24));
            }
            self::$registryChecked[$registryKey][$cacheKey] = true;
        }
    }

    private function getCached($cacheKey, array $tags, \Closure $callback)
    {
        // Pengunjung demo punya data sendiri, jadi hasilnya tidak diambil dari atau disimpan ke cache bersama
        $demo = \Leazycms\Web\Support\DemoMode::lewatiCache();
        if ($demo) {
            $cacheKey .= ':demo:' . \Leazycms\Web\Support\DemoMode::sesi();
        }

        if (array_key_exists($cacheKey, self::$requestCache)) {
            return self::$requestCache[$cacheKey];
        }
        if ($demo) {
            return self::$requestCache[$cacheKey] = $callback();
        }

        try {
            if (self::cacheSupportsTag()) {
                // Taggable driver (Redis, Memcached): use tags natively
                $cached = Cache::tags($tags)->remember($cacheKey, now()->addMinutes(30), function () use ($callback) {
                    return $this->serializeForCache($callback());
                });
            } else {
                // Non-taggable driver (file, database, array): use plain cache + key registry
                $registered = false;
                $cached = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($callback, $cacheKey, $tags, &$registered) {
                    self::registerCacheKey($cacheKey, $tags);
                    $registered = true;
                    return $this->serializeForCache($callback());
                });

                // Register key even on cache hit (in case registry expired but data didn't)
                if (!$registered) {
                    self::registerCacheKey($cacheKey, $tags);
                }
            }

            $result = $this->hydrateFromCache($cached);
        } catch (\Exception $e) {
            Log::warning("Cache getCached error [{$cacheKey}]: " . $e->getMessage());
            $result = $callback();
        }

        return self::$requestCache[$cacheKey] = $result;
    }

    /**
     * Serialize Eloquent result into a plain array for safe cache storage.
     */
    private function serializeForCache($result): array
    {
        if (is_array($result)) {
            return [
                '__type' => 'array',
                '__data' => $result,
            ];
        }

        return [
            '__type' => $result instanceof \Illuminate\Database\Eloquent\Collection ? 'collection' : (is_null($result) ? 'null' : 'model'),
            '__class' => $result instanceof \Illuminate\Database\Eloquent\Model ? get_class($result) : ($result instanceof \Illuminate\Database\Eloquent\Collection && $result->isNotEmpty() ? get_class($result->first()) : null),
            '__data' => $result instanceof \Illuminate\Database\Eloquent\Collection ? $result->map->getAttributes()->toArray() : ($result instanceof \Illuminate\Database\Eloquent\Model ? $result->getAttributes() : null),
            '__relations' => $result instanceof \Illuminate\Database\Eloquent\Collection
                ? $result->map(fn($m) => collect($m->getRelations())->map(fn($r) => $r instanceof \Illuminate\Database\Eloquent\Model ? ['__class' => get_class($r), '__data' => $r->getAttributes()] : ($r instanceof \Illuminate\Database\Eloquent\Collection ? $r->map(fn($rm) => ['__class' => get_class($rm), '__data' => $rm->getAttributes()])->toArray() : null))->toArray())->toArray()
                : ($result instanceof \Illuminate\Database\Eloquent\Model ? collect($result->getRelations())->map(fn($r) => $r instanceof \Illuminate\Database\Eloquent\Model ? ['__class' => get_class($r), '__data' => $r->getAttributes()] : ($r instanceof \Illuminate\Database\Eloquent\Collection ? $r->map(fn($rm) => ['__class' => get_class($rm), '__data' => $rm->getAttributes()])->toArray() : null))->toArray() : null),
        ];
    }

    /**
     * Hydrate cached array data back into Eloquent models/collections.
     */
    private function hydrateFromCache($cached)
    {
        if (!is_array($cached) || !isset($cached['__type'])) {
            return $cached;
        }

        if ($cached['__type'] === 'array') {
            return $cached['__data'] ?? [];
        }

        if ($cached['__type'] === 'null') {
            return null;
        }

        $class = $cached['__class'];

        if ($cached['__type'] === 'model') {
            if (!$class || !class_exists($class)) {
                return null;
            }
            $model = (new $class)->newInstance([], true);
            $model->setRawAttributes($cached['__data'] ?? [], true);
            if (!empty($cached['__relations'])) {
                $this->hydrateRelations($model, $cached['__relations']);
            }
            return $model;
        }

        if ($cached['__type'] === 'collection') {
            if (!$class || !class_exists($class) || empty($cached['__data'])) {
                return new \Illuminate\Database\Eloquent\Collection();
            }
            $models = collect($cached['__data'])->map(function ($attrs, $index) use ($class, $cached) {
                $model = (new $class)->newInstance([], true);
                $model->setRawAttributes($attrs, true);
                if (!empty($cached['__relations'][$index])) {
                    $this->hydrateRelations($model, $cached['__relations'][$index]);
                }
                return $model;
            });
            return new \Illuminate\Database\Eloquent\Collection($models->all());
        }

        return $cached;
    }

    /**
     * Hydrate relations from cached array data.
     */
    private function hydrateRelations($model, array $relations)
    {
        foreach ($relations as $name => $data) {
            if (is_null($data)) {
                continue;
            }
            // Single relation (e.g. belongsTo)
            if (isset($data['__class']) && class_exists($data['__class'])) {
                $related = (new $data['__class'])->newInstance([], true);
                $related->setRawAttributes($data['__data'] ?? [], true);
                $model->setRelation($name, $related);
            }
            // Collection relation (e.g. hasMany)
            elseif (is_array($data)) {
                $relatedModels = collect($data)->map(function ($item) {
                    if (is_array($item) && isset($item['__class']) && class_exists($item['__class'])) {
                        $related = (new $item['__class'])->newInstance([], true);
                        $related->setRawAttributes($item['__data'] ?? [], true);
                        return $related;
                    }
                    return null;
                })->filter();
                $model->setRelation($name, new \Illuminate\Database\Eloquent\Collection($relatedModels->all()));
            }
        }
    }

    function index_category($type, $justIndex = false)
    {
        $mode = $justIndex ? 'justIndex' : 'withCount';
        $cacheKey = self::getCurrentHost() . ":categories:{$type}:{$mode}";
        $tags = ['categories', "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $justIndex) {
            $query = Category::select('id', 'name', 'url', 'slug', 'icon', 'description')
                ->onType($type)
                ->published()
                ->orderBy('sort', 'ASC');

            if (!$justIndex) {
                $query->whereHas('posts', function ($q) {
                    $q->published()->withTenant();
                })->withCountPosts();
            }

            return $query->get();
        });
    }

    function index_skip($type, $skip, $limit)
    {
        $module = get_module($type);
        $category = $module?->form?->category ? ['category'] : [];
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:skip:{$skip}:limit:{$limit}";
        $tags = ["posts", "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $skip, $limit, $category) {
            return $this->selectedColumn()
                ->with(array_merge(['user'], $category))
                ->withTenant()
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->skip($skip)
                ->take($limit)
                ->get();
        });
    }

    function index_tags($type = false)
    {
        $typeKey = $type ? $type : 'all';
        $cacheKey = self::getCurrentHost() . ":tags:{$typeKey}";
        $tags = ['tags'];
        if ($type) {
            $tags[] = "type_{$type}";
        }

        return $this->getCached($cacheKey, $tags, function () use ($type) {
            return $this->runTagQuery($type);
        });
    }

    private function runTagQuery($type)
    {
        if ($type) {
            return Tag::whereStatus('publish')
                ->whereHas('posts', function ($q) use ($type) {
                    $q->published()->onType($type);
                })
                ->withCount([
                    'posts as posts_count' => function ($query) use ($type) {
                        $query->published()->onType($type);
                    }
                ])
                ->get();
        }

        return Tag::whereStatus('publish')
            ->whereHas('posts', function ($q) {
                $q->published();
            })
            ->get();
    }

    function index_sort($type, $order = 'asc', $limit = false)
    {
        $order = $order !== 'asc' ? 'desc' : 'asc';
        $limitKey = $limit ? "limit:{$limit}" : "all";
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:sort:{$order}:{$limitKey}";
        $tags = ["posts", "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $order, $limit) {
            $query = $this->selectedColumn()
                ->with('user')
                ->withTenant()
                ->onType($type)
                ->published()
                ->orderBy('sort', $order);

            return $limit ? $query->take($limit)->get() : $query->get();
        });
    }

    function index_sort_by_parent($type, $order = 'asc')
    {
        $order = $order !== 'asc' ? 'desc' : 'asc';
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:parent_sort:{$order}";
        $tags = ["posts", "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $order) {
            return $this->select('id', 'user_id')
                ->withTenant()
                ->with('childs')
                ->onType($type)
                ->published()
                ->orderBy('sort', $order)
                ->get();
        });
    }

    public function index($type, $paginate = null)
    {
        if ($paginate !== null) {
            return $this->selectedColumn()
                ->with('user', 'category')
                ->withTenant()
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->paginate($paginate);
        }

        $cacheKey = self::getCurrentHost() . ":posts:{$type}:index:all";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type) {
            return $this->selectedColumn()
                ->with('user', 'category')
                ->withTenant()
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->get();
        });
    }

    public function index_popular($type, $limit)
    {
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:popular:limit:{$limit}";
        $tags = ["posts", "type_{$type}"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $limit) {
            return $this->selectedColumn()
                ->with('user')
                ->withTenant()
                ->onType($type)
                ->published()
                ->orderBy('visited', 'desc')
                ->take($limit)
                ->get();
        });
    }


    function index_pinned($limit, $type = false)
    {
        $typeKey = $type ? $type : 'all';
        $cacheKey = self::getCurrentHost() . ":posts:pinned:{$typeKey}:limit:{$limit}";
        $tags = $type ? ["posts", "type_{$type}"] : ["posts"];

        return $this->getCached($cacheKey, $tags, function () use ($type, $limit) {
            $query = $this->selectedColumn()
                ->withTenant()
                ->pinned()
                ->published()
                ->latest();

            if ($type) {
                $query->onType($type);
            }

            return $query->take($limit)->get();
        });
    }
    function index_by_tag($type, $tag, $limit = false, $paginate = false)
    {
        if ($paginate) {
            return $this->selectedColumn()
                ->onType($type)
                ->published()
                ->whereHas('tags', function ($query) use ($tag) {
                    $query->where('tags.slug', $tag)->where('tags.status', 'publish');
                })
                ->latest()
                ->paginate(per_halaman($type));
        }

        $limitKey = $limit ? "limit:{$limit}" : 'all';
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:tag:{$tag}:{$limitKey}";
        $tags = ['posts', "type_{$type}", 'tags'];

        return $this->getCached($cacheKey, $tags, function () use ($type, $tag, $limit) {
            $q = $this->selectedColumn()
                ->onType($type)
                ->published()
                ->whereHas('tags', function ($query) use ($tag) {
                    $query->where('tags.slug', $tag)->where('tags.status', 'publish');
                })
                ->latest();

            return $limit ? $q->take($limit)->get() : $q->get();
        });
    }

    function index_by_category($type, $slug, $paginate = 10)
    {
        if ($paginate) {
            return $this->selectedColumn()
                ->with('user')
                ->whereHas('category', function ($q) use ($slug, $type) {
                    $q->where('slug', $slug)->whereType($type)->whereStatus('publish');
                })
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->paginate($paginate);
        }

        $cacheKey = self::getCurrentHost() . ":posts:{$type}:category:{$slug}";
        $tags = ['posts', "type_{$type}", 'categories'];

        return $this->getCached($cacheKey, $tags, function () use ($type, $slug) {
            return $this->selectedColumn()
                ->with('user')
                ->whereHas('category', function ($q) use ($slug, $type) {
                    $q->where('slug', $slug)->whereType($type)->whereStatus('publish');
                })
                ->onType($type)
                ->published()
                ->latest('created_at')
                ->get();
        });
    }


    function index_recent($type, $except = null)
    {
        $exceptKey = $except ? "except:{$except}" : 'noexcept';
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:recent:{$exceptKey}";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type, $except) {
            $query = $this->selectedColumn()
                ->withTenant()
                ->onType($type)
                ->published();

            if ($except) {
                $query->whereNotIn('id', [$except]);
            }

            return $query->with('user')
                ->latest('created_at')
                ->take(5)
                ->get();
        });
    }

    function index_child($type, $id, $perpage = false)
    {
        if ($perpage) {
            return $this->select($this->selected)
                ->with('user')
                ->withTenant()
                ->onType($type)
                ->published()
                ->where('parent_id', $id)
                ->latest('created_at')
                ->paginate(per_halaman($type));
        }

        $cacheKey = self::getCurrentHost() . ":posts:{$type}:child:{$id}";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type, $id) {
            return $this->select($this->selected)
                ->with('user')
                ->withTenant()
                ->onType($type)
                ->published()
                ->where('parent_id', $id)
                ->latest('created_at')
                ->get();
        });
    }
    function detail_by_title($type, $title)
    {
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:detail_title:" . md5($title);
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type, $title) {
            return $this->with('user')->whereTitle($title)->onType($type)->published()->first();
        });
    }

    function detail($type, $name = false, $cache = false)
    {
        $module = get_module($type);
        $with = [];

        if ($module?->form?->category) {
            $with[] = 'category';
        }

        $with[] = 'user';

        if (!$cache) {
            return $this->runDetailQuery($type, $name, $with);
        }

        $nameKey = $name ? "slug:{$name}" : 'first';
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:detail:{$nameKey}";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type, $name, $with) {
            return $this->runDetailQuery($type, $name, $with);
        });
    }
    private function runDetailQuery($type, $name, $with)
    {
        $query = $this->with($with)->withTenant();
        if (config('modules.multisite_enabled') && is_main_domain() && $this->tenant_id) {
            $query->where('tenant_id', tenant()->id);
        }

        if ($name) {

            // Jika type adalah page → aktifkan shortcut
            if ($type === 'page') {

                return $query
                    ->where(function ($q) use ($type, $name) {

                        // slug tetap dikunci ke type page
                        $q->where(function ($sub) use ($type, $name) {
                            $sub->onType($type)
                                ->where('slug', 'like', $name . '%');
                        });

                        // hanya cek shortcut jika 6 digit angka
                        if (strlen($name) === 6) {
                            $q->orWhere('shortcut', $name);
                        }
                    })
                    ->published()
                    ->first();
            }

            // Jika bukan page → hanya slug sesuai type
            return $query
                ->onType($type)
                ->published()
                ->where('slug', 'like', $name . '%')
                ->first();
        }

        return $query
            ->onType($type)
            ->published()
            ->first();
    }
    function getShareToAttribute()
    {
        return View::make('cms::share.button', ['url' => $this->shortcut ? url($this->shortcut) : URL::full()]);
    }

    public function getHistoryAttribute()
    {
        $module = get_module($this->type);

        if (!$module?->web?->history) {
            return null;
        }

        $cacheKey = self::getCurrentHost() . ":posts:{$this->type}:history:{$this->id}";
        $tags = $this->cacheTag($this->type);

        return $this->getCached($cacheKey, $tags, function () {
            return $this->runHistoryQuery();
        });
    }
    private function runHistoryQuery()
    {
        $previous = self::select('url', 'media', 'title')
            ->published()
            ->where('id', '!=', $this->id)
            ->onType($this->type)
            ->where('created_at', '<', $this->created_at)
            ->orderBy('created_at', 'desc')
            ->first();

        $next = self::select('url', 'media', 'title')
            ->published()
            ->where('id', '!=', $this->id)
            ->onType($this->type)
            ->where('created_at', '>', $this->created_at)
            ->orderBy('created_at', 'asc')
            ->first();

        return (object) [
            'previous' => $previous ? [
                'url' => url($previous->url),
                'title' => $previous->title,
                'thumbnail' => $previous->thumbnail
            ] : [],
            'next' => $next ? [
                'url' => url($next->url),
                'title' => $next->title,
                'thumbnail' => $next->thumbnail
            ] : [],
        ];
    }

    public function archive_data($type)
    {
        $cacheKey = self::getCurrentHost() . ":posts:{$type}:archive_data";
        $tags = $this->cacheTag($type);

        return $this->getCached($cacheKey, $tags, function () use ($type) {
            $rows = $this->selectRaw('DATE(created_at) as post_date, COUNT(*) as total')
                ->onType($type)
                ->published()
                ->withTenant()
                ->whereNotNull('created_at')
                ->groupBy(\Illuminate\Support\Facades\DB::raw('DATE(created_at)'))
                ->orderBy('post_date', 'desc')
                ->get();

            $tree = [];
            foreach ($rows as $row) {
                if (empty($row->post_date)) {
                    continue;
                }

                $parts = explode('-', $row->post_date);
                if (count($parts) < 3) {
                    continue;
                }

                $year = $parts[0];
                $month = $parts[1];
                $day = $parts[2];
                $total = (int) $row->total;

                if (!isset($tree[$year])) {
                    $tree[$year] = [
                        'count' => 0,
                        'months' => []
                    ];
                }
                $tree[$year]['count'] += $total;

                if (!isset($tree[$year]['months'][$month])) {
                    $tree[$year]['months'][$month] = [
                        'count' => 0,
                        'name' => function_exists('blnindo') ? blnindo($month) : date('F', mktime(0, 0, 0, (int) $month, 10)),
                        'days' => []
                    ];
                }
                $tree[$year]['months'][$month]['count'] += $total;
                $tree[$year]['months'][$month]['days'][$day] = $total;
            }

            return $tree;
        });
    }

    public function archive($type)
    {
        $tree = $this->archive_data($type);
        $module = get_module($type);

        return View::make('cms::layouts.archive_tree', [
            'type' => $type,
            'module' => $module,
            'tree' => $tree
        ]);
    }

    public function archive_tree($type)
    {
        return $this->archive($type);
    }

    public function archive_list($type)
    {
        return $this->archive($type);
    }

    public function archive_calendar($type)
    {
        return $this->archive($type);
    }

    public function index_archive($type)
    {
        return $this->archive($type);
    }
}
