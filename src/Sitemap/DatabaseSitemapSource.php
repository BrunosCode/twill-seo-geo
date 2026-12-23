<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\TwillSeoGeo\Core\Hreflang\Hreflang;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapEntry;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapSource;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The sitemap from the published sitemap_items. */
class DatabaseSitemapSource implements SitemapSource
{
    public function __construct(private readonly Hreflang $hreflang) {}

    public function locales(): array
    {
        return SitemapItem::query()->where('published', true)->distinct()->orderBy('locale')->pluck('locale')->all();
    }

    public function entries(string $locale): iterable
    {
        $items = SitemapItem::query()->where('published', true)->where('locale', $locale)->orderBy('id')->get();
        $alternates = $this->alternatesOf($items);
        $images = app(FeatureRegistry::class)->isEnabled('images') && config('seo-geo.features.images.sitemap', true);

        foreach ($items as $item) {
            $siblings = $alternates[$item->sitemapable_type.'#'.$item->sitemapable_id] ?? [];

            yield new SitemapEntry(
                url: $item->url,
                lastModified: $item->last_modified_at,
                // The page in every locale, itself included, when it has more
                // than one: hreflang codes and x-default as in the head.
                alternates: $this->hreflang->links($siblings),
                images: $images ? array_values(array_filter((array) ($item->images ?? []), 'is_string')) : [],
            );
        }
    }

    /**
     * @param  Collection<int, SitemapItem>  $items
     * @return array<string, array<string, string>>
     */
    protected function alternatesOf(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        $alternates = [];

        SitemapItem::query()
            ->where('published', true)
            ->where(function (Builder $query) use ($items) {
                foreach ($items->groupBy('sitemapable_type') as $type => $group) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->where('sitemapable_type', $type)
                        ->whereIn('sitemapable_id', $group->pluck('sitemapable_id')));
                }
            })
            ->orderBy('locale')
            ->get()
            ->each(function (SitemapItem $item) use (&$alternates) {
                $alternates[$item->sitemapable_type.'#'.$item->sitemapable_id][$item->locale] = $item->url;
            });

        return $alternates;
    }
}
