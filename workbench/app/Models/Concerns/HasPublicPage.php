<?php

namespace Workbench\App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Support\Str;

/**
 * The public page of a demo module: /{locale}/{table}/{id}/{slug of the
 * title}, in the published locales of a published record. Renaming it
 * changes the URL, and the old one redirects.
 */
trait HasPublicPage
{
    /** @return array<string, string> */
    public function sitemapUrls(): array
    {
        if (! $this->published) {
            return [];
        }

        return $this->translations
            ->filter(fn ($translation) => $translation->active)
            ->mapWithKeys(fn ($translation) => [$translation->locale => url("/{$translation->locale}/{$this->getTable()}/{$this->id}/".Str::slug((string) $translation->title))])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }

    /** The URL of the page in the current locale, for the @id of its nodes. */
    public function publicUrl(): ?string
    {
        return $this->sitemapUrls()[app()->getLocale()] ?? null;
    }
}
