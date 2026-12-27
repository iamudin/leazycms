<?php

namespace Leazycms\Web\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Ringkasan statistik pengunjung untuk dashboard: satu rentang waktu, dibandingkan dengan rentang sebelumnya. */
class VisitorReport
{
    private const BARIS = 10;
    /** Rincian yang dihitung lebih lama dari ini (detik) disimpan; website kecil selalu dihitung langsung. */
    public static float $batasLambat = 0.4;
    /** Umur simpanan (detik) sebelum dihitung ulang di belakang layar. */
    private const SEGAR = 600;

    private CarbonImmutable $mulai;
    private CarbonImmutable $akhir;
    private CarbonImmutable $dulu;
    private CarbonImmutable $duluAkhir;
    private string $periode;
    private string $judul;
    private string $pembanding;
    private bool $bulanan = false;
    private ?int $tenant;
    private string $domain;
    /** Hari pertama yang tercatat; sebelum itu tidak ada data, bukan nol kunjungan. */
    private ?CarbonImmutable $tercatat;
    /** @var array<int,string> */
    private array $semuaDomain;

    public function __construct(Request $request)
    {
        // Website utama melihat semua website, tenant hanya miliknya
        $this->tenant = config('modules.multisite_enabled') && !is_main_domain() && app()->has('tenant') ? (int) tenant()->id : null;
        $this->semuaDomain = $this->harian()->distinct()->orderBy('domain')->pluck('domain')->all();
        $domain = $request->input('domain');
        $this->domain = is_string($domain) && in_array($domain, $this->semuaDomain, true) ? $domain : '';
        $this->tercatat = $this->pertama();
        $periode = $request->input('periode');
        $this->aturPeriode(is_string($periode) ? $periode : '');
    }

    private function aturPeriode(string $periode): void
    {
        $kini = CarbonImmutable::today();
        $this->akhir = $kini;
        if (preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $periode)) {
            $this->mulai = CarbonImmutable::parse("{$periode}-01");
            $this->akhir = $this->mulai->endOfMonth()->startOfDay()->min($kini)->max($this->mulai);
            $this->dulu = $this->mulai->subMonthNoOverflow();
            // Bulan yang sedang berjalan dibandingkan dengan jumlah hari yang sama
            $this->duluAkhir = $this->akhir->isSameDay($this->mulai->endOfMonth()) ? $this->mulai->subDay() : $this->dulu->addDays((int) $this->mulai->diffInDays($this->akhir))->min($this->mulai->subDay());
            $this->judul = $this->mulai->locale('id')->translatedFormat('F Y');
            $this->pembanding = 'bulan sebelumnya';
        } elseif (preg_match('/^20\d\d$/', $periode)) {
            $this->mulai = CarbonImmutable::parse("{$periode}-01-01");
            $this->akhir = $this->mulai->endOfYear()->startOfDay()->min($kini)->max($this->mulai);
            $this->dulu = $this->mulai->subYear();
            $this->duluAkhir = $this->akhir->subYearNoOverflow();
            $this->judul = "Tahun {$periode}";
            $this->pembanding = 'tahun sebelumnya';
            $this->bulanan = true;
        } else {
            $hari = in_array($periode, ['7', '90'], true) ? (int) $periode : 30;
            $periode = (string) $hari;
            $this->mulai = $kini->subDays($hari - 1);
            $this->dulu = $this->mulai->subDays($hari);
            $this->duluAkhir = $this->mulai->subDay();
            $this->judul = "{$hari} hari terakhir";
            $this->pembanding = "{$hari} hari sebelumnya";
        }
        $this->periode = $periode;
    }

    private function harian(): Builder
    {
        return DB::table('analytics_daily')->when($this->tenant, fn ($q) => $q->where('tenant_id', $this->tenant));
    }

    /** @return array<int,string> */
    private function cakupan(): array
    {
        return $this->domain !== '' ? [$this->domain] : $this->semuaDomain;
    }

    /** Tanggal paling awal. Baris pertama tiap domain diambil langsung dari indeks; MIN() menelusuri seluruh riwayat. */
    private function pertama(?string $jenis = null): ?CarbonImmutable
    {
        $awal = collect($this->cakupan())->map(fn ($d) => $this->harian()->where('domain', $d)
            ->when($jenis, fn ($q) => $q->where('type', $jenis))->orderBy('date')->value('date'))->filter()->min();

        return $awal ? CarbonImmutable::parse($awal)->startOfDay() : null;
    }

    private function saring(?CarbonImmutable $dari = null, ?CarbonImmutable $sampai = null): Builder
    {
        // Domain selalu disebut, karena indeksnya berawal dari domain; tanpa itu seluruh riwayat ikut dibaca
        return $this->harian()->whereIn('domain', $this->cakupan())
            ->whereBetween('date', [($dari ?? $this->mulai)->toDateString(), ($sampai ?? $this->akhir)->toDateString()]);
    }

    private function jumlah(Builder $kueri): Collection
    {
        return $kueri->whereIn('type', ['page_view', 'unique_total', '404'])->selectRaw('type, SUM(count) as n')->groupBy('type')->pluck('n', 'type')->map(fn ($n) => (int) $n);
    }

    private function teratas(string $jenis, bool $perDomain = false, int $batas = self::BARIS): Collection
    {
        $kolom = $perDomain ? ['key', 'domain'] : ['key'];

        return $this->saring()->where('type', $jenis)->select($kolom)->selectRaw('SUM(count) as total')->groupBy($kolom)->orderByDesc('total')->orderBy('key')->limit($batas)->get()
            ->map(fn ($r) => (object) ['nama' => (string) $r->key, 'domain' => $r->domain ?? null, 'total' => (int) $r->total]);
    }

    public function data(): array
    {
        $hari = CarbonImmutable::today();
        $duaHari = $this->saring($hari->subDay(), $hari)->where('type', 'unique_total')->selectRaw('date, SUM(count) as n')->groupBy('date')->get()->mapWithKeys(fn ($r) => [substr((string) $r->date, 0, 10) => (int) $r->n]);

        return [
            'periode' => $this->periode,
            'judul' => $this->judul,
            'pembanding' => $this->pembanding,
            'rentang' => $this->mulai->locale('id')->translatedFormat('j M Y') . ' – ' . $this->akhir->locale('id')->translatedFormat('j M Y'),
            'pilihanBulan' => $this->pilihanBulan(),
            'domain' => $this->domain,
            'domains' => $this->semuaDomain,
            'perDomain' => $this->perDomain(),
            'hariIni' => $duaHari->get($hari->toDateString(), 0),
            'kemarin' => $duaHari->get($hari->subDay()->toDateString(), 0),
            'bulanan' => $this->bulanan,
        ] + $this->rincianTersimpan() + $this->online();
    }

    private function perDomain(): bool
    {
        return $this->domain === '' && count($this->semuaDomain) > 1;
    }

    /** Simpanan yang sudah lama tetap langsung ditampilkan, lalu diperbarui setelah halaman terkirim. */
    private function rincianTersimpan(): array
    {
        $kunci = 'statistik_rincian_' . md5(json_encode([config('database.default'), $this->tenant, $this->domain, $this->periode, CarbonImmutable::today()->toDateString()]));
        $simpanan = Cache::get($kunci);
        // Disimpan sebagai teks, karena cache bisa diatur menolak objek
        $isi = is_string($simpanan) ? @unserialize($simpanan, ['allowed_classes' => [Collection::class, \stdClass::class]]) : null;
        if (!is_array($isi) || !isset($isi['pada'], $isi['rincian'])) {
            return $this->hitung($kunci) + ['dihitung' => null];
        }
        // Rentang yang sudah lewat tidak berubah lagi
        if ($this->akhir->isToday() && now()->timestamp - $isi['pada'] > self::SEGAR && Cache::add($kunci . '_antre', 1, 120)) {
            app()->terminating(fn () => rescue(fn () => $this->hitung($kunci)));
        }

        return $isi['rincian'] + ['dihitung' => CarbonImmutable::createFromTimestamp($isi['pada'], config('app.timezone'))];
    }

    private function hitung(string $kunci): array
    {
        $pada = now()->timestamp;
        $mulai = microtime(true);
        $rincian = $this->rincian();
        if (microtime(true) - $mulai >= self::$batasLambat) {
            Cache::put($kunci, serialize(['pada' => $pada, 'rincian' => $rincian]), now()->endOfDay());
        } else {
            Cache::forget($kunci);
        }

        return $rincian;
    }

    private function rincian(): array
    {
        $kini = $this->jumlah($this->saring());
        $lalu = $this->jumlah($this->saring($this->dulu, $this->duluAkhir));
        $perDomain = $this->perDomain();
        $tayang = $kini->get('page_view', 0);
        $orang = $kini->get('unique_total', 0);

        return [
            'tayang' => $tayang,
            'orang' => $orang,
            'ubahTayang' => $this->ubah($tayang, $lalu->get('page_view', 0)),
            'ubahOrang' => $this->ubah($orang, $lalu->get('unique_total', 0)),
            'perOrang' => $orang ? $tayang / $orang : 0,
            'deret' => $this->deret(),
            'perangkat' => $this->teratas('device'),
            'negara' => $this->teratas('country', false, 6),
            'sistem' => $this->teratas('os', false, 20),
            'browser' => $this->teratas('browser', false, 20),
            'browserSejak' => $this->sejak('browser'),
            'sistemSejak' => $this->sejak('os'),
            'bot' => $this->teratas('bot')->pluck('total', 'nama'),
            'botSejak' => $this->sejak('bot'),
            'halaman' => $this->judulHalaman($this->teratas('page_view', $perDomain), $perDomain),
            'sumber' => $this->sumber(),
            'kata' => $this->teratas('search'),
            'hilang' => $this->teratas('404', $perDomain),
            'jumlahHilang' => $kini->get('404', 0),
            'website' => $perDomain ? $this->website() : collect(),
        ];
    }

    /** Perubahan dalam persen; kosong bila periode sebelumnya belum tercatat penuh. */
    private function ubah(int $kini, int $lalu): ?int
    {
        return $lalu && $this->tercatat <= $this->dulu ? (int) round(($kini - $lalu) / $lalu * 100) : null;
    }

    /** Tiap hari (atau bulan) dalam rentang, termasuk yang tidak ada kunjungannya. */
    private function deret(): array
    {
        $isi = [];
        foreach ($this->saring()->whereIn('type', ['page_view', 'unique_total'])->selectRaw('date, type, SUM(count) as n')->groupBy('date', 'type')->get() as $r) {
            $kunci = substr((string) $r->date, 0, $this->bulanan ? 7 : 10);
            $isi[$kunci][$r->type] = ($isi[$kunci][$r->type] ?? 0) + (int) $r->n;
        }
        $deret = [];
        $mulai = $this->bulanan && $this->tercatat > $this->mulai && $this->tercatat <= $this->akhir ? $this->tercatat->startOfMonth() : $this->mulai;
        for ($t = $mulai; $t <= $this->akhir; $t = $this->bulanan ? $t->addMonth() : $t->addDay()) {
            $r = $isi[$t->format($this->bulanan ? 'Y-m' : 'Y-m-d')] ?? [];
            $deret[] = [
                'label' => $t->locale('id')->translatedFormat($this->bulanan ? 'M' : 'j M'),
                'lengkap' => $t->locale('id')->translatedFormat($this->bulanan ? 'F Y' : 'l, j F Y'),
                'tayang' => $r['page_view'] ?? 0,
                'orang' => $r['unique_total'] ?? 0,
            ];
        }

        return $deret;
    }

    /** Alamat halaman diganti judul kontennya bila dikenali. */
    private function judulHalaman(Collection $halaman, bool $perDomain): Collection
    {
        $alamat = $halaman->pluck('nama')->map(fn ($u) => ltrim($u, '/'))->filter()->unique()->values()->all();
        $multi = config('modules.multisite_enabled');
        $pemilik = $multi ? DB::table('tenants')->pluck('id', 'domain') : collect();
        $judul = $alamat ? DB::table('posts')->whereIn('url', $alamat)->whereNull('deleted_at')->get(array_merge(['url', 'title'], $multi ? ['tenant_id'] : []))
            ->mapWithKeys(fn ($p) => [($p->tenant_id ?? '') . '|' . $p->url => trim(strip_tags((string) $p->title))]) : collect();

        return $halaman->each(function ($h) use ($judul, $pemilik, $multi, $perDomain) {
            $situs = $multi ? ($perDomain || $this->domain !== '' ? $pemilik->get($h->domain ?? $this->domain) : ($this->tenant ?? 1)) : '';
            $h->judul = $h->nama === '/' ? 'Beranda' : ($judul->get($situs . '|' . ltrim($h->nama, '/')) ?: null);
        });
    }

    /** Website asal pengunjung. Perpindahan antarhalaman di website sendiri bukan sumber kunjungan. */
    private function sumber(): Collection
    {
        $sendiri = collect($this->cakupan())->map(fn ($d) => preg_replace('/^www\./', '', $d))->unique();
        $kueri = $this->saring()->where('type', 'referrer');
        foreach ($sendiri->take(30) as $d) {
            foreach (["{$d}/", "{$d}:", "www.{$d}/"] as $awal) {
                $kueri->where('key', 'not like', "http://{$awal}%")->where('key', 'not like', "https://{$awal}%");
            }
        }

        return $kueri->select('key')->selectRaw('SUM(count) as total')->groupBy('key')->orderByDesc('total')->limit(2000)->get()
            ->groupBy(function ($r) {
                $host = parse_url(str_contains($r->key, '://') ? $r->key : "https://{$r->key}", PHP_URL_HOST) ?: $r->key;

                return preg_replace('/^(www|m|l|lm)\./', '', strtolower($host));
            })
            ->reject(fn ($r, $host) => $sendiri->contains($host))
            ->map(fn ($r, $host) => (object) ['nama' => (string) $host, 'total' => (int) $r->sum('total')])
            ->sortByDesc('total')->take(self::BARIS)->values();
    }

    private function website(): Collection
    {
        return $this->saring()->whereIn('type', ['page_view', 'unique_total'])->selectRaw('domain, type, SUM(count) as n')->groupBy('domain', 'type')->get()->groupBy('domain')
            ->map(fn ($r, $d) => (object) ['nama' => (string) $d, 'total' => (int) $r->where('type', 'page_view')->sum('n'), 'orang' => (int) $r->where('type', 'unique_total')->sum('n')])
            ->sortByDesc('total')->take(20)->values();
    }

    private function online(): array
    {
        // Batas atas perlu: catatan sebelum zona waktu diganti bisa bertanggal masa depan
        $kueri = DB::table('analytics_visitors')->whereBetween('last_seen_at', [now()->subMinutes(5), now()->addMinutes(5)])
            ->when($this->tenant, fn ($q) => $q->where('tenant_id', $this->tenant))
            ->when($this->domain !== '', fn ($q) => $q->where('domain', $this->domain));

        $rombongan = (clone $kueri)->where('device', 'bot')->select('domain', 'user_agent')->selectRaw('COUNT(*) as total, COUNT(DISTINCT ip) as ip, COUNT(DISTINCT current_page) as halaman, MAX(last_seen_at) as terakhir')
            ->groupBy('domain', 'user_agent')->orderByDesc('total')->limit(self::BARIS)->get();
        $kueri->where('device', '!=', 'bot');
        $agen = (clone $kueri)->select('user_agent')->selectRaw('COUNT(*) as total')->groupBy('user_agent')->get();
        $bagi = fn (callable $nama) => $agen->groupBy(fn ($r) => $nama($r->user_agent))
            ->map(fn ($r, $n) => (object) ['nama' => (string) $n, 'total' => (int) $r->sum('total')])->sortByDesc('total')->values();

        return [
            'jumlahOnline' => (int) $agen->sum('total'),
            'sistemOnline' => $bagi([DeviceDetector::class, 'os']),
            'browserOnline' => $bagi([DeviceDetector::class, 'browser']),
            'botOnline' => $rombongan,
            'online' => $kueri->select('domain', 'current_page', 'device', 'referrer', 'ip', 'last_seen_at', 'user_agent', 'country', 'region')->orderByDesc('last_seen_at')->limit(50)->get(),
        ];
    }

    /** Tanggal pertama jenis data ini dicatat, bila rentang yang dilihat dimulai sebelum itu. */
    private function sejak(string $jenis): ?string
    {
        $awal = $this->pertama($jenis);

        return $awal && $awal > $this->mulai && $awal > $this->tercatat ? $awal->locale('id')->translatedFormat('j M Y') : null;
    }

    /** Bulan dan tahun yang punya data, dari yang terbaru. */
    private function pilihanBulan(): array
    {
        if (!$this->tercatat) {
            return [];
        }
        $batas = CarbonImmutable::today()->startOfMonth();
        $awal = $this->tercatat->startOfMonth()->max($batas->subMonths(59));
        $pilihan = [];
        for ($t = $batas; $t >= $awal; $t = $t->subMonth()) {
            $pilihan[$t->format('Y')][$t->format('Y-m')] = $t->locale('id')->translatedFormat('F Y');
        }

        return $pilihan;
    }
}
