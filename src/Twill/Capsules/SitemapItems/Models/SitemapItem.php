<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\LaravelSeoGeo\Models\SitemapItem as BaseSitemapItem;
use BrunosCode\TwillSeoGeo\Twill\Concerns\IsTwillModule;
use Cartalyst\Tags\TaggableInterface;

/** A URL of the sitemap, listed in SEO → Sitemap. Unpublished: an editor left it out. */
class SitemapItem extends BaseSitemapItem implements TaggableInterface, TwillModelContract
{
    use IsTwillModule;

    /** The browser field of the SEO fieldset that lists a record's URLs. */
    public const BROWSER_FIELD = 'seo_geo_sitemap_items';
}
