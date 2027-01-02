<?php

namespace Leazycms\Web\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Satu catatan untuk tiap aksi: siapa melakukan apa, pada data yang mana, kolom apa yang berubah, dan hasilnya.
 * Data yang tersentuh diketahui dari model yang disimpan selama permintaan, jadi berlaku juga untuk plugin.
 * Isi data tidak pernah ditulis, hanya judul dan nama kolomnya.
 */
class LogAksi
{
    /** Hanya membaca, terkirim sendiri berulang kali, atau sudah punya catatannya sendiri. */
    private const LEWATI = ['*pratinjau*', '*preview*', '*visitor*', '*datatable*', '*.data', 'post.track', 'notifications.*', 'push.*', 'login', 'logout', 'captcha*', 'livewire*', 'default-livewire*',
        'backup.periksa', 'panel.logs.hapus', 'tenant.cpanel.form', '*.print_detail', 'polling.hasil'];

    /** Dibuka dengan GET tetapi tetap perlu tercatat. */
    private const GET = ['tenant.login' => 'Masuk ke panel tenant', 'backup.unduh' => 'Mengunduh backup', 'panel.logs.unduh' => 'Mengunduh catatan log', 'admin_path_changer' => 'Mengubah alamat panel',
        'setting.gdrive.callback' => 'Menghubungkan Google Drive', 'theme.download' => 'Mengunduh template'];

    /** Nama rute => kalimat, untuk aksi yang tidak terbaca dari datanya. */
    private const KALIMAT = [
        'setting' => 'Mengubah pengaturan website', 'profile' => 'Mengubah identitas website', 'option' => 'Mengubah tampilan website', 'cache-manager' => 'Mengatur cache',
        'appearance.editor' => 'Mengubah kode template', 'appearance.activate_template' => 'Mengganti template', 'appearance.install_cloud' => 'Memasang template dari toko', 'appearance' => 'Mengatur template',
        'admin.plugins.upload' => 'Memasang plugin dari berkas', 'admin.plugins.update' => 'Memperbarui plugin', 'admin.plugins.install_cloud' => 'Memasang plugin dari toko', 'admin.plugins' => 'Mengatur plugin',
        'theme.update_git' => 'Memperbarui template', 'theme.tindak' => 'Mengatur template', 'modul.per_halaman' => 'Mengatur jumlah per halaman', 'menu-target' => 'Mengatur menu',
        'backup.jalankan' => 'Membuat backup', 'backup.pulihkan' => 'Memulihkan backup', 'backup.unggah' => 'Mengunggah backup', 'backup.hapus' => 'Menghapus backup', 'backup.kunci' => 'Melihat kunci backup', 'backup.pengaturan' => 'Mengatur backup',
        'backup.drive' => 'Mengatur Google Drive', 'setting.gdrive.disconnect' => 'Memutus Google Drive', 'backup-website.jalankan' => 'Membuat backup website', 'backup-website.pulihkan' => 'Memulihkan backup website',
        'user.account' => 'Mengubah akun sendiri', 'user.status' => 'Mengubah status pengguna', 'role.update' => 'Mengubah hak akses', 'role.tambah' => 'Menambah peran', 'role.hapus' => 'Menghapus peran',
        'tenant.store' => 'Membuat tenant', 'tenant.update' => 'Mengubah tenant', 'tenant.destroy' => 'Menghapus tenant', 'tenant.status' => 'Mengubah status tenant', 'tenant.tinjau' => 'Mengubah masa tinjau tenant', 'tenant.blokir' => 'Mengubah blokir akun admin tenant', 'wb.tenants.review' => 'Memutuskan website pendaftar', 'tenant.cpanel.save' => 'Mengatur cPanel', 'tenant.brand.save' => 'Mengatur merek platform',
        'tenant.notice.save' => 'Mengatur pemberitahuan tenant', 'banner-tenant.*' => 'Mengatur iklan tenant', 'monetisasi.*' => 'Mengatur Google AdSense', 'pesanan-banner.simpan' => 'Mengatur sewa ruang iklan', 'pesanan-banner.putuskan' => 'Memutuskan pesanan iklan',
        'api-akses.*' => 'Mengatur akses API', 'konten.*' => 'Memeriksa konten', 'blocked-ip.store' => 'Memblokir alamat IP', 'blocked-ip.tindak' => 'Mengatur blokir alamat IP', 'comments.balas' => 'Membalas komentar',
        'comments.tindak' => 'Mengatur komentar', 'comments.tempat' => 'Mengatur letak komentar', 'media-manager.edit-image' => 'Mengedit gambar', '*.reorder' => 'Mengatur urutan', '*.sync_dummy' => 'Mengisi data contoh',
        '*.delete_all' => 'Menghapus semua data', '*.restore_all' => 'Mengembalikan semua data', 'post.form.submit' => 'Kiriman formulir pengunjung', 'layar.*' => 'Mengatur layar informasi', 'admin.layar.*' => 'Mengatur layar informasi',
        'e-office.*' => 'Mengatur E-Office', 'admin.statistik*' => 'Mengatur statistik', 'demo.masuk' => 'Masuk ke akun demo',
    ];

    private const TINDAK = ['publish' => 'Menerbitkan', 'terbit' => 'Menerbitkan', 'draft' => 'Mengubah jadi draf', 'hapus' => 'Menghapus', 'delete' => 'Menghapus', 'destroy' => 'Menghapus', 'restore' => 'Mengembalikan', 'pulihkan' => 'Mengembalikan',
        'blokir' => 'Memblokir', 'buka' => 'Membuka', 'aktif' => 'Mengaktifkan', 'nonaktif' => 'Menonaktifkan'];

    private const NAMA_MODEL = ['Category' => 'Kategori', 'Tag' => 'Tag', 'User' => 'Pengguna', 'Role' => 'Hak akses', 'Option' => 'Pengaturan', 'Comment' => 'Komentar', 'PollingTopic' => 'Polling', 'PollingOption' => 'Pilihan polling',
        'PollingResponse' => 'Jawaban polling', 'Tenant' => 'Tenant', 'Theme' => 'Template', 'BlockedIp' => 'Alamat IP', 'File' => 'Media', 'Product' => 'Produk', 'Order' => 'Pesanan'];

    /** Tidak dihitung sebagai perubahan oleh pengguna. */
    private const ABAIKAN = ['Notification', 'OneTimeToken', 'Email', 'PersonalAccessToken'];

    private const KOLOM_SISTEM = ['updated_at', 'created_at', 'visited', 'last_login_at', 'last_login_ip', 'active_session', 'remember_token', 'file_hits', 'user_id', 'tenant_id'];

    private const KOLOM = ['title' => 'judul', 'content' => 'isi', 'slug' => 'alamat', 'url' => 'alamat', 'media' => 'gambar', 'category_id' => 'kategori', 'data_field' => 'isian tambahan', 'data_loop' => 'isian berulang', 'description' => 'deskripsi',
        'keyword' => 'kata kunci', 'name' => 'nama', 'level' => 'peran', 'pinned' => 'disematkan', 'value' => 'nilai', 'sort' => 'urutan', 'parent_id' => 'induk', 'deleted_at' => 'dihapus', 'domain' => 'domain', 'theme' => 'template'];

    /** Nilai pendek yang aman ditulis lengkap dari dan menjadi. */
    private const TULIS_NILAI = ['status', 'level', 'pinned', 'domain', 'theme', 'active'];

    private static bool $merekam = false;

    /** Kolom akun yang berubah dan akunnya, untuk AccountTrail. */
    private static array $kolomAkun = [];

    private static ?Model $akun = null;

    /** @var array<string,array{aksi:string,model:Model,jumlah:int,data:array<int,string>,ubah:array<int,string>}> */
    private static array $tersentuh = [];

    private static ?int $dipasangDi = null;

    public static function mulai(Request $request): void
    {
        self::$tersentuh = self::$kolomAkun = [];
        self::$akun = null;
        self::$merekam = !$request->isMethodSafe();
        if (self::$merekam && self::$dipasangDi !== spl_object_id(app('events'))) {
            self::$dipasangDi = spl_object_id(app('events'));
            foreach (['created', 'updated', 'deleted', 'restored'] as $aksi) {
                Event::listen("eloquent.{$aksi}: *", fn (string $nama, array $isi) => ($isi[0] ?? null) instanceof Model ? self::rekam($aksi, $isi[0]) : null);
            }
        }
    }

    private static function rekam(string $aksi, Model $m): void
    {
        if (!self::$merekam || in_array(class_basename($m), self::ABAIKAN, true)) {
            return;
        }
        if ($m instanceof User) {
            $kolom = $aksi === 'updated' ? array_intersect(array_keys($m->getChanges()), array_keys(AccountTrail::KOLOM)) : [];
            self::$akun = $kolom || !self::$kolomAkun ? $m : self::$akun;
            self::$kolomAkun = [...self::$kolomAkun, ...$kolom];
        }
        $ubah = [];
        if ($aksi === 'updated') {
            foreach (array_diff_key($m->getChanges(), array_flip(self::KOLOM_SISTEM)) as $k => $baru) {
                $lama = $m->getRawOriginal($k);
                $aman = in_array($k, self::TULIS_NILAI, true) && is_scalar($baru) && (is_scalar($lama) || $lama === null);
                $ubah[] = (self::KOLOM[$k] ?? str_replace('_', ' ', $k)) . ($aman ? ' (' . Str::limit((string) ($lama ?? 'kosong'), 40) . ' menjadi ' . Str::limit((string) $baru, 40) . ')' : '');
            }
            if (!$ubah) {
                return;
            }
        }
        $kunci = $aksi . '|' . self::sebut($m);
        $r = self::$tersentuh[$kunci] ?? ['aksi' => $aksi, 'model' => $m, 'jumlah' => 0, 'data' => [], 'ubah' => []];
        $id = self::judul($m);
        // Satu data yang disimpan beberapa kali dalam satu aksi dihitung sekali
        if (!in_array($id, $r['data'], true)) {
            $r['jumlah']++;
            count($r['data']) < 10 && $r['data'][] = $id;
        }
        $r['ubah'] = array_slice(array_values(array_unique([...$r['ubah'], ...$ubah])), 0, 25);
        self::$tersentuh[$kunci] = $r;
    }

    private static function sebut(Model $m): string
    {
        if ($m instanceof Post) {
            return get_module($m->type)?->title ?? Str::headline((string) $m->type);
        }

        return self::NAMA_MODEL[class_basename($m)] ?? Str::headline(class_basename($m));
    }

    private static function judul(Model $m): string
    {
        $nomor = 'nomor ' . $m->getKey();
        // Judul kiriman pengunjung biasanya nama orang
        if (!auth()->hasUser()) {
            return $nomor;
        }
        foreach (['title', 'judul', 'name', 'nama', 'file_name', 'ip', 'domain'] as $k) {
            $nilai = $m->getAttributes()[$k] ?? null;
            if (is_string($nilai) && trim($nilai) !== '') {
                return '"' . Str::limit(trim(strip_tags($nilai)), 80) . '" (' . $nomor . ')';
            }
        }

        return $nomor;
    }

    public static function catat(Request $request, $user, Response $balasan): void
    {
        self::$merekam = false;
        $tersentuh = self::$tersentuh;
        self::$tersentuh = [];
        $rute = (string) Route::currentRouteName();
        $get = $request->isMethodSafe();
        if ($get ? !isset(self::GET[$rute]) : ($request->has(['draw', 'columns']) || Route::is(...self::LEWATI) || $request->is(admin_path()))) {
            return;
        }
        // Draf pratinjau editor template terkirim setiap kali berhenti mengetik
        if ($rute === 'appearance.editor' && $request->input('type') === 'preview') {
            return;
        }
        [$gagal, $jawaban, $salah] = self::hasil($request, $balasan);
        if ($rute === 'backup.unggah' && !$gagal && (int) $request->input('posisi') + (int) $request->file('potongan')?->getSize() < (int) $request->input('ukuran')) {
            return;
        }
        $utama = array_filter($tersentuh, fn ($r) => class_basename($r['model']) !== 'File');
        // Berkas yang diunggah dan dihapus sudah dicatat oleh pengelola media
        if ($tersentuh && !$utama && !$gagal && !in_array($rute, ['media-manager.edit-image'], true)) {
            return;
        }
        $pertama = reset($utama) ?: null;
        // Draf yang tersimpan sendiri selagi mengetik; penandanya tidak berlaku untuk tulisan yang sudah terbit
        if (!$gagal && $request->hasHeader('X-Simpan-Otomatis') && (!$pertama || ($pertama['model'] instanceof Post && $pertama['model']->status === 'draft'))) {
            return;
        }
        $jejak = AccountTrail::kenali($request, $rute, self::$kolomAkun, self::$akun);
        $kalimat = ($jejak ? AccountTrail::kalimat($jejak['perihal']) : self::kalimat($request, $rute, $pertama, (bool) $user)) . ($gagal ? ' gagal' : '');
        $ip = get_client_ip();
        $lain = array_map(fn ($r) => ['created' => 'menambah', 'updated' => 'mengubah', 'deleted' => 'menghapus', 'restored' => 'mengembalikan'][$r['aksi']] . ' ' . $r['jumlah'] . ' ' . self::sebut($r['model']), array_slice($utama, 1, 6));

        Log::channel('daily')->{$gagal || $request->isMethod('DELETE') || ($pertama['aksi'] ?? '') === 'deleted' ? 'warning' : 'info'}($kalimat, array_filter([
            'jenis' => $jejak ? 'akun' : 'aktivitas',
            'perihal' => $jejak['perihal'] ?? null,
            'tenant_id' => $jejak['tenant'] ?? null,
            'akun' => $jejak['akun'] ?? null,
            'gps' => $jejak ? AccountTrail::gps($request, !Route::is('tenant.*', 'user.status', 'user.destroy')) : null,
            'data' => $jejak && !$pertama && !$user ? ($jejak['akun'] ? 'Akun ' . $jejak['akun']['username'] : 'Akun yang diminta tidak ditemukan') : ($pertama ? implode(', ', $pertama['data']) . ($pertama['jumlah'] > 10 ? ', dan ' . ($pertama['jumlah'] - 10) . ' lagi' : '') : self::dariAlamat($request)),
            'berubah' => $pertama['ubah'] ?? null,
            'juga' => $lain ? implode(', ', $lain) : null,
            'jawaban' => $jawaban,
            'isian_salah' => $salah,
            'kolom' => $pertama && !$gagal ? null : LogSensor::kolom($request->all()),
            'user' => $user ? ['id' => $user->getAuthIdentifier(), 'name' => $user->name, 'peran' => $user->level] : null,
            'ip' => $ip,
            'url' => $request->path(),
            'method' => $request->method(),
            'hasil' => $balasan->getStatusCode(),
        ]));
        if ($jejak) {
            AccountTrail::awasi($jejak, (string) $ip, $gagal);
        }
    }

    private static function kalimat(Request $request, string $rute, ?array $data, bool $dikenal): string
    {
        if (isset(self::GET[$rute])) {
            return self::GET[$rute];
        }
        foreach (self::KALIMAT as $pola => $kalimat) {
            if (Str::is($pola, $rute)) {
                return $kalimat;
            }
        }
        $aksi = $request->input('aksi') ?? $request->input('action');
        $kerja = is_string($aksi) ? (self::TINDAK[strtolower($aksi)] ?? null) : null;
        if ($data) {
            $kerja = $data['aksi'] === 'updated' && $kerja ? $kerja : ['created' => 'Menambah', 'updated' => 'Mengubah', 'deleted' => 'Menghapus', 'restored' => 'Mengembalikan'][$data['aksi']];

            return ($dikenal ? $kerja : 'Pengunjung ' . lcfirst($kerja)) . ' ' . ($data['jumlah'] > 1 ? $data['jumlah'] . ' ' : '') . self::sebut($data['model']);
        }
        if (!$dikenal) {
            return 'Kiriman dari pengunjung';
        }
        $kerja ??= match (true) {
            $request->isMethod('DELETE'), Str::is(['*.destroy', '*.destroyer', '*.delete*', '*.hapus'], $rute) => 'Menghapus',
            $request->isMethod('PUT'), $request->isMethod('PATCH'), Str::is(['*.update*', '*.perbarui'], $rute) => 'Mengubah',
            Str::is(['*.restore*'], $rute) => 'Mengembalikan',
            Str::is(['*.store*', '*.tambah'], $rute) => 'Menambah',
            default => 'Mengirim',
        };
        $awal = Str::before($rute, '.');
        $modul = $awal === '' ? null : get_module($awal);

        return $kerja . ' ' . ($modul ? (str_contains($rute, '.category.') ? 'Kategori ' : '') . $modul->title : (self::NAMA_MODEL[['polling' => 'PollingTopic', 'comments' => 'Comment'][$awal] ?? Str::studly($awal)] ?? 'data'));
    }

    /** Data yang dituju menurut alamatnya, bila tidak ada model yang tersimpan. */
    private static function dariAlamat(Request $request): ?string
    {
        $hasil = [];
        foreach ($request->route()?->parameters() ?? [] as $nama => $nilai) {
            if ($nilai instanceof Model) {
                $hasil[] = self::sebut($nilai) . ' ' . self::judul($nilai);
            } elseif (is_scalar($nilai) && !LogSensor::rahasia((string) $nama) && $nama !== 'path') {
                $hasil[] = (is_numeric($nilai) ? 'nomor ' : '') . Str::limit((string) $nilai, 80);
            }
        }

        return $hasil ? implode(', ', $hasil) : null;
    }

    /** @return array{0:bool,1:?string,2:?array} gagal, jawaban ke pengguna, isian yang salah */
    private static function hasil(Request $request, Response $balasan): array
    {
        $gagal = $balasan->getStatusCode() >= 400;
        $jawaban = $salah = null;
        if ($balasan instanceof JsonResponse) {
            $isi = $balasan->getData(true);
            if (is_array($isi)) {
                $gagal = $gagal || ($isi['status'] ?? null) === 'error' || ($isi['success'] ?? null) === false;
                $jawaban = $isi['message'] ?? $isi['msg'] ?? null;
                $salah = is_array($isi['errors'] ?? null) ? array_keys($isi['errors']) : null;
            }
        } elseif ($balasan->isRedirection() && $request->hasSession()) {
            $sesi = $request->session();
            $baru = (array) $sesi->get('_flash.new', []);
            foreach (['error', 'danger', 'success', 'info', 'warning'] as $k) {
                if (in_array($k, $baru, true) && is_string($sesi->get($k))) {
                    $jawaban = $sesi->get($k);
                    $gagal = $gagal || in_array($k, ['error', 'danger'], true);
                    break;
                }
            }
            if (in_array('errors', $baru, true) && ($e = $sesi->get('errors'))) {
                $e = $e instanceof \Illuminate\Support\ViewErrorBag ? $e->getBag('default') : $e;
                $gagal = true;
                $salah = $e instanceof \Illuminate\Contracts\Support\MessageBag ? $e->keys() : null;
            }
        }

        return [$gagal, is_string($jawaban) ? Str::limit(trim(strip_tags($jawaban)), 200) : null, $salah ? array_slice(array_map('strval', $salah), 0, 20) : null];
    }
}
