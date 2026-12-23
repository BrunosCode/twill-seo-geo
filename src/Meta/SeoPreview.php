<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use BrunosCode\TwillSeoGeo\Core\Head\Advice;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SeoAdvice;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Sitemap\SeoDuplicates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What the SEO accordion shows above the fields: per locale, the page as a
 * search result and as a social card, and the advice on its values, as
 * saved.
 */
class SeoPreview
{
    public function __construct(
        private readonly SiteDefaults $site,
        private readonly SeoDuplicates $duplicates,
    ) {}

    /**
     * @return list<array{locale: string, url: string|null, title: string|null, description: string|null, ogTitle: string|null, ogDescription: string|null, ogImage: string|null, advice: list<Advice>}>
     */
    public function for(Model $record): array
    {
        if (! $record instanceof ProvidesSeoData || ! $record->exists) {
            return [];
        }

        $urls = $record instanceof Linkable ? $record->sitemapUrls() : [];
        $duplicates = $this->duplicates->of($record);
        $advice = new SeoAdvice((array) config('seo-geo.features.meta.lengths', []));
        $previews = [];

        foreach ($this->locales($record) as $locale) {
            $previous = app()->getLocale();
            app()->setLocale($locale);

            try {
                $seo = $record->seoData();
                $title = $seo->title ?? $this->site->siteName();
                $description = $seo->description;
                $resolved = $seo->with(title: $title, ogImage: $seo->ogImage ?? $this->site->defaultImage());
                $notes = $advice->for($resolved, $urls[$locale] ?? null);

                foreach ($duplicates[$locale] ?? [] as $field => $others) {
                    $notes[] = new Advice(Advice::WARNING, 'Same '.$field.' as '.implode(', ', $others).': search engines can\'t tell the pages apart.');
                }

                $previews[] = [
                    'locale' => $locale,
                    'url' => $urls[$locale] ?? null,
                    'title' => $title,
                    'description' => $description,
                    'ogTitle' => $seo->ogTitle ?? $title,
                    'ogDescription' => $seo->ogDescription ?? $description,
                    'ogImage' => $resolved->ogImage,
                    'advice' => $notes,
                ];
            } finally {
                app()->setLocale($previous);
            }
        }

        return $previews;
    }

    /**
     * The locales the record is published in (Twill translations), else
     * those of its URLs, else the current one.
     *
     * @return list<string>
     */
    private function locales(Model $record): array
    {
        $translations = $record->relationLoaded('translations') || method_exists($record, 'translations')
            ? $record->getAttribute('translations')
            : null;

        if ($translations instanceof Collection && $translations->isNotEmpty()) {
            $active = $translations->filter(fn ($translation) => (bool) $translation->active)->pluck('locale')->values()->all();

            return $active !== [] ? $active : $translations->pluck('locale')->values()->all();
        }

        $urls = $record instanceof Linkable ? array_keys($record->sitemapUrls()) : [];

        return $urls !== [] ? $urls : [app()->getLocale()];
    }
}
