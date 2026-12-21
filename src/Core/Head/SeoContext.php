<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

use BrunosCode\TwillSeoGeo\Core\Canonical\CanonicalUrl;

/**
 * The SEO values of the current request. The controller sets them, the
 * <x-seo-geo::head /> component reads them:
 *
 *     app(SeoContext::class)->for($page);
 */
class SeoContext
{
    protected ?SeoData $data = null;

    public function __construct(
        protected SiteDefaults $site,
        protected CanonicalUrl $canonical,
    ) {}

    public function for(ProvidesSeoData $subject): static
    {
        return $this->set($subject->seoData());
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

        return new SeoData(
            title: $title,
            description: $data->description,
            canonicalUrl: $data->canonicalUrl ?? $this->canonical->for(request()),
            noindex: $data->noindex,
            nofollow: $data->nofollow,
            ogType: $data->ogType ?? 'website',
            ogTitle: $data->ogTitle ?? $title,
            ogDescription: $data->ogDescription ?? $data->description,
            ogImage: $ogImage,
            twitterCard: $data->twitterCard,
        );
    }
}
