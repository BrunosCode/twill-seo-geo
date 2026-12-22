<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

use DateTimeInterface;

final class SitemapEntry
{
    /**
     * @param  array<string, string>  $alternates  The same page in every locale, keyed by hreflang code (x-default included).
     */
    public function __construct(
        public readonly string $url,
        public readonly ?DateTimeInterface $lastModified = null,
        public readonly array $alternates = [],
    ) {}
}
