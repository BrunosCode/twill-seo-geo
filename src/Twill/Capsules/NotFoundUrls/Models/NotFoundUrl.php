<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models;

use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use Illuminate\Support\Carbon;

/**
 * A path answered with a 404: how often, when last, from where.
 *
 * @property string $path
 * @property int $hits
 * @property Carbon|null $last_seen_at
 * @property string|null $last_referer
 */
class NotFoundUrl extends Model
{
    protected $table = 'not_found_urls';

    protected $fillable = ['path', 'hits', 'last_seen_at', 'last_referer'];

    protected $casts = [
        'hits' => 'integer',
        'last_seen_at' => 'datetime',
    ];

    /**
     * The paths a redirect now answers: their 404s are over.
     *
     * @param  list<string>  $locales  The locales of a redirect "in every locale".
     */
    public static function forgetRedirected(string $source, bool $everyLocale = false, array $locales = []): void
    {
        $path = RedirectRule::path($source);
        $paths = $everyLocale
            ? array_map(fn (string $locale) => '/'.trim($locale.'/'.$path, '/'), $locales)
            : ['/'.$path];

        static::query()->whereIn('path', $paths)->forceDelete();
    }
}
