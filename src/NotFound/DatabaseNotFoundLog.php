<?php

namespace BrunosCode\TwillSeoGeo\NotFound;

use BrunosCode\TwillSeoGeo\Core\NotFound\NotFoundLog;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Counts the 404s in the not_found_urls table: one row per path, with the
 * hits, the last time and the last referer. Past `max_rows` paths only the
 * ones already there are counted, so a bot scanning random URLs can't fill
 * the table.
 */
class DatabaseNotFoundLog implements NotFoundLog
{
    public function record(string $path, ?string $referer): void
    {
        if (mb_strlen($path) > 255 || ! Schema::hasTable('not_found_urls')) {
            return;
        }

        $values = ['last_seen_at' => now(), 'last_referer' => $referer !== null ? Str::limit($referer, 2040, '') : null];

        if (NotFoundUrl::query()->where('path', $path)->increment('hits', 1, $values) > 0) {
            return;
        }

        if (NotFoundUrl::query()->count() >= (int) config('seo-geo.features.not_found.max_rows', 10000)) {
            return;
        }

        try {
            NotFoundUrl::query()->create(['path' => $path, 'hits' => 1] + $values);
        } catch (UniqueConstraintViolationException) {
            // Another request recorded the path in the meantime.
            NotFoundUrl::query()->where('path', $path)->increment('hits', 1, $values);
        }
    }
}
