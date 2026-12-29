<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Models\PollingOption;
use Leazycms\Web\Models\PollingResponse;
use Leazycms\Web\Models\PollingTopic;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\PollingPlacement;

class PollingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function ($request, $next) {
                admin_only();

                return $next($request);
            },
        ];
    }

    public function index(Request $request)
    {
        $semuaWebsite = config('modules.multisite_enabled') && is_main_domain();
        $teks = fn($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $saring = [
            'cari' => mb_substr($teks('cari'), 0, 100),
            'website' => $semuaWebsite && ctype_digit($teks('website')) ? $teks('website') : '',
            'status' => in_array($teks('status'), ['publish', 'draft'], true) ? $teks('status') : '',
        ];
        $dasar = PollingTopic::query()
            ->when($saring['website'] !== '', fn($q) => $q->where('polling_topics.tenant_id', $saring['website']))
            ->when($saring['cari'] !== '', function ($q) use ($saring) {
                $pola = '%' . addcslashes($saring['cari'], '%_\\') . '%';
                $q->where(fn($q) => $q->where('title', 'like', $pola)->orWhere('keyword', 'like', $pola));
            });
        $jumlah = (clone $dasar)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $polling = (clone $dasar)
            ->when($saring['status'] !== '', fn($q) => $q->where('status', $saring['status']))
            ->denganHasil()->when($semuaWebsite, fn($q) => $q->with('tenant:id,domain'))
            ->latest('id')->paginate(12)->withQueryString();

        $bawaan = array_keys(config('modules.default_polling_topic', []));

        return view('cms::backend.polling.index', [
            'polling' => $polling,
            'jumlah' => $jumlah,
            'saring' => $saring,
            'website' => $semuaWebsite ? Tenant::orderBy('domain')->pluck('domain', 'id') : null,
            'bawaan' => count(array_filter($bawaan, fn($k) => !PollingTopic::kunciDipakai($k))),
        ]);
    }

    public function generateDefault(Request $request)
    {
        $defaults = config('modules.default_polling_topic', []);
        if (empty($defaults)) {
            return back()->with('error', 'Tidak ada konfigurasi default polling.');
        }

        foreach ($defaults as $keyword => $data) {
            if (!PollingTopic::kunciDipakai($keyword)) {
                $topic = PollingTopic::create([
                    'keyword' => $keyword,
                    'title' => $data['title'] ?? ucwords(str_replace('_', ' ', $keyword)),
                    'description' => $data['description'] ?? '',
                    'status' => $data['status'] ?? 'publish',
                    'duration' => $data['duration'] ?? 1,
                ]);

                foreach ((array) ($data['option'] ?? []) as $opt) {
                    $topic->options()->create(['name' => $opt]);
                }
            }
        }

        return back()->with('success', 'Polling bawaan template sudah dibuat.');
    }

    public function create()
    {
        return view('cms::backend.polling.form', ['polling' => null, 'pilihan' => collect()]);
    }

    public function edit(PollingTopic $polling)
    {
        return view('cms::backend.polling.form', ['polling' => $polling, 'pilihan' => $polling->options()->withCount('responses')->get()]);
    }

    private function isian(Request $request, ?PollingTopic $polling = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'keyword' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/'],
            'duration' => 'required|integer|min:1|max:5256000',
            'status' => 'required|in:draft,publish',
            'tampil' => ['nullable', Rule::in([...array_keys(PollingPlacement::TEMPAT), 'template'])],
            'opsi' => 'nullable|array|max:30',
            'opsi.*.id' => 'nullable|integer',
            'opsi.*.nama' => 'nullable|string|max:255',
        ], [
            'title.required' => 'Tulis pertanyaannya dulu.',
            'keyword.regex' => 'Kata kunci hanya boleh huruf kecil, angka, strip, dan garis bawah.',
            'duration.*' => 'Isi jangka waktu minimal 1 menit.',
        ]);

        // Kata kunci sudah dipakai di template, jadi tidak berubah lagi setelah dibuat
        if ($polling) {
            unset($data['keyword']);

            return $data;
        }
        if (filled($data['keyword'] ?? null)) {
            if (PollingTopic::kunciDipakai($data['keyword'])) {
                throw ValidationException::withMessages(['keyword' => 'Kata kunci ini sudah dipakai. Coba yang lain.']);
            }

            return $data;
        }
        $dasar = Str::limit(Str::slug($data['title'], '_') ?: 'polling', 40, '');
        for ($data['keyword'] = $dasar, $i = 2; PollingTopic::kunciDipakai($data['keyword']); $i++) {
            $data['keyword'] = "{$dasar}_{$i}";
        }

        return $data;
    }

    /** Pilihan jawaban dikirim sekaligus; yang tidak ada lagi di formulir ikut dihapus bersama suaranya. */
    private function simpan(Request $request, array $data, ?PollingTopic $polling = null): PollingTopic
    {
        // Hasil validasi bisa berubah urutan, jadi urutannya diambil dari formulir
        $urutan = array_flip(array_keys((array) $request->input('opsi', [])));
        $opsi = collect($data['opsi'] ?? [])->sortBy(fn($o, $k) => $urutan[$k] ?? PHP_INT_MAX)->map(fn($o, $k) => ['kunci' => $k, 'id' => (int) ($o['id'] ?? 0), 'nama' => trim(strip_tags((string) ($o['nama'] ?? '')))])->where('nama', '!==', '');
        $kelola = $request->has('opsi_ada');
        if ($kelola && $data['status'] === 'publish' && $opsi->count() < 2) {
            throw ValidationException::withMessages(['opsi_ada' => 'Isi minimal 2 pilihan jawaban supaya polling bisa ditampilkan.']);
        }
        if ($opsi->pluck('nama')->map(fn($n) => mb_strtolower($n))->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['opsi_ada' => 'Ada pilihan jawaban yang sama. Setiap pilihan harus berbeda.']);
        }
        $tampil = $data['tampil'] ?? null;
        unset($data['opsi'], $data['tampil']);

        $polling = DB::transaction(function () use ($request, $data, $polling, $opsi, $kelola) {
            $polling ? $polling->update($data) : $polling = PollingTopic::create($data);
            if (!$kelola) {
                return $polling;
            }
            $lama = $polling->options()->get()->keyBy('id');
            $this->buangPilihan($lama->except($opsi->pluck('id')->all()));
            foreach ($opsi->values() as $urut => $o) {
                $baris = $lama->get($o['id']) ?? $polling->options()->make();
                $baris->fill(['name' => $o['nama'], 'sort' => $urut + 1])->save();
                $this->gambar($request, $baris, "opsi.{$o['kunci']}.gambar");
            }

            return $polling;
        });
        if ($tampil) {
            PollingPlacement::simpan($polling, $tampil);
        }

        return $polling;
    }

    private function gambar(Request $request, PollingOption $baris, string $isian): void
    {
        if ($request->hasFile($isian)) {
            $baris->update(['image' => $baris->addFile([
                'file' => $request->file($isian),
                'purpose' => 'image_polling_' . $baris->id,
                'mime_type' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            ])]);
        } elseif ($request->has($isian) && !is_array($request->input($isian))) {
            $baris->update(['image' => strip_tags((string) $request->input($isian)) ?: null]);
        }
    }

    private function buangPilihan($pilihan): void
    {
        PollingResponse::whereIn('polling_option_id', $pilihan->pluck('id'))->delete();
        PollingOption::whereIn('id', $pilihan->pluck('id'))->delete();
    }

    private function hapus(PollingTopic $polling): void
    {
        DB::transaction(function () use ($polling) {
            $this->buangPilihan($polling->options()->get());
            $polling->delete();
        });
        PollingPlacement::simpan($polling, null);
    }

    public function store(Request $request)
    {
        $polling = $this->simpan($request, $this->isian($request));

        return $request->wantsJson()
            ? response()->json(['message' => 'Polling dibuat.', 'tujuan' => route('polling.edit', $polling->id)])
            : to_route('polling')->with('success', 'Polling berhasil dibuat');
    }

    public function update(Request $request, PollingTopic $polling)
    {
        $this->simpan($request, $this->isian($request, $polling), $polling);

        return $request->wantsJson()
            ? response()->json(['message' => 'Polling disimpan.', 'muat' => true])
            : to_route('polling')->with('success', 'Polling diperbaharui');
    }

    public function tindak(Request $request)
    {
        $isi = $request->validate(['aksi' => ['required', Rule::in(['publish', 'draft', 'hapus', 'nol'])], 'ids' => 'required|array|max:100', 'ids.*' => 'integer']);
        $daftar = PollingTopic::with('options')->whereIn('id', $isi['ids'])->get();
        abort_if($daftar->isEmpty(), 404, 'Polling tidak ditemukan. Mungkin sudah dihapus.');
        if ($isi['aksi'] === 'publish') {
            $kurang = $daftar->first(fn($p) => $p->options->count() < 2);
            abort_if((bool) $kurang, 422, 'Polling "' . Str::limit((string) $kurang?->title, 50) . '" belum punya 2 pilihan jawaban, jadi belum bisa ditampilkan.');
        }
        $daftar->each(fn($p) => match ($isi['aksi']) {
            'hapus' => $this->hapus($p),
            'nol' => PollingResponse::whereIn('polling_option_id', $p->options->pluck('id'))->delete(),
            default => $p->update(['status' => $isi['aksi']]),
        });

        return response()->json(['message' => ['publish' => 'Polling ditampilkan.', 'draft' => 'Polling disembunyikan.', 'hapus' => 'Polling dihapus.', 'nol' => 'Suara dikosongkan.'][$isi['aksi']]]);
    }

    public function destroy(PollingTopic $polling)
    {
        $this->hapus($polling);

        return response()->json(['message' => 'Polling dihapus.']);
    }
}
