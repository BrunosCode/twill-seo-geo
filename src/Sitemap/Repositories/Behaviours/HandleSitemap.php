<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours;

/**
 * Keeps the record's sitemap URLs in sync when it is saved, published,
 * deleted or restored. The record must implement Linkable.
 *
 * The hooks live in a nested trait so they run after the repository's own
 * traits (HandleSlugs, HandleTranslations...), whatever order they are
 * listed in: the URLs are read once slugs and translations are saved.
 */
trait HandleSitemap
{
    use SitemapHooks;
}
