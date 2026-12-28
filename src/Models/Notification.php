<?php
namespace Leazycms\Web\Models;

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasUuids;
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'url',
        'is_read'
    ];
    protected static function booted(): void
    {
        static::created(fn (self $n) => \Leazycms\Web\Support\PanelPush::siarkan($n));
    }

    public function notificationable()
    {
        return $this->morphTo();
    }
    function user(){
        return $this->belongsTo(User::class);
    }

    public function scopeForCurrentTenant($query)
    {
        if (config('modules.multisite_enabled')) {
            $hosts = array_values(array_filter(array_unique([
                tenant()?->domain,
                request()->getHost(),
            ])));

            if (!empty($hosts)) {
                $query->where(function ($q) use ($hosts) {
                    foreach ($hosts as $host) {
                        $q->orWhere('url', 'like', "%//{$host}/%")
                          ->orWhere('url', 'like', "%//{$host}:%")
                          ->orWhere('url', 'like', "%//{$host}")
                          ->orWhere('url', 'like', "%//www.{$host}/%")
                          ->orWhere('url', 'like', "%//www.{$host}:%");
                    }
                });
            }
        }

        return $query;
    }

    /** Pemberitahuan yang boleh dilihat pengguna ini: miliknya sendiri, ditambah yang umum bila ia admin. */
    public function scopeVisibleTo($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->isAdmin()) {
                $q->orWhere(fn ($sub) => $sub->whereNull('user_id')->forCurrentTenant());
            }
        });
    }

    function get_unread_notifications()
    {
        return $this->visibleNotifications(false);
    }

    function get_read_notifications()
    {
        return $this->visibleNotifications(true);
    }

    private function visibleNotifications(bool $read)
    {
        $user = auth()->user();

        return $user ? self::visibleTo($user)->where('is_read', $read)->latest()->get() : collect();
    }

    /** Tujuannya halaman di panel ini, jadi bisa dibuka lewat navigasi SPA. Halaman di luar panel memakai layout lain. */
    public function opensInPanel(): bool
    {
        $url = parse_url((string) $this->url);
        $path = trim($url['path'] ?? '', '/') . '/';

        return isset($url['path']) && strcasecmp($url['host'] ?? request()->getHost(), request()->getHost()) === 0
            && str_starts_with($path, admin_path() . '/');
    }

    /** Tujuannya halaman panel yang sudah tidak ada, misalnya modul milik template lain yang tidak aktif. */
    public function targetMissing(): bool
    {
        if (!$this->opensInPanel()) {
            return false;
        }
        try {
            return app('router')->getRoutes()->match(Request::create($this->url))->isFallback;
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return true;
        }
    }

    function mark_as_read(){
        $this->update(['is_read'=>true]);
    }
}
