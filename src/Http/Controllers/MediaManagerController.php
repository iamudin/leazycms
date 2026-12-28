<?php

namespace Leazycms\Web\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Option;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\User;
use Leazycms\Web\Support\MediaQuota;

class MediaManagerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            // Edit gambar juga dipakai operator dari modal pemilih media; batasnya diperiksa di editImage()
            new Middleware(function ($request, $next) {
                admin_only();

                return $next($request);
            }, except: ['editImage']),
        ];
    }
    /**
     * Dapatkan parked domain milik tenant jika valid.
     */
    protected function getTenantParkedDomain($tenant): ?string
    {
        if (!$tenant) {
            return null;
        }

        if (!empty($tenant->getAttribute('matched_parked_domain'))) {
            return $tenant->getAttribute('matched_parked_domain');
        }

        $parkedDomain = Cache::rememberForever("tenant:{$tenant->id}:parked_domain", function () use ($tenant) {
            $status = Option::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('name', 'parked_domain_status')
                ->value('value');

            if ($status !== 'verified' && !is_null($status)) {
                return '';
            }

            return Option::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('name', 'parked_domain')
                ->value('value') ?: '';
        });

        if (empty($parkedDomain) && !is_main_domain() && function_exists('get_option')) {
            $optStatus = get_option('parked_domain_status');
            if ($optStatus === 'verified' || is_null($optStatus)) {
                $parkedDomain = get_option('parked_domain') ?: '';
            }
        }

        return !empty($parkedDomain) ? $parkedDomain : null;
    }

    /**
     * Dapatkan host aktif untuk tenant / file saat ini.
     * Jika multisite enabled:
     * - Jika diakses dari subsite/tenant: gunakan active tenant domain (parked domain jika ada).
     * - Jika diakses dari main domain: periksa tenant milik file berdasarkan host file,
     *   lalu gunakan active domain tenant tersebut (parked domain jika ada).
     * - Jika tidak ada parked domain atau bukan milik tenant: gunakan host bawaan file.
     *
     * @param string|null $fallbackHost
     * @return string|null
     */
    protected function getActiveHost(?string $fallbackHost = null): ?string
    {
        if (!config('modules.multisite_enabled')) {
            return $fallbackHost;
        }

        // 1. Jika diakses di lingkungan subsite/tenant yang aktif
        if (!is_main_domain() && app()->has('tenant') && function_exists('tenant') && tenant()) {
            $tenant = tenant();
            $parkedDomain = $this->getTenantParkedDomain($tenant);

            if (!empty($parkedDomain)) {
                return $parkedDomain;
            }

            return $fallbackHost ?: $tenant->domain;
        }

        // 2. Jika diakses di main_domain (atau tanpa tenant aktif saat ini),
        // cari tenant terkait berdasarkan host bawaan file untuk mendapatkan domain aktifnya
        if (!empty($fallbackHost)) {
            static $resolvedHostMap = [];

            if (array_key_exists($fallbackHost, $resolvedHostMap)) {
                return $resolvedHostMap[$fallbackHost];
            }

            $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
            if ($fallbackHost === $mainHost || $fallbackHost === request()->getHost()) {
                return $resolvedHostMap[$fallbackHost] = $fallbackHost;
            }

            if (class_exists(Tenant::class)) {
                $tenant = Tenant::resolveByHost($fallbackHost);
                if ($tenant) {
                    $parkedDomain = $this->getTenantParkedDomain($tenant);
                    if (!empty($parkedDomain)) {
                        return $resolvedHostMap[$fallbackHost] = $parkedDomain;
                    }
                    return $resolvedHostMap[$fallbackHost] = ($fallbackHost ?: $tenant->domain);
                }
            }

            return $resolvedHostMap[$fallbackHost] = $fallbackHost;
        }

        return $fallbackHost;
    }

    /**
     * Dapatkan daftar host yang diizinkan untuk multisite/tenant.
     */
    protected function getAuthorizedHosts(Request $request): ?array
    {
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            if (app()->has('tenant') && function_exists('tenant') && tenant()) {
                $tenant = tenant();
                $parkedDomain = $this->getTenantParkedDomain($tenant);

                return array_values(array_filter([
                    $tenant->domain,
                    $parkedDomain,
                    $tenant->getAttribute('matched_parked_domain'),
                    $request->getHost()
                ]));
            }
            return [$request->getHost()];
        }
        return null;
    }

    /**
     * Format ukuran bytes ke teks yang mudah dibaca.
     */
    protected function formatBytes($bytes, $precision = 2): string
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        return round($bytes / pow(1024, $power), $precision) . ' ' . $units[$power];
    }

    /**
     * Dapatkan dan sinkronkan ukuran fisik file ke database jika belum tercatat.
     *
     * @param \Leazycms\FLC\Models\File|object $item
     * @return int
     */
    protected function resolveAndPersistFileSize($item): int
    {
        $fileSize = (int) ($item->file_size ?? 0);
        if ($fileSize > 0) {
            return $fileSize;
        }

        if (empty($item->file_path)) {
            return 0;
        }

        $disk = $item->disk ?: config('filesystems.default');

        try {
            $physicalSize = null;
            if ($disk && Storage::disk($disk)->exists($item->file_path)) {
                $physicalSize = (int) Storage::disk($disk)->size($item->file_path);
            } elseif (Storage::disk('local')->exists($item->file_path)) {
                $physicalSize = (int) Storage::disk('local')->size($item->file_path);
            } elseif (Storage::disk('public')->exists($item->file_path)) {
                $physicalSize = (int) Storage::disk('public')->size($item->file_path);
            }

            if ($physicalSize !== null && $physicalSize >= 0) {
                // Update file_size di database jika sebelumnya null, kosong, atau ada ukuran fisik valid (> 0)
                if (is_null($item->file_size) || $item->file_size === '' || $physicalSize > 0) {
                    $item->file_size = $physicalSize;

                    // Update DB tanpa mengubah timestamps
                    \Illuminate\Support\Facades\DB::table('files')
                        ->where('id', $item->id)
                        ->update(['file_size' => $physicalSize]);

                    // Perbarui cache media jika ada
                    if (!empty($item->file_name)) {
                        $cacheKey = ($item->host ?: request()->getHost()) . ':media:' . $item->file_name;
                        $cached = Cache::get($cacheKey);
                        if ($cached) {
                            if (is_array($cached)) {
                                $cached['file_size'] = $physicalSize;
                                Cache::forever($cacheKey, $cached);
                            } elseif (is_object($cached)) {
                                $cached->file_size = $physicalSize;
                                Cache::forever($cacheKey, $cached);
                            }
                        }
                    }
                }

                return (int) $physicalSize;
            }
        } catch (\Throwable $e) {
            // Abaikan kegagalan akses storage agar request tetap stabil
        }

        return 0;
    }

    /**
     * Dapatkan URL file.
     * Jika multisite enable, panggil via URL host milik file atau host aktif.
     *
     * @param \Leazycms\FLC\Models\File|object|string $file
     * @param string|null $host
     * @return string
     */
    protected function getFileUrl($file, ?string $host = null): string
    {
        $fileName = is_object($file) ? ($file->file_name ?? '') : (string) $file;
        $fileHost = $host ?? $this->getActiveHost(is_object($file) ? ($file->host ?? null) : null);

        if (config('modules.multisite_enabled') && !empty($fileHost)) {
            $cleanHost = preg_replace('#^https?://#i', '', rtrim($fileHost, '/'));
            $scheme = (request()->secure() || str_starts_with((string) config('app.url'), 'https://')) ? 'https' : 'http';
            return $scheme . '://' . $cleanHost . '/media/' . ltrim($fileName, '/');
        }

        return url('media/' . ltrim($fileName, '/'));
    }

    /**
     * Query dasar file sesuai izin host / tenant.
     */
    protected function baseFileQuery(Request $request)
    {
        $query = File::query();
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $allowedHosts = $this->getAuthorizedHosts($request);
            if ($allowedHosts !== null) {
                $query->whereIn('host', $allowedHosts);
            } else {
                $query->where('host', $request->getHost());
            }
        } else {
            if ($request->filled('host') && $request->host !== 'all') {
                $hostFilter = trim($request->host);
                $mainHost = parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost();

                if ($hostFilter === 'main' || $hostFilter === $mainHost) {
                    $query->where(function ($q) use ($mainHost) {
                        $q->where('host', $mainHost)
                            ->orWhereNull('host')
                            ->orWhere('host', '');
                    });
                } elseif (config('modules.multisite_enabled') && class_exists(Tenant::class)) {
                    $tenant = Tenant::resolveByHost($hostFilter);
                    if ($tenant) {
                        $parkedDomain = $this->getTenantParkedDomain($tenant);
                        $matchedHosts = array_values(array_filter([
                            $tenant->domain,
                            $parkedDomain,
                            $tenant->getAttribute('matched_parked_domain'),
                            $hostFilter
                        ]));
                        $query->whereIn('host', $matchedHosts);
                    } else {
                        $query->where('host', $hostFilter);
                    }
                } else {
                    $query->where('host', $hostFilter);
                }
            }
        }
        return $query;
    }

    /**
     * Dapatkan informasi batas disk space tenant (dalam bytes).
     * Mengembalikan null jika bukan multisite atau berada di main domain.
     */
    protected function getTenantDiskLimitInfo(Request $request): ?array
    {
        if (!config('modules.multisite_enabled')) {
            return null;
        }

        $tenant = null;
        if (!is_main_domain()) {
            $tenant = (app()->has('tenant') && function_exists('tenant')) ? tenant() : null;
        } elseif ($request->filled('host') && $request->host !== 'all' && $request->host !== 'main') {
            if (class_exists(Tenant::class)) {
                $tenant = Tenant::resolveByHost($request->host);
            }
        }

        if (!$tenant) {
            return null;
        }

        $limitMB = (int) ($tenant->disk_space ?? 0);
        $usedBytes = (int) $this->baseFileQuery($request)->sum('file_size');

        if ($limitMB <= 0) {
            return [
                'is_unmetered' => true,
                'limit_mb' => 0,
                'limit_bytes' => 0,
                'limit_formatted' => 'Unmetered',
                'used_bytes' => $usedBytes,
                'used_formatted' => $this->formatBytes($usedBytes),
                'remaining_bytes' => PHP_INT_MAX,
                'remaining_formatted' => 'Unlimited',
                'percent_used' => 0,
            ];
        }

        $limitBytes = $limitMB * 1024 * 1024;
        $remainingBytes = max(0, $limitBytes - $usedBytes);
        $percentUsed = min(100, round(($usedBytes / $limitBytes) * 100, 1));

        return [
            'is_unmetered' => false,
            'limit_mb' => $limitMB,
            'limit_bytes' => $limitBytes,
            'limit_formatted' => $limitMB . ' MB',
            'used_bytes' => $usedBytes,
            'used_formatted' => $this->formatBytes($usedBytes),
            'remaining_bytes' => $remainingBytes,
            'remaining_formatted' => $this->formatBytes($remainingBytes),
            'percent_used' => $percentUsed,
        ];
    }

    /** Hanya pengelola website utama (atau situs tunggal) yang melihat disk penyimpanan. */
    private function canSeeDisks(): bool
    {
        return !config('modules.multisite_enabled') || is_main_domain();
    }

    /**
     * Halaman Utama Media Manager.
     */
    public function index(Request $request)
    {
        abort_if(!Auth::check(), 403);

        $baseQuery = $this->baseFileQuery($request);
        $totalFiles = (clone $baseQuery)->count();
        $totalSizeBytes = (clone $baseQuery)->sum('file_size');
        $totalSizeFormatted = $this->formatBytes($totalSizeBytes);

        // Ekstensi yang ada dan jumlahnya
        $extensionsList = (clone $baseQuery)->pluck('file_name')->map(function ($name) {
            return strtolower(pathinfo($name, PATHINFO_EXTENSION));
        })->filter()->countBy()->sortDesc();

        $diskInfo = $this->getTenantDiskLimitInfo($request);

        $tenants = collect();
        $formattedTenantStats = [];
        $mainFileCount = 0;
        $mainSizeFormatted = '0 B';
        $otherHosts = collect();

        if (config('modules.multisite_enabled') && is_main_domain()) {
            $mainHost = parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost();

            $tenantStats = File::query()
                ->selectRaw('host, count(*) as total_files, sum(file_size) as total_size')
                ->groupBy('host')
                ->get()
                ->keyBy('host');

            foreach ($tenantStats as $h => $st) {
                $formattedTenantStats[$h] = [
                    'files' => (int) $st->total_files,
                    'size' => (int) $st->total_size,
                    'size_formatted' => $this->formatBytes($st->total_size),
                ];
            }

            $mainFileCount = (int) ($tenantStats[$mainHost]->total_files ?? 0)
                + (int) ($tenantStats['']->total_files ?? 0)
                + (int) ($tenantStats[null]->total_files ?? 0);

            $mainSizeBytes = (int) ($tenantStats[$mainHost]->total_size ?? 0)
                + (int) ($tenantStats['']->total_size ?? 0)
                + (int) ($tenantStats[null]->total_size ?? 0);
            $mainSizeFormatted = $this->formatBytes($mainSizeBytes);

            if (class_exists(Tenant::class)) {
                $tenants = Tenant::whereNotNull('domain')
                    ->where('domain', '<>', '')
                    ->where('domain', '<>', $mainHost)
                    ->orderBy('name')
                    ->get(['id', 'name', 'domain', 'disk_space']);
            }

            $knownDomains = $tenants->pluck('domain')->push($mainHost)->filter()->all();
            $otherHosts = $tenantStats->keys()
                ->filter(function ($h) use ($knownDomains) {
                    return !empty($h) && !in_array($h, $knownDomains);
                })
                ->values();
        }

        return view('cms::backend.media-manager.index', [
            'totalFiles' => $totalFiles,
            'totalSizeFormatted' => $totalSizeFormatted,
            'extensionsList' => $extensionsList,
            'diskInfo' => $diskInfo,
            'disks' => $this->canSeeDisks() ? MediaQuota::disks($this->baseFileQuery($request)) : null,
            'tenants' => $tenants,
            'formattedTenantStats' => $formattedTenantStats,
            'mainFileCount' => $mainFileCount,
            'mainSizeFormatted' => $mainSizeFormatted,
            'otherHosts' => $otherHosts,
        ]);
    }

    /**
     * API Endpoint untuk memuat daftar media (filter ekstensi, search, sort waktu/ukuran, pagination).
     */
    public function list(Request $request)
    {
        abort_if(!Auth::check(), 403);

        $query = $this->baseFileQuery($request)->with('user');

        // 1. Filter Pencarian Nama File
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('file_name', 'LIKE', '%' . $search . '%');
        }

        // 2. Filter Kategori Ekstensi / Ekstensi Spesifik
        $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'ico'];
        $docExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rtf', 'csv'];
        $videoExts = ['mp4', 'mkv', 'avi', 'mov', 'webm', 'mp3', 'wav', 'ogg'];
        $archiveExts = ['zip', 'rar', '7z', 'tar', 'gz'];

        if ($request->filled('category') && $request->category !== 'all') {
            $category = strtolower($request->category);
            $targetExts = match ($category) {
                'image' => $imageExts,
                'document' => $docExts,
                'video' => $videoExts,
                'archive' => $archiveExts,
                default => [],
            };
            if (!empty($targetExts)) {
                $query->where(function ($q) use ($targetExts) {
                    foreach ($targetExts as $ext) {
                        $q->orWhere('file_name', 'LIKE', '%.' . $ext);
                    }
                });
            }
        }

        if ($request->filled('extension') && $request->extension !== 'all') {
            $ext = strtolower(ltrim($request->extension, '.'));
            $query->where('file_name', 'LIKE', '%.' . $ext);
        }

        // Saringan disk, hanya untuk yang boleh melihat disk
        if ($this->canSeeDisks() && $request->filled('disk') && $request->disk !== 'all') {
            $disk = (string) $request->string('disk');
            $query->where(fn($q) => $q->where('disk', $disk)
                ->when($disk === config('filesystems.default'), fn($q) => $q->orWhereNull('disk')->orWhere('disk', '')));
        }
        $ukuranTampil = (clone $query)->sum('file_size');

        // 3. Sorting (Waktu & Ukuran)
        $sort = $request->get('sort', 'time_desc');
        switch ($sort) {
            case 'time_asc':
                $query->oldest();
                break;
            case 'size_desc':
                $query->orderByRaw('file_size + 0 desc'); // kolomnya teks, jadi dijadikan angka dulu
                break;
            case 'size_asc':
                $query->orderByRaw('file_size + 0 asc');
                break;
            case 'name_asc':
                $query->orderBy('file_name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('file_name', 'desc');
                break;
            case 'time_desc':
            default:
                $query->latest();
                break;
        }

        $perPage = (int) $request->get('per_page', 24);
        if ($perPage <= 0 || $perPage > 100) {
            $perPage = 24;
        }

        $paginator = $query->paginate($perPage);

        $lihatDisk = $this->canSeeDisks();
        $items = collect($paginator->items())->map(function ($item) use ($lihatDisk, $imageExts, $docExts, $videoExts, $archiveExts) {
            $ext = strtolower(pathinfo($item->file_name, PATHINFO_EXTENSION));
            $isImage = in_array($ext, $imageExts);
            $isVideo = in_array($ext, ['mp4', 'mkv', 'avi', 'mov', 'webm']);
            $isAudio = in_array($ext, ['mp3', 'wav', 'ogg']);
            $isPdf = ($ext === 'pdf');
            $isDoc = in_array($ext, $docExts);
            $isArchive = in_array($ext, $archiveExts);

            $host = $this->getActiveHost($item->host);
            $fileUrl = $this->getFileUrl($item, $host);
            $fileSize = $this->resolveAndPersistFileSize($item);
            $thumbUrl = $fileUrl . ($isImage && !in_array($ext, ['svg', 'ico']) ? '?size=small&tag=' . md5($fileSize): '');

            // Pastikan ukuran fisik file tercatat jika sebelumnya belum ada di table files

            return [
                'id' => $item->id,
                'file_name' => $item->file_name,
                'file_path' => $item->file_path,
                'file_type' => $item->file_type,
                'file_size' => (int) $fileSize,
                'file_size_formatted' => $this->formatBytes($fileSize),
                'extension' => strtoupper($ext),
                'is_image' => $isImage,
                'is_video' => $isVideo,
                'is_audio' => $isAudio,
                'is_pdf' => $isPdf,
                'is_doc' => $isDoc,
                'is_archive' => $isArchive,
                'tag' => md5($fileSize),
                'url' => $fileUrl,
                'thumb_url' => $thumbUrl,
                'host' => $host,
                'disk' => $lihatDisk ? MediaQuota::diskLabel($item->disk) . ' (' . ($item->disk ?: config('filesystems.default')) . ')' : null,
                'is_private' => $item->file_auth !== null || !empty($item->encrypt_key),
                'can_edit' => $isImage && !in_array($ext, ['svg', 'ico', 'gif']) && empty($item->encrypt_key),
                'uploader' => $item->user?->name ?? 'Sistem',
                'created_at' => $item->created_at ? $item->created_at->translatedFormat('d M Y H:i') : '-',
                'created_raw' => $item->created_at ? $item->created_at->toISOString() : null,
            ];
        });

        // Hitung statistik ekstensi dinamis untuk query saat ini
        $baseQuery = $this->baseFileQuery($request);
        $totalSizeBytes = (clone $baseQuery)->sum('file_size');
        $totalSizeFormatted = $this->formatBytes($totalSizeBytes);
        $diskInfo = $this->getTenantDiskLimitInfo($request);

        $allExtensions = (clone $baseQuery)->pluck('file_name')->map(function ($name) {
            return strtolower(pathinfo($name, PATHINFO_EXTENSION));
        })->filter()->countBy()->sortDesc();

        return response()->json([
            'status' => 'success',
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'total_files' => (clone $baseQuery)->count(),
            'shown_size_formatted' => $this->formatBytes($ukuranTampil),
            'total_size_bytes' => $totalSizeBytes,
            'total_size_formatted' => $totalSizeFormatted,
            'disk_info' => $diskInfo,
            'disks' => $lihatDisk ? MediaQuota::disks($this->baseFileQuery($request)) : null,
            'extensions' => $allExtensions,
        ]);
    }

    /**
     * Upload File Baru langsung dari Media Manager.
     */
    public function upload(Request $request)
    {
        abort_if(!Auth::check(), 403);

        $request->validate([
            'media' => 'required',
        ]);

        $files = $request->file('media');
        if (!is_array($files)) {
            $files = [$files];
        }

        // 1. Validasi kuota disk space tenant sebelum mulai upload
        $diskInfo = $this->getTenantDiskLimitInfo($request);
        if ($diskInfo && !$diskInfo['is_unmetered']) {
            if ($diskInfo['used_bytes'] >= $diskInfo['limit_bytes'] || $diskInfo['remaining_bytes'] <= 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kapasitas disk tenant telah penuh (' . $diskInfo['used_formatted'] . ' dari total ' . $diskInfo['limit_mb'] . ' MB). Silakan hapus file lama terlebih dahulu sebelum mengunggah file baru.',
                    'disk_info' => $diskInfo,
                ], 422);
            }

            $incomingTotalBytes = 0;
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $incomingTotalBytes += (int) $file->getSize();
                }
            }
            if ($incomingTotalBytes > $diskInfo['remaining_bytes']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kapasitas disk tenant tidak mencukupi! File yang dipilih (' . $this->formatBytes($incomingTotalBytes) . ') melebihi sisa kuota penyimpanan (' . $diskInfo['remaining_formatted'] . ' dari total ' . $diskInfo['limit_mb'] . ' MB). Silakan hapus file lama terlebih dahulu.',
                    'disk_info' => $diskInfo,
                ], 422);
            }
        }

        $uploadedResults = [];
        $errors = [];

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                $errors[] = 'File tidak valid atau rusak.';
                continue;
            }
            if ($besar = MediaQuota::terlaluBesar((int) $file->getSize())) {
                $errors[] = $besar;
                continue;
            }

            // Validasi sisa kuota tenant per file
            if ($diskInfo && !$diskInfo['is_unmetered']) {
                $runningUsed = (int) $this->baseFileQuery($request)->sum('file_size');
                $fileBytes = (int) $file->getSize();
                if ($runningUsed >= $diskInfo['limit_bytes'] || ($runningUsed + $fileBytes) > $diskInfo['limit_bytes']) {
                    $errors[] = 'File "' . $file->getClientOriginalName() . '" batal diunggah karena kuota penyimpanan tenant (' . $diskInfo['limit_mb'] . ' MB) telah habis.';
                    continue;
                }
            }

            $fileHash = md5_file($file->getRealPath());
            $tenantHosts = [$request->getHost()];
            if (app()->has('tenant') && function_exists('tenant') && tenant()) {
                $tenant = tenant();
                $tenantHosts = array_values(array_filter([
                    $tenant->domain,
                    $tenant->getAttribute('matched_parked_domain'),
                    $request->getHost()
                ]));
            }

            // Cek duplikasi
            $existing = File::where('child_id', $fileHash)
                ->where(function ($q) use ($tenantHosts) {
                    $q->whereIn('host', $tenantHosts)->orWhereNull('host');
                })->first();

            if ($existing) {
                $errors[] = 'File "' . $file->getClientOriginalName() . '" sudah ada sebelumnya: ' . $existing->file_name;
                continue;
            }

            $addResult = (new File)->addFile([
                'file' => $file,
                'purpose' => 'Upload Media',
                'child_id' => $fileHash,
                'mime_type' => explode(',', allow_mime()),
                'self_upload' => true,
            ]);

            if ($addResult) {
                $rawFileName = str_replace('/media/', '', $addResult);
                $finalFile = File::where('file_name', $rawFileName)->first();
                if ($finalFile) {
                    $host = $this->getActiveHost($finalFile->host);
                    $uploadedResults[] = [
                        'id' => $finalFile->id,
                        'file_name' => $finalFile->file_name,
                        'file_size' => $this->formatBytes($finalFile->file_size),
                        'file_size_bytes' => (int) $finalFile->file_size,
                        // Gambar yang sama sudah ada: addFile memakai file lama, tidak ada ruang tambahan yang terpakai
                        'reused' => $finalFile->child_id !== $fileHash,
                        'url' => $this->getFileUrl($finalFile, $host),
                        'host' => $host,
                    ];
                }
            } else {
                $errors[] = 'Gagal mengunggah file "' . $file->getClientOriginalName() . '".';
            }
        }

        if (count($uploadedResults) > 0) {
            return response()->json([
                'status' => 'success',
                'message' => count($uploadedResults) . ' file berhasil diunggah.',
                'uploaded' => $uploadedResults,
                'disk_info' => $this->getTenantDiskLimitInfo($request),
                'errors' => $errors,
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => count($errors) > 0 ? implode(' ', $errors) : 'Gagal mengunggah file.',
            'disk_info' => $this->getTenantDiskLimitInfo($request),
            'errors' => $errors,
        ], 422);
    }

    /**
     * Memeriksa penggunaan file di tabel options dan posts secara cepat dan teroptimasi.
     */
    private function getFileUsageInfo($fileName, $limit = 25)
    {
        $postUsages = [];
        $optionUsages = [];

        // Tenant hanya memeriksa datanya sendiri, supaya judul konten situs lain tidak ikut tampil
        $tenantId = config('modules.multisite_enabled') && !is_main_domain() && app()->has('tenant') ? tenant()?->id : null;
        $milikSendiri = fn($query) => $query->when($tenantId, fn($q) => $q->where($q->getModel()->getTable() . '.tenant_id', $tenantId));

        // 1. Cek tabel options (cepat, hanya beberapa ratus baris)
        $options = $milikSendiri(Option::withoutGlobalScopes())
            ->where('value', 'LIKE', '%' . $fileName . '%')
            ->take($limit)
            ->get(['id', 'name', 'value']);

        foreach ($options as $o) {
            $optionUsages[] = [
                'id' => $o->id,
                'name' => $o->name,
            ];
        }
        foreach (User::withoutGlobalScopes()->whereIn('photo', ['/media/' . $fileName, 'media/' . $fileName, $fileName])->take($limit)->get(['id', 'name']) as $u) {
            $optionUsages[] = ['id' => $u->id, 'name' => 'Foto profil ' . $u->name];
        }

        // 2. Cek kolom media di tabel posts (cepat menggunakan index posts_media_index)
        $mediaPatterns = ['/media/' . $fileName, 'media/' . $fileName, $fileName];
        $postsMedia = $milikSendiri(Post::withoutGlobalScopes())
            ->whereIn('media', $mediaPatterns)
            ->take($limit)
            ->get(['id', 'title', 'type', 'media']);

        foreach ($postsMedia as $p) {
            $postUsages[$p->id] = [
                'id' => $p->id,
                'title' => $p->title ?: 'Tanpa Judul (ID: ' . $p->id . ')',
                'type' => ucfirst($p->type ?: 'Post'),
                'used_in' => 'Thumbnail / Media Utama',
            ];
        }

        // 3. Cek kolom content di tabel posts (menggunakan Fulltext Index dengan fallback)
        try {
            $postsContent = $milikSendiri(Post::withoutGlobalScopes())
                ->whereRaw('MATCH(content) AGAINST(? IN BOOLEAN MODE)', ['"' . $fileName . '"'])
                ->take($limit)
                ->get(['id', 'title', 'type']);
        } catch (\Exception $e) {
            $postsContent = collect();
        }
        // Indeks teks melewatkan kata yang terlalu pendek, jadi hasil kosong dipastikan sekali lagi
        if ($postsContent->isEmpty()) {
            $postsContent = $milikSendiri(Post::withoutGlobalScopes())
                ->where('content', 'LIKE', '%' . $fileName . '%')
                ->take($limit)
                ->get(['id', 'title', 'type']);
        }

        foreach ($postsContent as $p) {
            if (isset($postUsages[$p->id])) {
                if (!str_contains($postUsages[$p->id]['used_in'], 'Konten Artikel')) {
                    $postUsages[$p->id]['used_in'] .= ', Konten Artikel';
                }
            } else {
                $postUsages[$p->id] = [
                    'id' => $p->id,
                    'title' => $p->title ?: 'Tanpa Judul (ID: ' . $p->id . ')',
                    'type' => ucfirst($p->type ?: 'Post'),
                    'used_in' => 'Konten Artikel',
                ];
            }
        }

        // 4. Cek kolom data_field di tabel posts (hanya memindai ID yang teridentifikasi memiliki media)
        $cachedDfIds = Cache::remember('mm_posts_with_media_data_field', 1800, function () {
            return Post::withoutGlobalScopes()
                ->where('data_field', 'LIKE', '%media/%')
                ->pluck('id')
                ->toArray();
        });

        // Daftar di atas disimpan 30 menit; konten yang dibuat atau diubah setelahnya ditambahkan di sini
        $recentDfIds = Post::withoutGlobalScopes()
            ->where('updated_at', '>=', now()->subMinutes(35))
            ->whereNotNull('data_field')
            ->pluck('id')
            ->toArray();

        $allDfIds = array_values(array_unique(array_merge($cachedDfIds ?: [], $recentDfIds ?: [])));

        if (!empty($allDfIds)) {
            $postsDf = $milikSendiri(Post::withoutGlobalScopes())
                ->whereIn('id', $allDfIds)
                ->where('data_field', 'LIKE', '%' . $fileName . '%')
                ->take($limit)
                ->get(['id', 'title', 'type']);

            foreach ($postsDf as $p) {
                if (isset($postUsages[$p->id])) {
                    if (!str_contains($postUsages[$p->id]['used_in'], 'Data Field')) {
                        $postUsages[$p->id]['used_in'] .= ', Data Field';
                    }
                } else {
                    $postUsages[$p->id] = [
                        'id' => $p->id,
                        'title' => $p->title ?: 'Tanpa Judul (ID: ' . $p->id . ')',
                        'type' => ucfirst($p->type ?: 'Post'),
                        'used_in' => 'Data Field',
                    ];
                }
            }
        }

        // 5. Cek kolom data_loop di tabel posts (hanya memindai ID yang teridentifikasi memiliki media)
        $cachedDlIds = Cache::remember('mm_posts_with_media_data_loop', 1800, function () {
            return Post::withoutGlobalScopes()
                ->where('data_loop', 'LIKE', '%media/%')
                ->pluck('id')
                ->toArray();
        });

        $recentDlIds = Post::withoutGlobalScopes()
            ->where('updated_at', '>=', now()->subMinutes(35))
            ->whereNotNull('data_loop')
            ->pluck('id')
            ->toArray();

        $allDlIds = array_values(array_unique(array_merge($cachedDlIds ?: [], $recentDlIds ?: [])));

        if (!empty($allDlIds)) {
            $postsDl = $milikSendiri(Post::withoutGlobalScopes())
                ->whereIn('id', $allDlIds)
                ->where('data_loop', 'LIKE', '%' . $fileName . '%')
                ->take($limit)
                ->get(['id', 'title', 'type']);

            foreach ($postsDl as $p) {
                if (isset($postUsages[$p->id])) {
                    if (!str_contains($postUsages[$p->id]['used_in'], 'Data Loop')) {
                        $postUsages[$p->id]['used_in'] .= ', Data Loop';
                    }
                } else {
                    $postUsages[$p->id] = [
                        'id' => $p->id,
                        'title' => $p->title ?: 'Tanpa Judul (ID: ' . $p->id . ')',
                        'type' => ucfirst($p->type ?: 'Post'),
                        'used_in' => 'Data Loop',
                    ];
                }
            }
        }

        return [
            'is_used' => (count($postUsages) > 0 || count($optionUsages) > 0),
            'post_usages' => array_values($postUsages),
            'option_usages' => $optionUsages,
        ];
    }

    /**
     * Validasi sebelum menghapus: Cek apakah file terpakai di table `posts` atau `options`.
     */
    public function checkUsage(Request $request, $id)
    {
        abort_if(!Auth::check(), 403);

        $file = $this->baseFileQuery($request)->findOrFail($id);
        $fileSize = $this->resolveAndPersistFileSize($file);
        $fileName = $file->file_name;

        $usage = $this->getFileUsageInfo($fileName, 25);
        $isUsed = $usage['is_used'];

        return response()->json([
            'status' => 'success',
            'file_id' => $file->id,
            'file_name' => $file->file_name,
            'file_size' => $this->formatBytes($fileSize),
            'is_used' => $isUsed,
            'can_delete' => !$isUsed,
            'total_post_references' => count($usage['post_usages']),
            'total_option_references' => count($usage['option_usages']),
            'post_usages' => $usage['post_usages'],
            'option_usages' => $usage['option_usages'],
            'message' => $isUsed
                ? 'File tidak dapat dihapus karena masih digunakan pada konten atau pengaturan website!'
                : 'File aman untuk dihapus. Tidak ada referensi di tabel posts maupun options.',
        ]);
    }

    /**
     * Hapus file setelah divalidasi tidak terpakai di `posts` dan `options`.
     */
    public function destroy(Request $request, $id)
    {
        abort_if(!Auth::check(), 403);

        $file = $this->baseFileQuery($request)->findOrFail($id);
        $fileName = $file->file_name;

        // Validasi cepat di backend sebelum menghapus
        $usage = $this->getFileUsageInfo($fileName, 1);
        if ($usage['is_used']) {
            $whereList = [];
            if (!empty($usage['post_usages'])) {
                $whereList[] = 'tabel posts';
            }
            if (!empty($usage['option_usages'])) {
                $whereList[] = 'tabel options';
            }
            return response()->json([
                'status' => 'error',
                'message' => 'Penghapusan dibatalkan! File "' . $fileName . '" masih digunakan pada ' . implode(' dan ', $whereList) . '.',
            ], 422);
        }

        try {
            // Hapus file fisik dari disk storage
            if ($file->disk && Storage::disk($file->disk)->exists($file->file_path)) {
                Storage::disk($file->disk)->delete($file->file_path);
            }

            // Hapus cache media
            foreach (array_unique([$file->host, $this->getActiveHost($file->host), $request->getHost()]) as $host) {
                Cache::forget($host . ':media:' . $fileName);
            }

            // Log aktivitas
            Log::channel('daily')->warning('Media Manager: File deleted ' . $fileName, [
                'user' => Auth::user()->email ?? Auth::id(),
                'ip' => get_client_ip(),
                'path' => $file->file_path,
            ]);

            // Hapus record dari database
            $file->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'File "' . $fileName . '" berhasil dihapus secara permanen.',
                'disk_info' => $this->getTenantDiskLimitInfo($request),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas gagal dihapus. Penyebabnya tercatat di log.',
            ], 500);
        }
    }

    /**
     * Edit Gambar (Crop, Rotate, Flip, Resize) jika file gambar.
     */
    public function editImage(Request $request, $id)
    {
        abort_if(!Auth::check(), 403);

        $user = $request->user();
        $file = $this->baseFileQuery($request)
            // Selain admin: hanya berkas situs ini yang memang boleh ia lihat
            ->when(!$user->isAdmin(), fn($q) => $q
                ->when($this->canSeeDisks(), fn($q) => $q->where(fn($q) => $q->where('host', $request->getHost())->orWhereNull('host')))
                ->where(fn($q) => $q->whereNull('file_auth')->orWhere('file_auth', $user->id)))
            ->findOrFail($id);
        if ($request->action === 'overwrite' && !$user->isAdmin() && (int) $file->user_id !== (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gambar ini diunggah pengguna lain. Simpan hasilnya sebagai salinan.',
            ], 403);
        }

        // Validasi apakah file adalah gambar
        $ext = strtolower(pathinfo($file->file_name, PATHINFO_EXTENSION));
        $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $imageExts)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hanya file gambar (WebP, PNG, JPG, GIF) yang dapat diedit.',
            ], 422);
        }
        // Hasil edit disimpan apa adanya, jadi berkas terenkripsi akan berubah menjadi berkas terbuka yang rusak
        if (!empty($file->encrypt_key)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas terenkripsi tidak bisa diedit.',
            ], 422);
        }

        $request->validate([
            'image_file' => 'nullable|file|mimes:jpeg,jpg,png,webp,gif|max:25600',
            'image_data' => 'nullable|string|max:25000000',
            'action' => 'required|in:overwrite,new',
            'new_name' => 'nullable|string|max:100',
        ]);

        if (!$request->hasFile('image_file') && !$request->filled('image_data')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data gambar tidak ditemukan.',
            ], 422);
        }

        try {
            // Isi gambar saja yang diterima: teks bebas bisa berupa lokasi berkas di server
            $rawSource = $request->hasFile('image_file')
                ? file_get_contents($request->file('image_file')->getRealPath())
                : (preg_match('#^data:image/(?:png|jpe?g|webp|gif);base64,#', (string) $request->image_data, $awalan)
                    ? base64_decode(substr($request->image_data, strlen($awalan[0])), true)
                    : false);
            $ukuran = is_string($rawSource) ? @getimagesizefromstring($rawSource) : false;
            if (!$ukuran || $ukuran[0] * $ukuran[1] > 40_000_000) {
                return response()->json([
                    'status' => 'error',
                    'message' => $ukuran ? 'Ukuran gambar terlalu besar untuk diedit (maksimal 40 megapiksel).' : 'Data gambar tidak valid.',
                ], 422);
            }

            $image = Image::decodeBinary($rawSource);

            // Tentukan format encoding sesuai ekstensi asli
            $targetExt = $ext;
            if ($targetExt === 'jpg') {
                $targetExt = 'jpeg';
            }

            try {
                $encodedBytes = $image->encodeUsingFileExtension($targetExt, quality: 92)->toString();
            } catch (\Throwable $encodeEx) {
                // Fallback jika format webp tidak didukung GD di hosting
                $targetExt = ($ext === 'png') ? 'png' : 'jpeg';
                $encodedBytes = $image->encodeUsingFileExtension($targetExt, quality: 90)->toString();
            }

            if ($request->action === 'overwrite') {
                $newSizeBytes = strlen($encodedBytes);
                $diffBytes = $newSizeBytes - (int) $file->file_size;
                $diskInfo = $this->getTenantDiskLimitInfo($request);
                if ($diskInfo && !$diskInfo['is_unmetered'] && $diffBytes > 0 && $diffBytes > $diskInfo['remaining_bytes']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Ukuran gambar hasil edit melebihi sisa kapasitas disk tenant. Sisa kuota: ' . $diskInfo['remaining_formatted'] . '.',
                        'disk_info' => $diskInfo,
                    ], 422);
                }

                // TIMPA GAMBAR ASLI
                Storage::disk($file->disk)->put($file->file_path, $encodedBytes);

                $file->file_size = $newSizeBytes;
                $file->file_type = 'image/' . $targetExt;
                $file->updated_at = now();
                $file->refreshFingerprint($encodedBytes);
                $file->save();

                // Bersihkan cache media
                Cache::forget($file->host . ':media:' . $file->file_name);
                Cache::forget(request()->getHost() . ':media:' . $file->file_name);
                Cache::forget('media:' . $file->file_name);

                $host = $this->getActiveHost($file->host);
                if (!empty($host) && $host !== $file->host) {
                    Cache::forget($host . ':media:' . $file->file_name);
                }

                $tag = md5($file->file_size);
                return response()->json([
                    'status' => 'success',
                    'mode' => 'overwrite',
                    'message' => 'Gambar "' . $file->file_name . '" berhasil diperbarui!',
                    'file' => [
                        'id' => $file->id,
                        'file_name' => $file->file_name,
                        'file_path' => $file->file_path,
                        'file_type' => $file->file_type,
                        'file_size' => $file->file_size,
                        'file_size_formatted' => $this->formatBytes($file->file_size),
                        'extension' => strtoupper($targetExt === 'jpeg' ? 'jpg' : $targetExt),
                        'is_image' => true,
                        'is_video' => false,
                        'is_audio' => false,
                        'is_pdf' => false,
                        'is_doc' => false,
                        'is_archive' => false,
                        'tag' => $tag,
                        'url' => $this->getFileUrl($file, $host) . '?tag=' . $tag,
                        'thumb_url' => $this->getFileUrl($file, $host) . '?size=small&tag=' . $tag,
                        'host' => $host,
                        'disk' => $user->isAdmin() && $this->canSeeDisks() ? MediaQuota::diskLabel($file->disk) . ' (' . ($file->disk ?: config('filesystems.default')) . ')' : null,
                        'is_private' => $file->file_auth !== null,
                        'can_edit' => true,
                        'uploader' => $file->user?->name ?? 'Sistem',
                        'created_at' => $file->created_at ? $file->created_at->translatedFormat('d M Y H:i') : '-',
                    ],
                    'disk_info' => $this->getTenantDiskLimitInfo($request),
                ]);
            } else {
                // SIMPAN SEBAGAI FILE BARU
                $diskInfo = $this->getTenantDiskLimitInfo($request);
                $newSizeBytes = strlen($encodedBytes);
                if ($diskInfo && !$diskInfo['is_unmetered'] && $newSizeBytes > $diskInfo['remaining_bytes']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Kapasitas disk tenant tidak mencukupi untuk menyimpan gambar baru (' . $this->formatBytes($newSizeBytes) . '). Sisa kuota: ' . $diskInfo['remaining_formatted'] . '.',
                        'disk_info' => $diskInfo,
                    ], 422);
                }

                $customName = $request->filled('new_name') ? Str::slug($request->new_name) : pathinfo($file->file_name, PATHINFO_FILENAME) . '-edited';
                $newFileName = $customName . '-' . Str::lower(Str::random(4)) . '.' . ($targetExt === 'jpeg' ? 'jpg' : $targetExt);

                $host = $file->host ?: $request->getHost();
                $directory = (config('flc.disk_directory') ? config('flc.disk_directory') . '/' : $host . '/') . Carbon::now()->format('Y/m/d');
                $newPath = $directory . '/' . $newFileName;

                Storage::disk($file->disk)->put($newPath, $encodedBytes);

                $newFile = (new File)->refreshFingerprint($encodedBytes)->fill([
                    'user_id' => Auth::id(),
                    'file_path' => $newPath,
                    'file_type' => 'image/' . ($targetExt === 'jpg' ? 'jpeg' : $targetExt),
                    'file_name' => $newFileName,
                    'file_size' => strlen($encodedBytes),
                    'file_auth' => $file->file_auth, // salinan berkas privat tetap privat
                    'disk' => $file->disk,
                    'host' => $host,
                    'purpose' => 'edited-media',
                    'child_id' => md5($encodedBytes),
                    'fileable_type' => File::class, // wajib diisi; sama seperti unggahan pustaka lain
                    'fileable_id' => 0,
                ]);
                $newFile->save();
                $newFile->updateQuietly(['fileable_id' => $newFile->id]);

                Cache::rememberForever($newFile->host . ":media:{$newFile->file_name}", function () use ($newFile) {
                    return [
                        'file_path' => $newFile->file_path,
                        'file_type' => $newFile->file_type,
                        'file_host' => $newFile->host,
                        'file_auth' => $newFile->file_auth,
                        'file_size' => $newFile->file_size,
                        'file_hits' => 0,
                        'file_disk' => $newFile->disk,
                        'encrypt_key' => null,
                    ];
                });

                $newFileHost = $this->getActiveHost($newFile->host);
                $newTag = md5($newFile->file_size);
                return response()->json([
                    'status' => 'success',
                    'mode' => 'new',
                    'message' => 'Gambar baru "' . $newFileName . '" berhasil disimpan ke Media Library!',
                    'disk_info' => $this->getTenantDiskLimitInfo($request),
                    'file' => [
                        'id' => $newFile->id,
                        'file_name' => $newFile->file_name,
                        'file_path' => $newFile->file_path,
                        'file_type' => $newFile->file_type,
                        'file_size' => $newFile->file_size,
                        'file_size_formatted' => $this->formatBytes($newFile->file_size),
                        'extension' => strtoupper($targetExt === 'jpeg' ? 'jpg' : $targetExt),
                        'is_image' => true,
                        'is_video' => false,
                        'is_audio' => false,
                        'is_pdf' => false,
                        'is_doc' => false,
                        'is_archive' => false,
                        'tag' => $newTag,
                        'url' => $this->getFileUrl($newFile, $newFileHost) . '?tag=' . $newTag,
                        'thumb_url' => $this->getFileUrl($newFile, $newFileHost) . '?size=small&tag=' . $newTag,
                        'host' => $newFileHost,
                        'disk' => $user->isAdmin() && $this->canSeeDisks() ? MediaQuota::diskLabel($newFile->disk) . ' (' . ($newFile->disk ?: config('filesystems.default')) . ')' : null,
                        'is_private' => $newFile->file_auth !== null,
                        'can_edit' => true,
                        'uploader' => Auth::user()?->name ?? 'Sistem',
                        'created_at' => $newFile->created_at ? $newFile->created_at->translatedFormat('d M Y H:i') : Carbon::now()->translatedFormat('d M Y H:i'),
                    ],
                ]);
            }
        } catch (\Exception $e) {
            Log::channel('daily')->error('Media Manager: Edit image failed - ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gambar gagal diproses. Penyebabnya tercatat di log.',
            ], 500);
        }
    }
}
