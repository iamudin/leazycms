<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Support\PanelModules;

/** Pencarian konten dari kotak cari di header panel. Menu dicari di browser. */
class PanelSearchController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    public function __invoke(Request $request)
    {
        $cari = $request->query('q');
        $cari = is_string($cari) ? mb_substr(trim($cari), 0, 80) : '';
        if (mb_strlen($cari) < 2) {
            return response()->json(['konten' => []]);
        }

        $user = $request->user();
        $modul = PanelModules::untuk($user)
            ->filter(fn ($m) => Route::has($m->name . '.edit') && PanelModules::berhak($user, $m->name, 'update'))
            ->keyBy('name');
        // Di luar modul yang dikelolanya penuh, pengguna hanya menemukan konten miliknya sendiri
        [$semua, $sendiri] = $modul->keys()->partition(fn ($n) => PanelModules::berhak($user, $n, 'admin'));
        $pusat = config('modules.multisite_enabled') && is_main_domain();

        $konten = Post::query()
            ->select(array_merge(['id', 'type', 'title', 'status', 'updated_at'], $pusat ? ['tenant_id'] : []))
            ->when($pusat, fn ($q) => $q->with('tenant:id,domain'))
            ->where(fn ($q) => $q->whereIn('type', $semua->all())
                ->orWhere(fn ($q) => $q->whereIn('type', $sendiri->all())->where('user_id', $user->id)))
            ->whereRaw("title LIKE ? ESCAPE '!'", ['%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $cari) . '%'])
            ->latest('updated_at')->limit(8)->get()
            ->map(fn ($p) => [
                'judul' => trim(strip_tags((string) $p->title)) ?: 'Tanpa judul',
                'ket' => implode(' · ', array_filter([$modul[$p->type]->title, $p->status === 'draft' ? 'Draf' : null, $pusat ? $p->tenant?->domain : null])),
                'ikon' => $modul[$p->type]->icon,
                'url' => route($p->type . '.edit', $p->id),
            ]);

        return response()->json(['konten' => $konten]);
    }
}
