<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

use Illuminate\Http\Response;

/** /sitemap.xml, the index, and /sitemap-{locale}.xml, a sitemap per locale. */
class SitemapController
{
    public const INDEX_ROUTE = 'seo-geo.sitemap';

    public const LOCALE_ROUTE = 'seo-geo.sitemap.locale';

    public function __construct(
        protected SitemapSource $source,
        protected SitemapWriter $writer,
    ) {}

    public function index(): Response
    {
        $sitemaps = [];

        foreach ($this->source->locales() as $locale) {
            $sitemaps[$locale] = route(self::LOCALE_ROUTE, ['locale' => $locale]);
        }

        return $this->xml($this->writer->index($sitemaps));
    }

    public function locale(string $locale): Response
    {
        abort_unless(in_array($locale, $this->source->locales(), true), 404);

        return $this->xml($this->writer->urlset($this->source->entries($locale)));
    }

    private function xml(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
