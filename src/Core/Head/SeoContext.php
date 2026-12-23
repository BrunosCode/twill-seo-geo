<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

use BrunosCode\TwillSeoGeo\Core\Canonical\CanonicalUrl;
use BrunosCode\TwillSeoGeo\Core\Hreflang\Hreflang;
use BrunosCode\TwillSeoGeo\Core\Llms\Markdown;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\StructuredData\ProvidesStructuredData;
use BrunosCode\TwillSeoGeo\Core\StructuredData\StructuredDataGraph;

/**
 * The SEO values of the current request. The controller sets them, the
 * <x-seo-geo::head /> component reads them:
 *
 *     app(SeoContext::class)->for($page);
 */
class SeoContext
{
    protected ?SeoData $data = null;

    /** @var list<array<string, mixed>> */
    protected array $nodes = [];

    public function __construct(
        protected SiteDefaults $site,
        protected CanonicalUrl $canonical,
        protected Hreflang $hreflang,
        protected StructuredDataGraph $graph,
    ) {}

    public function for(ProvidesSeoData $subject): static
    {
        $data = $subject->seoData();

        if ($data->alternates === null && $subject instanceof Linkable) {
            $data = $data->with(alternates: $subject->sitemapUrls());
        }

        if ($subject instanceof ProvidesStructuredData) {
            $this->addStructuredData(...$subject->structuredData());
        }

        return $this->set($data);
    }

    /**
     * schema.org nodes of the page, next to its WebPage: a Product, a
     * FAQPage (Schema::faq())...
     *
     * @param  array<string, mixed>  ...$nodes
     */
    public function addStructuredData(array ...$nodes): static
    {
        array_push($this->nodes, ...array_values($nodes));

        return $this;
    }

    /** The page's JSON-LD; null when the feature is off. */
    public function structuredData(): ?string
    {
        if (! config('seo-geo.features.structured_data.enabled', true)) {
            return null;
        }

        return StructuredDataGraph::encode($this->graph->build($this->resolve(), $this->nodes));
    }

    public function set(SeoData $data): static
    {
        $this->data = $data;

        return $this;
    }

    /** The page's values, completed from each other and from the site defaults. */
    public function resolve(): SeoData
    {
        $data = $this->data ?? new SeoData;
        $title = $data->title ?? $this->site->siteName();
        $ogImage = $data->ogImage ?? $this->site->defaultImage();
        $canonical = $data->canonicalUrl ?? $this->canonical->for(request());

        return new SeoData(
            title: $title,
            description: $data->description,
            canonicalUrl: $canonical,
            noindex: $data->noindex,
            nofollow: $data->nofollow,
            ogType: $data->ogType ?? 'website',
            ogTitle: $data->ogTitle ?? $title,
            ogDescription: $data->ogDescription ?? $data->description,
            ogImage: $ogImage,
            twitterCard: $data->twitterCard,
            alternates: $this->alternates($data, $canonical),
            publishedAt: $data->publishedAt,
            modifiedAt: $data->modifiedAt,
            schemaType: $data->schemaType,
            breadcrumbs: $data->breadcrumbs,
            name: $data->name ?? $title,
            markdownUrl: $data->markdownUrl ?? $this->markdownUrl($data, $canonical),
        );
    }

    /**
     * The Markdown version of a page that has one: indexable, with its own
     * URL in the current locale as canonical, the feature on.
     */
    protected function markdownUrl(SeoData $data, string $canonical): ?string
    {
        $own = $data->alternates[app()->getLocale()] ?? null;

        if ($data->noindex || $own === null || $own !== $canonical
            || ! config('seo-geo.features.llms.enabled', true) || ! config('seo-geo.features.llms.markdown_pages', true)) {
            return null;
        }

        return Markdown::urlFor($own);
    }

    /**
     * hreflang code => URL. None for a page that isn't indexable, or whose
     * canonical is another URL than its own in the current locale: the
     * alternates would contradict the canonical.
     *
     * @return array<string, string>
     */
    protected function alternates(SeoData $data, string $canonical): array
    {
        $urls = $data->alternates ?? [];
        $own = $urls[app()->getLocale()] ?? null;

        if (! config('seo-geo.features.hreflang.enabled', true) || $data->noindex || $own === null || rtrim($own, '/') !== rtrim($canonical, '/')) {
            return [];
        }

        return $this->hreflang->links($urls);
    }
}
