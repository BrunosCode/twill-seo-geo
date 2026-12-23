<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Hreflang\Hreflang;
use DateTimeInterface;

/**
 * The schema.org graph of a page, linked by @id:
 *
 * - Organization (#organization), the site's owner;
 * - WebSite (#website), with a SearchAction when `search_url` is set;
 * - the page (url#webpage): WebPage, or the type the page sets, with its
 *   dates, image and breadcrumb;
 * - for the editorial types (Article, BlogPosting, NewsArticle), the
 *   article (url#article), published by the organization;
 * - BreadcrumbList (url#breadcrumb), when the page sets its breadcrumbs;
 * - the page's own nodes (ProvidesStructuredData, addStructuredData()).
 */
class StructuredDataGraph
{
    public const ARTICLE_TYPES = ['Article', 'BlogPosting', 'NewsArticle'];

    /** @param  array<string, mixed>  $config  seo-geo.features.structured_data */
    public function __construct(
        private readonly SiteDefaults $site,
        private readonly Hreflang $hreflang,
        private readonly array $config = [],
    ) {}

    /**
     * @param  list<array<string, mixed>>  $nodes  The page's own nodes.
     * @return array<string, mixed>
     */
    public function build(SeoData $seo, array $nodes = []): array
    {
        $home = rtrim((string) config('app.url'), '/').'/';
        $url = (string) $seo->canonicalUrl;
        $language = $this->hreflang->code(app()->getLocale());
        $organization = $this->organization($home);
        $pageType = $seo->schemaType ?? 'WebPage';
        $isArticle = in_array($pageType, self::ARTICLE_TYPES, true);

        $graph = [];

        if ($organization !== null) {
            $graph[] = $organization;
        }

        $graph[] = array_filter([
            '@type' => 'WebSite',
            '@id' => $home.'#website',
            'url' => $home,
            'name' => $organization['name'] ?? $this->site->siteName(),
            'inLanguage' => $language,
            'publisher' => $organization !== null ? ['@id' => $home.'#organization'] : null,
            'potentialAction' => $this->searchAction(),
        ]);

        $graph[] = array_filter([
            '@type' => $isArticle ? 'WebPage' : $pageType,
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $seo->name ?? $seo->title,
            'description' => $seo->description,
            'inLanguage' => $language,
            'isPartOf' => ['@id' => $home.'#website'],
            'primaryImageOfPage' => $seo->ogImage !== null ? ['@type' => 'ImageObject', 'url' => $seo->ogImage] : null,
            'datePublished' => $this->date($seo->publishedAt),
            'dateModified' => $this->date($seo->modifiedAt),
            'breadcrumb' => $seo->breadcrumbs ? ['@id' => $url.'#breadcrumb'] : null,
        ]);

        if ($isArticle) {
            $graph[] = array_filter([
                '@type' => $pageType,
                '@id' => $url.'#article',
                'mainEntityOfPage' => ['@id' => $url.'#webpage'],
                'headline' => $seo->name ?? $seo->title,
                'description' => $seo->description,
                'image' => $seo->ogImage,
                'inLanguage' => $language,
                'datePublished' => $this->date($seo->publishedAt),
                'dateModified' => $this->date($seo->modifiedAt ?? $seo->publishedAt),
                'author' => $organization !== null ? ['@id' => $home.'#organization'] : null,
                'publisher' => $organization !== null ? ['@id' => $home.'#organization'] : null,
            ]);
        }

        if ($seo->breadcrumbs) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $url.'#breadcrumb',
                'itemListElement' => array_map(fn (array $crumb, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ], $seo->breadcrumbs, array_keys($seo->breadcrumbs)),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => [...$graph, ...$nodes]];
    }

    /** The graph as the content of a <script type="application/ld+json">. */
    public static function encode(array $graph): string
    {
        // JSON_HEX_TAG: a "</script>" in a title can't close the tag.
        return (string) json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT);
    }

    /** @return array<string, mixed>|null */
    private function organization(string $home): ?array
    {
        $organization = $this->site->organization();
        $name = $organization['name'] ?? null ?: $this->site->siteName();

        if (! is_string($name) || $name === '') {
            return null;
        }

        $logo = $organization['logo'] ?? null;
        $address = array_filter((array) ($organization['address'] ?? []));

        return array_filter([
            '@type' => $organization['type'] ?? null ?: 'Organization',
            '@id' => $home.'#organization',
            'name' => $name,
            'legalName' => $organization['legal_name'] ?? null,
            'url' => $home,
            'logo' => is_string($logo) && $logo !== '' ? ['@type' => 'ImageObject', 'url' => $this->absolute($logo)] : null,
            'email' => $organization['email'] ?? null,
            'telephone' => $organization['telephone'] ?? null,
            'vatID' => $organization['vat_id'] ?? null,
            'address' => $address !== [] ? array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $address['street'] ?? null,
                'postalCode' => $address['postal_code'] ?? null,
                'addressLocality' => $address['city'] ?? null,
                'addressRegion' => $address['region'] ?? null,
                'addressCountry' => $address['country'] ?? null,
            ]) : null,
            'openingHours' => array_values((array) ($organization['opening_hours'] ?? [])) ?: null,
            'sameAs' => array_values((array) ($organization['same_as'] ?? [])) ?: null,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function searchAction(): ?array
    {
        $search = $this->config['search_url'] ?? null;

        if (! is_string($search) || ! str_contains($search, '{search_term_string}')) {
            return null;
        }

        return [
            '@type' => 'SearchAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $this->absolute($search)],
            'query-input' => 'required name=search_term_string',
        ];
    }

    /** A path on app.url, like the @ids of the site; absolute URLs as they are. */
    private function absolute(string $pathOrUrl): string
    {
        return preg_match('#^https?://#i', $pathOrUrl) ? $pathOrUrl : rtrim((string) config('app.url'), '/').'/'.ltrim($pathOrUrl, '/');
    }

    private function date(?DateTimeInterface $date): ?string
    {
        return $date?->format(DateTimeInterface::ATOM);
    }
}
