<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * A record's URL in a locale changed. Fired only for URLs that were public:
 * the record was visible and the URL in the sitemap ($wasIncluded tells
 * whether an editor had left it out).
 */
class SitemapUrlChanged
{
    public function __construct(
        public readonly Model $record,
        public readonly string $locale,
        public readonly string $oldUrl,
        public readonly string $newUrl,
        public readonly bool $wasIncluded,
    ) {}
}
