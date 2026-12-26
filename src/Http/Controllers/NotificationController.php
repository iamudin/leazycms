<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;

/** Riwayat pemberitahuan di panel admin. Setiap pengguna hanya melihat miliknya; admin juga melihat pemberitahuan umum. */
class NotificationController extends Controller implements HasMiddleware
{
    private const ICONS = [
        'success' => 'fa-check', 'warning' => 'fa-exclamation', 'danger' => 'fa-exclamation', 'error' => 'fa-exclamation',
        'info' => 'fa-info', 'default' => 'fa-bell-o',
    ];

    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $filter = [
            'status' => in_array($text('status'), ['baru', 'dibaca'], true) ? $text('status') : '',
            'jenis' => $text('jenis'),
            'cari' => Str::limit($text('cari'), 100, ''),
        ];

        $visible = fn () => Notification::visibleTo($request->user());
        $counts = ['' => $visible()->count(), 'baru' => $visible()->where('is_read', false)->count()];
        $counts['dibaca'] = $counts[''] - $counts['baru'];

        $items = $visible()
            ->when($filter['status'], fn ($q, $status) => $q->where('is_read', $status === 'dibaca'))
            ->when($filter['jenis'] !== '', fn ($q) => $q->where('type', $filter['jenis']))
            ->when($filter['cari'] !== '', function ($q) use ($filter) {
                // "!" sebagai tanda lolos supaya % dan _ dicari apa adanya, di MySQL maupun SQLite
                $like = '%' . strtr($filter['cari'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $q->whereRaw("(title LIKE ? ESCAPE '!' OR message LIKE ? ESCAPE '!')", [$like, $like]);
            })
            ->latest()->orderByDesc('id')
            ->paginate(20)
            ->appends(array_filter($filter, fn ($value) => $value !== ''));

        // Halaman terakhir bisa kosong setelah isinya ditandai dibaca
        if ($items->isEmpty() && $items->currentPage() > 1) {
            return redirect($items->url($items->lastPage()));
        }

        $types = $visible()->distinct()->orderBy('type')->pluck('type')->mapWithKeys(fn ($type) => [$type => self::typeLabel($type)]);

        return view('cms::backend.notifications', compact('items', 'counts', 'filter', 'types'));
    }

    /** Tandai satu pemberitahuan sudah atau belum dibaca. */
    public function mark(Request $request, string $notification)
    {
        $read = $request->boolean('dibaca', true);
        Notification::visibleTo($request->user())->findOrFail($notification)->update(['is_read' => $read]);

        return $this->done($request, $read ? 'Ditandai sudah dibaca.' : 'Ditandai belum dibaca.');
    }

    public function markAll(Request $request)
    {
        $total = Notification::visibleTo($request->user())->where('is_read', false)->update(['is_read' => true]);

        return $this->done($request, $total ? "{$total} pemberitahuan ditandai sudah dibaca." : 'Semua pemberitahuan sudah dibaca.');
    }

    private function done(Request $request, string $message)
    {
        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }

    public static function typeLabel(string $type): string
    {
        $labels = ['info' => 'Informasi', 'success' => 'Berhasil', 'warning' => 'Peringatan', 'danger' => 'Penting', 'error' => 'Kesalahan', 'default' => 'Umum'];

        return $labels[$type] ?? (self::module($type)?->title ?: Str::headline($type));
    }

    public static function typeIcon(string $type): string
    {
        return self::ICONS[$type] ?? (self::module($type)?->icon ?: self::ICONS['default']);
    }

    private static function module(string $type): ?object
    {
        return collect(get_module())->firstWhere('name', $type);
    }
}
