<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pages of the sitemap that share a title or a description in a locale:
 * search engines can't tell them apart. Read from the values kept in
 * sitemap_items at each sync, so only public pages count.
 */
class SeoDuplicates
{
    public const FIELDS = ['title', 'description'];

    public function available(): bool
    {
        return Schema::hasTable('sitemap_items') && Schema::hasColumn('sitemap_items', 'title');
    }

    /**
     * The other pages with the record's title or description, per locale.
     *
     * @return array<string, array<string, list<string>>> locale => field => URLs
     */
    public function of(Model $record): array
    {
        if (! $this->available()) {
            return [];
        }

        $duplicates = [];

        foreach (SitemapItem::query()->of($record)->get() as $item) {
            foreach (self::FIELDS as $field) {
                $value = $item->{$field};

                if (! filled($value)) {
                    continue;
                }

                $urls = SitemapItem::query()
                    ->where('published', true)
                    ->where('locale', $item->locale)
                    ->where($field, $value)
                    ->whereKeyNot($item->getKey())
                    ->orderBy('id')
                    ->limit(5)
                    ->pluck('url')
                    ->all();

                if ($urls !== []) {
                    $duplicates[$item->locale][$field] = $urls;
                }
            }
        }

        return $duplicates;
    }

    /**
     * The values shared by more than one page, the most shared first.
     *
     * @return list<array{locale: string, value: string, pages: int}>
     */
    public function all(string $field, int $limit = 5): array
    {
        if (! $this->available() || ! in_array($field, self::FIELDS, true)) {
            return [];
        }

        return SitemapItem::query()
            ->select('locale', $field, DB::raw('count(*) as pages'))
            ->where('published', true)
            ->whereNotNull($field)
            ->where($field, '!=', '')
            ->groupBy('locale', $field)
            ->having('pages', '>', 1)
            ->orderByDesc('pages')
            ->limit($limit)
            ->get()
            ->map(fn (SitemapItem $row) => ['locale' => $row->locale, 'value' => (string) $row->{$field}, 'pages' => (int) $row->getAttribute('pages')])
            ->all();
    }
}
