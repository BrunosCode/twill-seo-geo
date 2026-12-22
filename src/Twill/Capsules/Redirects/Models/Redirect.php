<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models;

use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A redirect of the redirects table. Created by editors or, on a change of
 * URL of a Linkable record, by the package: then it points to the record.
 *
 * @property string $source
 * @property string $destination
 * @property int $status
 * @property bool $auto_prepend_locale
 * @property bool $published
 * @property string|null $redirectable_type
 * @property int|null $redirectable_id
 */
class Redirect extends Model
{
    /** The browser field of the SEO fieldset that lists a record's redirects. */
    public const BROWSER_FIELD = 'seo_geo_redirects';

    public const STATUSES = [301 => '301 Moved Permanently', 302 => '302 Found', 307 => '307 Temporary Redirect', 308 => '308 Permanent Redirect'];

    protected $table = 'redirects';

    protected $fillable = ['published', 'source', 'destination', 'status', 'auto_prepend_locale', 'redirectable_type', 'redirectable_id'];

    protected $casts = [
        'published' => 'boolean',
        'auto_prepend_locale' => 'boolean',
        'status' => 'integer',
    ];

    protected static function booted(): void
    {
        // Twill's bulk actions update with a query: the repository forgets too.
        $forget = fn () => DatabaseRedirectSource::forget();
        static::saved($forget);
        static::deleted($forget);
    }

    public function redirectable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @param  Builder<Redirect>  $query */
    public function scopeOf(Builder $query, \Illuminate\Database\Eloquent\Model $record): void
    {
        $query->where('redirectable_type', $record->getMorphClass())->where('redirectable_id', $record->getKey());
    }

    public function toRule(): RedirectRule
    {
        return new RedirectRule($this->source, $this->destination, $this->status ?: 301, $this->auto_prepend_locale);
    }
}
