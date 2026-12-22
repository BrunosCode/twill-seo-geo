<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Sitemap\SitemapSync;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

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

    /**
     * The record's URLs for the read-only browser of the SEO fieldset. Each
     * links to the public page: sitemap items have no edit page.
     */
    public function getFormFieldsSitemapHooks(TwillModelContract $object, array $fields): array
    {
        if (! $object instanceof Model || ! $object->exists) {
            return $fields;
        }

        $fields['browsers'][SitemapItem::BROWSER_FIELD] = SitemapItem::query()->of($object)->orderBy('locale')->get()
            ->map(fn (SitemapItem $item) => [
                'id' => $item->id,
                'name' => strtoupper($item->locale).' · '.$item->url.($item->published ? '' : ' (left out of the sitemap)'),
                'edit' => $item->url,
                'endpointType' => $item->getMorphClass(),
            ])
            ->values()
            ->all();

        if (app(FeatureRegistry::class)->isEnabled('redirects') && Schema::hasColumn('redirects', 'redirectable_type')) {
            $fields['browsers'][Redirect::BROWSER_FIELD] = Redirect::query()->of($object)->orderByDesc('id')->get()
                ->map(fn (Redirect $redirect) => [
                    'id' => $redirect->id,
                    'name' => $redirect->source.' → '.($redirect->isLinked() ? 'this page'.($redirect->locale ? ' ('.$redirect->locale.')' : '') : $redirect->destination).($redirect->published ? '' : ' (off)'),
                    'edit' => moduleRoute('redirects', 'seo', 'edit', [$redirect->id]),
                    'endpointType' => $redirect->getMorphClass(),
                ])
                ->values()
                ->all();
        }

        return $fields;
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
