<?php
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Http\Controllers\BackupController;
use Leazycms\Web\Http\Controllers\TenantBackupController;
use Leazycms\Web\Http\Controllers\CategoryController;
use Leazycms\Web\Http\Controllers\CommentController;
use Leazycms\Web\Http\Controllers\MediaManagerController;
use Leazycms\Web\Http\Controllers\NotificationController;
use Leazycms\Web\Http\Controllers\PanelController;
use Leazycms\Web\Http\Controllers\PollingController;
use Leazycms\Web\Http\Controllers\PostController;
use Leazycms\Web\Http\Controllers\TagController;
use Leazycms\Web\Http\Controllers\TenantController;
use Leazycms\Web\Http\Controllers\ThemeController;
use Leazycms\Web\Http\Controllers\UserController;

Route::controller(MediaManagerController::class)->prefix('media-manager')->name('media-manager.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/list', 'list')->name('list');
    Route::post('/upload', 'upload')->name('upload');
    Route::get('/check-usage/{id}', 'checkUsage')->name('check-usage');
    Route::delete('/destroy/{id}', 'destroy')->name('destroy');
    Route::post('/edit-image/{id}', 'editImage')->name('edit-image');
});

Route::post('files/upload_image_summernote', [PostController::class, 'uploadImageSummernote'])->name('upload_image_summernote');
Route::post('files/upload_file_summernote', [PostController::class, 'uploadFileSummernote'])->name('upload_file_summernote');
Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('read-all', 'markAll')->name('read_all');
    Route::post('{notification}/read', 'mark')->name('read');
});
Route::controller(\Leazycms\Web\Http\Controllers\PushController::class)->prefix('push')->name('push.')->middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('/', 'simpan')->name('simpan');
    Route::post('hapus', 'hapus')->name('hapus');
});
Route::get('comments', [CommentController::class, 'index'])->name('comments');
Route::post('comments', [CommentController::class, 'tindak'])->name('comments.tindak');
Route::post('comments/tempat', [CommentController::class, 'tempat'])->name('comments.tempat');
Route::post('comments/{comment}/balas', [CommentController::class, 'balas'])->name('comments.balas');
Route::get('comments-get/{post}', [CommentController::class, 'tulisan'])->whereNumber('post')->name('comments.get');
Route::get('global-media-list', [PanelController::class, 'globalMediaList'])->name('global.media.list');
Route::controller(\Leazycms\Web\Http\Controllers\BlockedIpController::class)->prefix('security/blocked-ip')->group(function () {
    Route::get('/', 'index')->name('blocked-ip');
    Route::post('/', 'store')->name('blocked-ip.store');
    Route::post('tindak', 'tindak')->name('blocked-ip.tindak');
});
Route::controller(\Leazycms\Web\Http\Controllers\ContentReviewController::class)->prefix('pemeriksaan-konten')->name('konten')->group(function () {
    Route::get('/', 'index');
    Route::post('tindak', 'tindak')->name('.tindak');
    Route::post('pindai', 'pindai')->middleware('throttle:120,1')->name('.pindai');
    Route::post('aturan', 'aturan')->name('.aturan');
});
Route::controller(\Leazycms\Web\Http\Controllers\ApiAccessController::class)->prefix('api-akses')->name('api-akses')->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'tindak')->name('.tindak');
    Route::post('kunci', 'simpanKunci')->middleware('throttle:30,1')->name('.kunci');
    Route::post('ip', 'ipBebas')->name('.ip');
    Route::get('data/{modul}', 'modul')->name('.modul');
    Route::post('data/{modul}', 'simpanModul')->name('.modul.simpan');
});
Route::controller(\Leazycms\Web\Http\Controllers\BannerOrderAdminController::class)->prefix('pesanan-banner')->name('pesanan-banner')->group(function () {
    Route::get('/', 'index');
    Route::get('pengaturan', 'pengaturan')->name('.pengaturan');
    Route::post('pengaturan', 'simpan')->name('.simpan');
    Route::get('{id}', 'lihat')->whereNumber('id')->name('.lihat');
    Route::post('{id}', 'putuskan')->whereNumber('id')->name('.putuskan');
    Route::get('{id}/berkas/{jenis}', 'berkas')->whereNumber('id')->whereIn('jenis', ['gambar', 'bukti'])->name('.berkas');
});
Route::controller(\Leazycms\Web\Http\Controllers\AdsenseController::class)->prefix('monetisasi')->name('monetisasi')->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'simpan')->name('.simpan');
    Route::post('halaman', 'halaman')->name('.halaman');
});
Route::match(['get', 'post'], 'print/posts', [PostController::class, 'printPosts'])->name('print.posts');
Route::match(['get', 'post'], 'print/post/{id}', [PostController::class, 'printDetail'])->name('post.print_detail');
Route::get('posts/filter-options', [PostController::class, 'filterOptions'])->name('posts.filter_options');
foreach (get_module() as $value) {
    Route::controller(PostController::class)->group(function () use ($value) {
        if (in_array('index', $value->route)) {
            Route::get($value->name, 'index')->name($value->name);
            Route::post($value->name, 'datatable')->name($value->name . '.datatable');
            Route::match(['get', 'post'], $value->name . '/{id}/print', 'printDetail')->name($value->name . '.print_detail');
            if (!in_array($value->name, ['menu', 'banner'])) {
                Route::get($value->name . '/{id}/lihat', 'show')->whereNumber('id')->name($value->name . '.show');
                Route::post($value->name . '/{post}/pratinjau', 'pratinjau')->whereNumber('post')->middleware('throttle:60,1')->name($value->name . '.pratinjau');
            }
        }
        if (in_array('create', $value->route)) {

            Route::get($value->name . '/create', 'create')->name($value->name . '.create');
        }
        if (in_array('update', $value->route)) {

            Route::get($value->name . '/{id}/edit', 'edit')->name($value->name . '.edit');
            Route::put($value->name . '/{post}/edit', 'update')->name($value->name . '.update');
            if ($value->name === 'menu') {
                Route::post('menu/{post}/posisi', 'posisiMenu')->name('menu.posisi');
            }
        }

        if (in_array('delete', $value->route)) {
            Route::delete($value->name . '/{post}/edit', 'destroy')->name($value->name . '.destroyer');
            Route::post($value->name . '/bulkaction', 'bulkaction')->name($value->name . '.bulkaction');
            Route::post($value->name . '/delete-all', 'deleteAll')->name($value->name . '.delete_all');
            Route::post($value->name . '/restore-all', 'restoreAll')->name($value->name . '.restore_all');
            Route::post($value->name . '/reorder', 'reorder')->name($value->name . '.reorder');
            Route::post($value->name . '/sync-dummy', 'syncDummy')->name($value->name . '.sync_dummy');
            Route::match(['get', 'post'], $value->name . '/{post}/restore', 'restore')->name($value->name . '.restore');
        }

        Route::post('/post/status', [PostController::class, 'updateStatus'])->name('post.status');
        Route::post('/post/toggle-field', [PostController::class, 'updateToggleField'])->name('post.toggle_field');
        Route::post('/post/date-selector-field', [PostController::class, 'updateDateSelectorField'])->name('post.date_selector_field');

    });
    if ($value->form->category) {


        Route::controller(CategoryController::class)->group(function () use ($value) {
            Route::get($value->name . '/category', 'index')->name($value->name . '.category');
            Route::post($value->name . '/category', 'datatable')->name($value->name . '.category.datatable');
            Route::get($value->name . '/category/create', 'create')->name($value->name . '.category.create');
            Route::post($value->name . '/category/create', 'store')->name($value->name . '.category.store');
            Route::post($value->name . '/category/reorder', 'reorder')->name($value->name . '.category.reorder');
            Route::get($value->name . '/category/{category}/edit', 'edit')->name($value->name . '.category.edit');
            Route::put($value->name . '/category/{category}/edit', 'update')->name($value->name . '.category.update');
            Route::delete($value->name . '/category/{category}/edit', 'destroy')->name($value->name . '.category.destroy');
            Route::post($value->name . '/category/bulk-delete', 'bulkDelete')->name($value->name . '.category.bulk-delete');
        });
    }
}
Route::controller(BackupController::class)->prefix('setting/gdrive')->name('setting.gdrive')->group(function () {
    // Alamat callback sudah didaftarkan pengguna di Google Cloud Console, jadi jangan diganti
    Route::get('auth', 'hubungkanDrive')->name('.auth');
    Route::get('callback', 'terimaDrive')->name('.callback');
    Route::post('disconnect', 'putuskanDrive')->name('.disconnect');
});
Route::controller(TenantBackupController::class)->prefix('backup-website')->name('backup-website')->group(function () {
    Route::get('/', 'index');
    Route::post('jalankan', 'jalankan')->middleware('throttle:10,1')->name('.jalankan');
    Route::get('keadaan', 'keadaan')->name('.keadaan');
    Route::post('pulihkan', 'pulihkan')->middleware('throttle:10,1')->name('.pulihkan');
});
Route::controller(BackupController::class)->prefix('backup')->name('backup')->group(function () {
    Route::get('/', 'index');
    Route::post('jalankan', 'jalankan')->name('.jalankan');
    Route::get('keadaan', 'keadaan')->name('.keadaan');
    Route::post('pengaturan', 'pengaturan')->name('.pengaturan');
    Route::post('drive', 'simpanDrive')->name('.drive');
    Route::post('kunci', 'kunci')->middleware('throttle:10,1')->name('.kunci');
    Route::get('berkas/{nama}', 'unduh')->name('.unduh');
    Route::delete('berkas/{nama}', 'hapus')->name('.hapus');
    Route::post('unggah', 'unggah')->name('.unggah');
    Route::post('periksa', 'periksa')->middleware('throttle:20,1')->name('.periksa');
    Route::post('pulihkan', 'pulihkan')->middleware('throttle:10,1')->name('.pulihkan');
});
Route::controller(\Leazycms\Web\Http\Controllers\LogController::class)->prefix('logs')->group(function () {
    Route::get('/', 'index')->name('panel.logs');
    Route::get('unduh/{berkas}', 'unduh')->middleware('throttle:20,1')->name('panel.logs.unduh');
    Route::post('hapus', 'hapus')->name('panel.logs.hapus');
});
Route::get('cari-cepat', \Leazycms\Web\Http\Controllers\PanelSearchController::class)->middleware('throttle:120,1')->name('panel.search');
Route::controller(PanelController::class)->group(function () {
    Route::get('dashboard', 'index')->name('panel.dashboard');
    Route::get('dashboard/kondisi-platform', [\Leazycms\Web\Http\Controllers\PlatformPulseController::class, 'index'])->name('platform.kondisi');
    Route::get('dashboard/lokasi-tenant/{tenant}', [\Leazycms\Web\Http\Controllers\PlatformPulseController::class, 'lokasi'])->whereNumber('tenant')->name('platform.lokasi');
    Route::match(['get', 'post'], 'dashboard/visitor-stats', 'visitor')->name('visitor.data');
    Route::get('admin_path/{path}', 'admin_path')->name('admin_path_changer');
    Route::match(['get', 'post'], 'appearance', 'appearance')->name('appearance');
    Route::post('appearance/logo', [\Leazycms\Web\Http\Controllers\LogoController::class, 'contoh'])->middleware('throttle:240,1')->name('appearance.logo');
    Route::get('appearance/preview/{folder}', 'templatePreviewImage')->name('appearance.preview_image');
    Route::get('appearance/template-store', 'templateStore')->name('appearance.template_store');
    Route::get('appearance/template-store/{id}', 'templateDetail')->name('appearance.template_detail');
    Route::post('appearance/install-cloud', 'installCloudTemplate')->name('appearance.install_cloud');
    Route::post('appearance/activate', 'activateTemplate')->name('appearance.activate_template');
    Route::match(['get', 'post'], 'cache', 'cache')->name('cache-manager');
    Route::match(['get', 'post'], 'appearance/editor', 'editorTemplate')->name('appearance.editor');
    Route::match(['get', 'put'], 'setting', 'setting')->name('setting');
    Route::post('jumlah-per-halaman', 'jumlahPerHalaman')->name('modul.per_halaman');
    Route::get('setting/pratinjau-login', 'pratinjauLogin')->name('setting.pratinjau_login');
    Route::match(['get', 'post'], 'option/{slug}', 'option')->name('option');
    Route::match(['get', 'post'], 'menu-target', 'menu_target')->name('menu-target');
    Route::match(['get', 'put'], 'profile', 'profile')->name('profile');
    Route::match(['get', 'post'], 'plugins', 'plugins')->name('admin.plugins');
    Route::match(['post'], 'plugins/upload', 'uploadPlugin')->name('admin.plugins.upload');
    Route::post('plugins/update', 'updatePlugin')->name('admin.plugins.update');
    Route::get('plugins/cloud-store', 'pluginStore')->name('admin.plugins.store');
    Route::get('plugins/cloud-store/{id}', 'pluginDetail')->name('admin.plugins.detail');
    Route::post('plugins/install-cloud', 'installCloudPlugin')->name('admin.plugins.install_cloud');
});
Route::controller(UserController::class)->group(function () {
    Route::get('role', 'roleIndex')->name('role');
    Route::post('role', 'roleUpdate')->name('role.update');
    Route::post('role/tambah', 'roleTambah')->name('role.tambah');
    Route::delete('role', 'roleHapus')->name('role.hapus');
    Route::get('user', 'index')->name('user');
    Route::get('user/create', 'create')->name('user.create');
    Route::post('user/create', 'store')->name('user.store');
    Route::get('user/{users}/edit', 'edit')->name('user.edit');
    Route::put('users/{user}/edit', 'update')->name('user.update');
    Route::delete('user/{user}/edit', 'destroy')->name('user.destroy');
    Route::post('user/{user}/status', 'status')->name('user.status');
    Route::get('user/{user}/konten', 'konten')->name('user.konten');
    Route::match(['get', 'post'], 'account', 'account')->name('user.account');
});

if (config('modules.multisite_enabled')) {
    Route::controller(\Leazycms\Web\Http\Controllers\PlatformAdsController::class)->prefix('banner-tenant')->name('banner-tenant')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->name('.store');
        Route::post('tindak', 'tindak')->name('.tindak');
        Route::post('letak', 'letak')->name('.letak');
        Route::get('create', 'create')->name('.create');
        Route::get('{id}/edit', 'edit')->name('.edit');
        Route::put('{id}/edit', 'update')->name('.update');
    });
    Route::controller(TenantController::class)->group(function () {
        Route::get('tenant', 'index')->name('tenant.index');
        Route::patch('tenant/{tenant}/status', 'status')->name('tenant.status');
        Route::patch('tenant/{tenant}/tinjau', 'tinjau')->name('tenant.tinjau');
        Route::patch('tenant/{tenant}/blokir', 'blokir')->name('tenant.blokir');
        Route::get('tenant/create', 'create')->name('tenant.create');
        Route::post('tenant/create', 'store')->name('tenant.store');
        Route::get('tenant/{tenant}/login', 'loginToTenant')->name('tenant.login');
        Route::get('tenant/{tenant}/edit', 'edit')->name('tenant.edit');
        Route::put('tenant/{tenant}/edit', 'update')->name('tenant.update');
        Route::delete('tenant/{tenant}/edit', 'destroy')->name('tenant.destroy');

        // cPanel API Configuration
        Route::post('tenant/cpanel-config/form', 'cpanelApiConfigForm')->name('tenant.cpanel.form');
        Route::post('tenant/cpanel-config/save', 'cpanelApiConfigSave')->name('tenant.cpanel.save');


        // Brand Master Configuration
        Route::get('tenant/brand-config/form', 'brandConfigForm')->name('tenant.brand.form');
        Route::post('tenant/brand-config/save', 'brandConfigSave')->name('tenant.brand.save');

        // Tenant Notice Popup Configuration
        Route::get('tenant/notice-config/form', 'noticeConfigForm')->name('tenant.notice.form');
        Route::post('tenant/notice-config/save', 'noticeConfigSave')->name('tenant.notice.save');
    });
}
Route::controller(TagController::class)->group(function () {
    Route::get('tags', 'index')->name('tag');
    Route::get('tags/create', 'create')->name('tag.create');
    Route::post('tags/create', 'store')->name('tag.store');
    Route::post('tags', 'tindak')->name('tag.tindak');
    Route::get('tags/{tag}/edit', 'edit')->name('tag.edit');
    Route::put('tags/{tag}/update', 'update')->name('tag.update');
    Route::delete('tags/{tag}/edit', 'destroy')->name('tag.destroy');
});

if (config('modules.multisite_enabled')) {
    Route::controller(ThemeController::class)->group(function () {
        Route::get('theme', 'index')->name('theme.index');
        Route::post('theme', 'tindak')->name('theme.tindak');
        Route::get('theme/create', 'create')->name('theme.create');
        Route::post('theme/create', 'store')->name('theme.store');
        Route::get('theme/{theme}/edit', 'edit')->name('theme.edit');
        Route::put('theme/{theme}/edit', 'update')->name('theme.update');
        Route::post('theme/{theme}/update-git', 'updateFromGit')->name('theme.update_git');
    });
}
Route::controller(PollingController::class)->group(function () {
    Route::get('polling', 'index')->name('polling');
    Route::post('polling/generate-default', 'generateDefault')->name('polling.generate_default');
    Route::get('polling/create', 'create')->name('polling.create');
    Route::post('polling/create', 'store')->name('polling.store');
    Route::post('polling', 'tindak')->name('polling.tindak');
    Route::get('polling/{polling}/edit', 'edit')->name('polling.edit');
    Route::put('polling/{polling}/update', 'update')->name('polling.update');
    Route::delete('polling/{polling}/edit', 'destroy')->name('polling.destroy');
});
if ($custom = config('modules.custom_menu')) {
    foreach ($custom as $menu) {
        if ($menu['method'] == 'resource') {
            Route::resource($menu['path'], $menu['controller'])->middleware('auth');
        } else {
            Route::match(is_array($menu['method']) ? $menu['method'] : [$menu['method']], $menu['path'], [$menu['controller'], $menu['function']])->name($menu['name'])->middleware('auth');

        }
    }
}
