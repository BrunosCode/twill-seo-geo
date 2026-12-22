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

    /**
     * Who publishes the site, for the Organization node: the keys of
     * seo-geo.features.structured_data.organization (type, name, legal_name,
     * logo, same_as, email, telephone, vat_id, address, opening_hours).
     *
     * @return array<string, mixed>
     */
    public function organization(): array;
}
