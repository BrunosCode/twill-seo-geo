<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Commands;

use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Sitemap\SitemapSync;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Syncs the sitemap URLs of every Linkable model in seo-geo.models. Saving a
 * record syncs only that record: run this after changes the records don't
 * see (a category renamed, a route changed), at deploy or on a schedule.
 */
class SyncSitemapCommand extends Command
{
    protected $signature = 'seo-geo:sitemap:sync';

    protected $description = 'Sync the sitemap URLs of the Linkable models in seo-geo.models';

    public function handle(SitemapSync $sync): int
    {
        foreach (config('seo-geo.models', []) as $class) {
            if (! is_subclass_of($class, Linkable::class) || ! is_subclass_of($class, Model::class)) {
                continue;
            }

            $count = 0;

            $class::query()->chunkById(200, function ($records) use ($sync, &$count) {
                foreach ($records as $record) {
                    $sync->sync($record);
                    $count++;
                }
            });

            // Rows of records deleted without the repository (soft-deleted records are not in the query).
            $model = new $class;
            SitemapItem::query()
                ->where('sitemapable_type', $model->getMorphClass())
                ->whereNotIn('sitemapable_id', $class::query()->select($model->getKeyName()))
                ->get()
                ->each->forceDelete();

            $this->components->info("{$class}: {$count} records synced.");
        }

        return self::SUCCESS;
    }
}
