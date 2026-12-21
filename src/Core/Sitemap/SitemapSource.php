<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

/** Where the sitemap reads its URLs from: seo-geo.features.sitemap.source. */
interface SitemapSource
{
    /**
     * The locales with at least one URL: one sitemap each.
     *
     * @return list<string>
     */
    public function locales(): array;

    /**
     * @return iterable<SitemapEntry>
     */
    public function entries(string $locale): iterable;
}
