<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models;

use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectResolver;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Schema;

/**
 * A redirect of the redirects table, to a fixed path or URL (destination) or
 * to a record (redirectable, with the locale of its URL): then it follows
 * the record's URL. Created by editors or, when a public URL of a record
 * changes, by the package.
 *
 * @property string $source
 * @property string|null $destination
 * @property string|null $locale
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

    /** The browser field of the redirect form that picks the record. */
    public const TARGET_FIELD = 'redirectable';

    public const STATUSES = [301 => '301 Moved Permanently', 302 => '302 Found', 307 => '307 Temporary Redirect', 308 => '308 Permanent Redirect'];

    protected $table = 'redirects';

    protected $fillable = ['published', 'source', 'destination', 'status', 'auto_prepend_locale', 'redirectable_type', 'redirectable_id', 'locale'];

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

        // The 404s of the source are answered now.
        static::saved(function (Redirect $redirect) {
            if ($redirect->published && Schema::hasTable('not_found_urls')) {
                NotFoundUrl::forgetRedirected($redirect->source, (bool) $redirect->auto_prepend_locale, app(RedirectResolver::class)->locales());
            }
        });
    }

    /** The record the redirect leads to, if linked. */
    public function redirectable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isLinked(): bool
    {
        return $this->redirectable_type !== null && $this->redirectable_id !== null;
    }

    /** "Page #3 · en", or the fixed destination. */
    public function destinationLabel(): string
    {
        if (! $this->isLinked()) {
            return (string) $this->destination;
        }

        return class_basename((string) $this->redirectable_type).' #'.$this->redirectable_id.($this->locale ? ' · '.$this->locale : '');
    }

    /** @param  Builder<Redirect>  $query */
    public function scopeOf(Builder $query, \Illuminate\Database\Eloquent\Model $record): void
    {
        $query->where('redirectable_type', $record->getMorphClass())->where('redirectable_id', $record->getKey());
    }

    public function toRule(): RedirectRule
    {
        return new RedirectRule(
            $this->source,
            (string) $this->destination,
            $this->status ?: 301,
            $this->auto_prepend_locale,
            $this->redirectable_type,
            $this->redirectable_id,
            $this->locale,
        );
    }
}
