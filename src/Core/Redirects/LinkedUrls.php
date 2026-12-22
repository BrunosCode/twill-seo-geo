<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The URL of the record a redirect is linked to: its sitemapUrls() in the
 * locale, so none when the record is gone, unpublished or not visible in
 * that locale.
 */
class LinkedUrls
{
    /** @var array<string, array<string, string>> */
    private array $urls = [];

    public function url(string $type, int|string $id, string $locale): ?string
    {
        return ($this->urls["{$type}#{$id}"] ??= $this->load($type, $id))[$locale] ?? null;
    }

    /** @return array<string, string> */
    private function load(string $type, int|string $id): array
    {
        $class = Relation::getMorphedModel($type) ?? $type;

        if (! is_subclass_of($class, Model::class) || ! is_subclass_of($class, Linkable::class)) {
            return [];
        }

        $record = $class::query()->find($id);

        return $record instanceof Linkable ? $record->sitemapUrls() : [];
    }
}
