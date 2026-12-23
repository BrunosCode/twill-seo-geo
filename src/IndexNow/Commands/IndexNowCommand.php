<?php

namespace BrunosCode\TwillSeoGeo\IndexNow\Commands;

use BrunosCode\TwillSeoGeo\Core\IndexNow\IndexNow;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Console\Command;

/**
 * Submits URLs to IndexNow by hand: some URLs, or every URL of the sitemap
 * (after going live, or a change the records don't see).
 */
class IndexNowCommand extends Command
{
    protected $signature = 'seo-geo:indexnow {urls?* : The URLs to submit} {--all : Every published URL of the sitemap}';

    protected $description = 'Submit URLs to IndexNow';

    public function handle(IndexNow $indexNow): int
    {
        if (! $indexNow->submits()) {
            $this->error('IndexNow is off here: enable seo-geo.features.indexnow, set its key, and run it in one of: '.implode(', ', $indexNow->environments()).'.');

            return self::FAILURE;
        }

        $urls = $this->option('all')
            ? SitemapItem::query()->where('published', true)->orderBy('id')->pluck('url')->all()
            : array_values((array) $this->argument('urls'));

        if ($urls === []) {
            $this->error('No URLs: pass them, or --all.');

            return self::FAILURE;
        }

        $statuses = $indexNow->submit($urls);
        $this->line(count($urls).' URLs submitted, HTTP '.implode(', ', $statuses).'.');

        return collect($statuses)->every(fn (int $status) => in_array($status, [200, 202], true)) ? self::SUCCESS : self::FAILURE;
    }
}
