<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/**
 * The values of the whole site, used when a page does not set its own.
 * Bound to the class in seo-geo.features.head.site_defaults.
 */
interface SiteDefaults
{
    public function siteName(): ?string;

    /** Absolute URL of the image for pages without one. */
    public function defaultImage(): ?string;

    /** The site's X (Twitter) handle, as @name. */
    public function twitterSite(): ?string;
}
