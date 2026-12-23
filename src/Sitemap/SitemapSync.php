<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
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
     * The title and description the page shows in a locale, for the checks
     * of duplicates; none before the migration that adds their columns.
     *
     * @return array{title?: string|null, description?: string|null}
     */
    private function seoValues(Model $record, string $locale): array
    {
        $this->hasSeoColumns ??= Schema::hasColumn('sitemap_items', 'title');

        if (! $this->hasSeoColumns || ! $record instanceof ProvidesSeoData) {
            return [];
        }

        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $seo = $record->seoData();
        } finally {
            app()->setLocale($previous);
        }

        return [
            'title' => $seo->title !== null ? Str::limit($seo->title, 509) : null,
            'description' => $seo->description,
        ];
    }

    private function isGone(Model $record): bool
    {
        return ! $record->exists
            || (in_array(SoftDeletes::class, class_uses_recursive($record), true) && $record->getAttribute('deleted_at') !== null);
    }
}
