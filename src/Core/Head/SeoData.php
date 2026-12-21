<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/**
 * The SEO values of a page. Null means "not set": SeoContext fills it from
 * the other values or from the site defaults.
 */
final class SeoData
{
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?string $description = null,
        public readonly ?string $canonicalUrl = null,
        public readonly bool $noindex = false,
        public readonly bool $nofollow = false,
        public readonly ?string $ogType = null,
        public readonly ?string $ogTitle = null,
        public readonly ?string $ogDescription = null,
        public readonly ?string $ogImage = null,
        public readonly ?string $twitterCard = null,
    ) {}

    /** The content of the robots meta tag, or null to leave it out. */
    public function robots(): ?string
    {
        $directives = array_keys(array_filter(['noindex' => $this->noindex, 'nofollow' => $this->nofollow]));

        return $directives === [] ? null : implode(', ', $directives);
    }
}
