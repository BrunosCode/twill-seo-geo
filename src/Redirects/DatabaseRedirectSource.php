<?php

namespace BrunosCode\TwillSeoGeo\Redirects;

use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectSource;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The published redirects of the redirects table, cached until one changes:
 * the middleware reads them on every request.
 */
class DatabaseRedirectSource implements RedirectSource
{
    public const CACHE_KEY = 'seo-geo.redirects';

    public function rules(): array
    {
        $rows = self::cache()->get(self::CACHE_KEY);

        if (! is_array($rows)) {
            // Before the migrations: nothing to cache, look again next time.
            if (! Schema::hasTable('redirects')) {
                return [];
            }

            $rows = Redirect::query()->where('published', true)->orderBy('id')
                ->get()
                ->map(fn (Redirect $redirect) => [
                    $redirect->source,
                    (string) $redirect->destination,
                    $redirect->status ?: 301,
                    (bool) $redirect->auto_prepend_locale,
                    $redirect->redirectable_type,
                    $redirect->redirectable_id,
                    $redirect->locale,
                ])
                ->all();

            self::cache()->forever(self::CACHE_KEY, $rows);
        }

        return array_values(array_map(fn (array $row) => new RedirectRule(...$row), $rows));
    }

    public static function forget(): void
    {
        self::cache()->forget(self::CACHE_KEY);
    }

    private static function cache(): Repository
    {
        return Cache::store(config('seo-geo.features.redirects.cache_store'));
    }
}
