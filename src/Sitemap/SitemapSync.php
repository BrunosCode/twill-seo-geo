<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Images\SeoImage;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Images\RecordImages;
use BrunosCode\TwillSeoGeo\Sitemap\Events\SitemapUrlChanged;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Keeps a record's sitemap_items equal to its sitemapUrls(): one row per
 * locale where its page is visible. An editor's choice to leave a URL out
 * survives a change of URL.
 */
class SitemapSync
{
    private ?bool $hasSeoColumns = null;

    private ?bool $hasImagesColumn = null;

    public function sync(Model $record): void
    {
        if (! $record instanceof Linkable) {
            return;
        }

        $urls = $this->isGone($record) ? [] : $record->sitemapUrls();
        $items = SitemapItem::query()->of($record)->get()->keyBy('locale');
        $lastModified = $record->sitemapLastModified();

        foreach ($urls as $locale => $url) {
            /** @var SitemapItem|null $item */
            $item = $items->get($locale);

            $values = ['url' => $url, 'last_modified_at' => $lastModified] + $this->seoValues($record, $locale);

            if ($item === null) {
                SitemapItem::create($values + [
                    'published' => true,
                    'sitemapable_type' => $record->getMorphClass(),
                    'sitemapable_id' => $record->getKey(),
                    'locale' => $locale,
                ]);

                continue;
            }

            if ($item->url !== $url) {
                event(new SitemapUrlChanged($record, $locale, $item->url, $url, $item->published));
            }

            $item->update($values);
        }

        // Locales where the page is no longer visible. Not except(): on an
        // Eloquent collection it filters by primary key, not by array key.
        $items->reject(fn (SitemapItem $item) => isset($urls[$item->locale]))->each->forceDelete();
    }

    public function forget(Model $record): void
    {
        SitemapItem::query()->of($record)->get()->each->forceDelete();
    }

    /**
     * What the page shows in a locale: title and description for the checks
     * of duplicates, images for the image sitemap; each only once its
     * migration has run.
     *
     * @return array{title?: string|null, description?: string|null, images?: list<string>|null}
     */
    private function seoValues(Model $record, string $locale): array
    {
        $this->hasSeoColumns ??= Schema::hasColumn('sitemap_items', 'title');
        $this->hasImagesColumn ??= Schema::hasColumn('sitemap_items', 'images');
        $images = $this->hasImagesColumn && app(FeatureRegistry::class)->isEnabled('images') && config('seo-geo.features.images.sitemap', true);

        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $values = [];

            if ($this->hasSeoColumns && $record instanceof ProvidesSeoData) {
                $seo = $record->seoData();
                $values['title'] = $seo->title !== null ? Str::limit($seo->title, 509) : null;
                $values['description'] = $seo->description;
            }

            if ($images) {
                // Google reads up to 1,000 images per URL.
                $urls = array_map(fn (SeoImage $image) => $image->url, app(RecordImages::class)->of($record));
                $values['images'] = $urls !== [] ? array_slice($urls, 0, 1000) : null;
            }

            return $values;
        } finally {
            app()->setLocale($previous);
        }
    }

    private function isGone(Model $record): bool
    {
        return ! $record->exists
            || (in_array(SoftDeletes::class, class_uses_recursive($record), true) && $record->getAttribute('deleted_at') !== null);
    }
}
