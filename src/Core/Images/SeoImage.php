<?php

namespace BrunosCode\TwillSeoGeo\Core\Images;

/** An image shown on a page: its URL, its alt text (empty: missing) and where it comes from. */
final class SeoImage
{
    public function __construct(
        public readonly string $url,
        public readonly string $alt = '',
        public readonly ?string $source = null,
    ) {}

    public function hasAlt(): bool
    {
        return trim($this->alt) !== '';
    }
}
