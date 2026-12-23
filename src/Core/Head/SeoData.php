<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

use DateTimeInterface;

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
        /**
         * The page in each locale, locale => URL; null: from the subject's
         * sitemapUrls() when it is Linkable. Once resolved, hreflang code => URL.
         *
         * @var array<string, string>|null
         */
        public readonly ?array $alternates = null,
        public readonly ?DateTimeInterface $publishedAt = null,
        public readonly ?DateTimeInterface $modifiedAt = null,
        /** The schema.org type of the page: WebPage when null; Article, BlogPosting, NewsArticle add an article node. */
        public readonly ?string $schemaType = null,
        /**
         * The trail to the page, home first, the page last.
         *
         * @var list<array{name: string, url: string}>|null
         */
        public readonly ?array $breadcrumbs = null,
        /**
         * The page's own name, without the site name the title may end
         * with: the name and headline of the structured data. Null: the title.
         */
        public readonly ?string $name = null,
        /** The URL of the page's Markdown version; resolved by SeoContext. */
        public readonly ?string $markdownUrl = null,
    ) {}

    /** A copy with some values changed, by name. */
    public function with(mixed ...$values): self
    {
        return new self(...array_merge(get_object_vars($this), $values));
    }

    /** The content of the robots meta tag, or null to leave it out. */
    public function robots(): ?string
    {
        $directives = array_keys(array_filter(['noindex' => $this->noindex, 'nofollow' => $this->nofollow]));

        return $directives === [] ? null : implode(', ', $directives);
    }
}
