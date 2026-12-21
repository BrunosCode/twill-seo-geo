<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

use DateTimeInterface;

/**
 * A record with public pages: the sitemap lists them, and a change of URL
 * is followed by a redirect.
 */
interface Linkable
{
    /**
     * The absolute URL of the record's page in each locale where the page is
     * visible, keyed by locale: none for an unpublished record, a locale it
     * isn't published in or a page that must stay out of search results.
     *
     * @return array<string, string>
     */
    public function sitemapUrls(): array;

    public function sitemapLastModified(): ?DateTimeInterface;
}
