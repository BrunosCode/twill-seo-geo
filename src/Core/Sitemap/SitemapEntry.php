<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

use DateTimeInterface;

final class SitemapEntry
{
    /**
     * @param  array<string, string>  $alternates  The same page in the other locales, keyed by locale.
     */
    public function __construct(
        public readonly string $url,
        public readonly ?DateTimeInterface $lastModified = null,
        public readonly array $alternates = [],
    ) {}
}
