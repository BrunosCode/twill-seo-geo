<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\TwillSeoGeo\Sitemap\SitemapSync;
use Illuminate\Database\Eloquent\Model;

/**
 * The repository hooks of HandleSitemap. Do not use this trait directly.
 *
 * @internal
 */
trait SitemapHooks
{
    public function afterSaveSitemapHooks(TwillModelContract $object, array $fields): void
    {
        $this->syncSitemap($object);
    }

    /** The publish switch and bulk actions of the listing. */
    public function afterUpdateBasicSitemapHooks(TwillModelContract $object, array $values): void
    {
        $this->syncSitemap($object);
    }

    /** Twill's duplicate saves the copy without afterSave. */
    public function afterDuplicateSitemapHooks(TwillModelContract $old, TwillModelContract $new): void
    {
        $this->syncSitemap($new);
    }

    public function afterRestoreSitemapHooks(TwillModelContract $object): void
    {
        $this->syncSitemap($object);
    }

    public function afterDeleteSitemapHooks(TwillModelContract $object): void
    {
        if ($object instanceof Model) {
            app(SitemapSync::class)->forget($object);
        }
    }

    protected function syncSitemap(TwillModelContract $object): void
    {
        // Fresh: the relations the URLs are built from (slugs, translations)
        // may be cached on the object from before the save.
        if ($object instanceof Model && ($fresh = $object->fresh()) !== null) {
            app(SitemapSync::class)->sync($fresh);
        }
    }
}
