<?php

namespace BrunosCode\TwillSeoGeo\Redirects\Listeners;

use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Sitemap\Events\SitemapUrlChanged;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use Illuminate\Database\Eloquent\Builder;

/**
 * A public URL of a record changed: the old one redirects (301) to the new
 * one. The event fires only for URLs that were public (the record was
 * visible, see Linkable::sitemapUrls()), so a draft renamed before going
 * live leaves no redirect.
 *
 * It also keeps the redirects short and the page reachable: redirects that
 * led to the old URL now lead to the new one (no chain), and a redirect
 * from the new URL is deleted (it would hide the page, or loop).
 */
class RedirectChangedUrl
{
    public function handle(SitemapUrlChanged $event): void
    {
        if (! config('seo-geo.features.redirects.enabled', true) || ! config('seo-geo.features.redirects.on_url_change', true)) {
            return;
        }

        $old = RedirectRule::path($event->oldUrl);
        $new = RedirectRule::path($event->newUrl);

        if ($old === $new) {
            return;
        }

        $sameHost = parse_url($event->oldUrl, PHP_URL_HOST) === parse_url($event->newUrl, PHP_URL_HOST);
        $destination = $sameHost ? '/'.$new : $event->newUrl;

        $this->exact()->whereIn('source', $this->spellings($new))->get()->each->delete();

        $this->exact()->whereIn('destination', $this->spellings($old))->get()
            ->each->update(['destination' => $destination]);

        /** @var Redirect $redirect */
        $redirect = $this->exact()->whereIn('source', $this->spellings($old))->orderBy('id')->first()
            ?? new Redirect(['source' => '/'.$old]);

        $redirect->fill([
            'published' => true,
            'destination' => $destination,
            'status' => 301,
            'redirectable_type' => $event->record->getMorphClass(),
            'redirectable_id' => $event->record->getKey(),
        ])->save();
    }

    /**
     * How a path may be written in the table: with or without the slashes,
     * as editors and twill-metadata-era data write it.
     *
     * @return list<string>
     */
    private function spellings(string $path): array
    {
        return array_values(array_unique([$path, '/'.$path, $path.'/', '/'.$path.'/', $path === '' ? '/' : $path]));
    }

    /** @return Builder<Redirect> The redirects without a locale prepended. */
    private function exact(): Builder
    {
        return Redirect::query()->where('auto_prepend_locale', false);
    }
}
