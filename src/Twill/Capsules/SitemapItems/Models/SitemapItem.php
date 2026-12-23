<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models;

use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Llms\DatabaseLlmsSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A URL of a Linkable record in one locale, kept in sync by SitemapSync.
 * Unpublished: an editor left it out of the sitemap.
 *
 * @property string $locale
 * @property string $url
 * @property bool $published
 * @property string $sitemapable_type
 * @property int $sitemapable_id
 * @property Carbon|null $last_modified_at
 * @property string|null $title
 * @property string|null $description
 * @property list<string>|null $images
 */
class SitemapItem extends Model
{
    /** The browser field of the SEO fieldset that lists a record's URLs. */
    public const BROWSER_FIELD = 'seo_geo_sitemap_items';

    protected $table = 'sitemap_items';

    protected $fillable = ['published', 'sitemapable_type', 'sitemapable_id', 'locale', 'url', 'last_modified_at', 'title', 'description', 'images'];

    protected $casts = [
        'published' => 'boolean',
        'last_modified_at' => 'datetime',
        'images' => 'array',
    ];

    /** llms.txt lists the sitemap URLs: its cache goes with any change. */
    protected static function booted(): void
    {
        static::saved(fn () => DatabaseLlmsSource::forget());
        static::deleted(fn () => DatabaseLlmsSource::forget());
    }

    public function sitemapable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @param  Builder<SitemapItem>  $query */
    public function scopeOf(Builder $query, \Illuminate\Database\Eloquent\Model $record): void
    {
        $query->where('sitemapable_type', $record->getMorphClass())->where('sitemapable_id', $record->getKey());
    }
}
