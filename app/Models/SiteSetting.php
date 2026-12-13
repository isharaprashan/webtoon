<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Key/value site settings edited in /admin/settings.
 * Read everywhere through SiteSetting::current(), which is cached until the next save.
 */
class SiteSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'site_settings';

    /** Per-request memo (reset by flush() so a save is visible immediately). */
    private static ?object $memo = null;

    public const DEFAULTS = [
        'site_name' => 'ToonLanka',
        'tagline' => 'Read & publish serialized stories.',
        'logo_path' => null,
        'favicon_path' => null,
        'footer_text' => 'Read & publish serialized stories.',
        'contact_email' => null,
        'social_facebook' => null,
        'social_instagram' => null,
        'social_x' => null,
        'social_youtube' => null,
        'hero_headline' => 'Stories worth losing track of time for.',
        'hero_subheadline' => 'Dive into captivating chapters from independent writers, or publish your own story one part at a time.',
        'maintenance_mode' => '0',
    ];

    public const SOCIAL = [
        'social_facebook' => ['Facebook', 'bi-facebook'],
        'social_instagram' => ['Instagram', 'bi-instagram'],
        'social_x' => ['X (Twitter)', 'bi-twitter-x'],
        'social_youtube' => ['YouTube', 'bi-youtube'],
    ];

    /** All settings merged over the defaults, plus resolved logo/favicon URLs. */
    public static function current(): object
    {
        return self::$memo ??= self::loadSettings();
    }

    private static function loadSettings(): object
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                return Schema::hasTable('site_settings') ? static::query()->pluck('value', 'key')->all() : [];
            } catch (Throwable) {
                return [];
            }
        });

        $s = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
        $s['site_name'] = $s['site_name'] ?: self::DEFAULTS['site_name'];
        $s['logo_url'] = Uploads::url($s['logo_path']);
        $s['favicon_url'] = $s['favicon_path']
            ? Uploads::url($s['favicon_path'])
            : ($s['logo_url'] ?? asset('favicon.svg'));
        $s['maintenance'] = $s['maintenance_mode'] === '1';
        $s['socials'] = collect(self::SOCIAL)
            ->filter(fn ($meta, $key) => filled($s[$key]))
            ->map(fn ($meta, $key) => ['label' => $meta[0], 'icon' => $meta[1], 'url' => $s[$key]])
            ->values()->all();

        return (object) $s;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                static::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        self::$memo = null;
    }
}
