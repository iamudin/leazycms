<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Leazycms\Web\Models\BlockedIp;
use Leazycms\Web\Models\User;
use Leazycms\Web\Services\BlocklistService;
use Leazycms\Web\Support\SearchBot;

/** Alamat IP yang ditolak di semua website. Hanya admin website utama. */
class BlockedIpController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    public function __construct(private BlocklistService $layanan)
    {
    }

    private function pastikanAdmin(Request $request): void
    {
        abort_if(!is_main_domain() || !$request->user()?->isAdmin(), 404);
    }

    public function index(Request $request)
    {
        $this->pastikanAdmin($request);
        $this->layanan->syncFromFile();

        $teks = fn($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $saring = [
            'cari' => mb_substr($teks('cari'), 0, 100),
            'status' => $teks('status') === 'riwayat' ? 'riwayat' : '',
        ];
        $dasar = BlockedIp::query()->when($saring['cari'] !== '', function ($q) use ($saring) {
            $pola = '%' . addcslashes($saring['cari'], '%_\\') . '%';
            $q->where(fn($q) => $q->where('ip', 'like', $pola)->orWhere('country', 'like', $pola)->orWhere('region', 'like', $pola)
                ->orWhere('reason', 'like', $pola)->orWhere('user_agent', 'like', $pola));
        });
        $riwayat = $saring['status'] === 'riwayat';
        $daftar = (clone $dasar)
            ->when($riwayat, fn($q) => $q->whereNotNull('unblocked_at')->latest('unblocked_at'), fn($q) => $q->whereNull('unblocked_at')->latest('blocked_at'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('cms::backend.security.blocked-ips.index', [
            'daftar' => $daftar,
            'saring' => $saring,
            'jumlah' => ['' => (clone $dasar)->whereNull('unblocked_at')->count(), 'riwayat' => (clone $dasar)->whereNotNull('unblocked_at')->count()],
            'pembuka' => $riwayat ? User::whereIn('id', $daftar->pluck('unblocked_by')->filter()->unique())->pluck('name', 'id') : collect(),
            'ipSaya' => get_client_ip(),
            'otomatis' => (string) get_option('filter_request_client', 'N') === 'Y',
        ]);
    }

    public function store(Request $request)
    {
        $this->pastikanAdmin($request);
        $isi = $request->validate(['ip' => 'required|ip', 'alasan' => 'nullable|string|max:300'], [
            'ip.required' => 'Tulis alamat IP yang akan diblokir.',
            'ip.ip' => 'Alamat IP belum benar. Contoh: 203.0.113.10',
            'alasan.max' => 'Alasan paling banyak 300 karakter.',
        ]);
        // IPv6 bisa ditulis dengan beberapa cara, jadi disamakan dulu
        $ip = inet_ntop(inet_pton($isi['ip']));
        $tolak = fn(string $pesan) => response()->json(['message' => $pesan, 'errors' => ['ip' => [$pesan]]], 422);
        if ($pesan = $this->larangan($ip)) {
            return $tolak($pesan);
        }
        if (in_array($ip, $this->layanan->getBlacklistIps(), true)) {
            return $tolak('Alamat IP ini sudah diblokir.');
        }
        $this->layanan->addIpToBlacklist($ip, trim((string) ($isi['alasan'] ?? '')) ?: 'Diblokir manual oleh ' . $request->user()->name);

        return response()->json(['message' => $ip . ' diblokir.']);
    }

    public function tindak(Request $request)
    {
        $this->pastikanAdmin($request);
        $isi = $request->validate(['aksi' => ['required', Rule::in(['buka', 'blokir'])], 'ids' => 'required|array|max:100', 'ids.*' => 'integer']);
        $daftar = BlockedIp::whereIn('id', $isi['ids'])->get();
        abort_if($daftar->isEmpty(), 404, 'Alamat IP tidak ditemukan.');

        if ($isi['aksi'] === 'buka') {
            $daftar->each(fn($b) => $this->layanan->removeIpFromBlacklist($b->ip, $request->user()->id));

            return response()->json(['message' => ($daftar->count() === 1 ? $daftar[0]->ip : $daftar->count() . ' alamat IP') . ' bisa membuka website lagi.']);
        }

        $boleh = $daftar->reject(fn($b) => $this->larangan($b->ip, (string) $b->user_agent));
        abort_if($boleh->isEmpty(), 422, $this->larangan($daftar[0]->ip, (string) $daftar[0]->user_agent) ?: '');
        $boleh->each(fn($b) => $this->layanan->addIpToBlacklist($b->ip, $b->reason, $b->user_agent));

        return response()->json(['message' => ($boleh->count() === 1 ? $boleh->first()->ip : $boleh->count() . ' alamat IP') . ' diblokir lagi.']);
    }

    /** Alamat yang bila diblokir akan mengunci admin sendiri atau server. */
    private function larangan(string $ip, ?string $agen = null): ?string
    {
        if ($ip === get_client_ip()) {
            return 'Ini alamat IP Anda sendiri. Bila diblokir, Anda tidak bisa masuk lagi.';
        }
        if (in_array($ip, array_filter(['127.0.0.1', '::1', request()->server('SERVER_ADDR')]), true) || str_starts_with($ip, '127.')) {
            return 'Ini alamat server sendiri, jadi tidak bisa diblokir.';
        }
        // Pada tindakan massal hanya yang mengaku crawler yang ditanyakan ke DNS, supaya tidak lama
        if (($agen === null || SearchBot::status($ip, $agen)) && ($mesin = SearchBot::mesin($ip))) {
            return "Ini crawler {$mesin} asli. Bila diblokir, website bisa hilang dari hasil pencarian {$mesin}.";
        }

        return null;
    }
}
