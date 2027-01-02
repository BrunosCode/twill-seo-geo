<?php

namespace BrunosCode\TwillSeoGeo\Twill\Concerns;

use A17\Twill\Models\Behaviors\HasPresenter;
use A17\Twill\Models\Behaviors\IsTranslatable;
use A17\Twill\Models\Tag;
use BrunosCode\TwillSeoGeo\Twill\TwillModel;
use Cartalyst\Tags\TaggableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Makes a model of laravel-seo-geo one of a Twill module: it can't extend
 * Twill's base model too, so this trait has what Twill asks of it
 * (TwillModelContract). The scopes are Twill's own, whatever its version.
 */
trait IsTwillModule
{
    use HasPresenter;
    use IsTranslatable;
    use SoftDeletes;
    use TaggableTrait;

    /** @param  Builder<static>  $query */
    public function scopePublished(Builder $query): Builder
    {
        return $this->twillModel()->scopePublished($query);
    }

    /** @param  Builder<static>  $query */
    public function scopeAccessible(Builder $query): Builder
    {
        return $this->twillModel()->scopeAccessible($query);
    }

    /** @param  Builder<static>  $query */
    public function scopeOnlyTrashed(Builder $query): Builder
    {
        return $this->twillModel()->scopeOnlyTrashed($query);
    }

    /** @param  Builder<static>  $query */
    public function scopeDraft(Builder $query): Builder
    {
        return $this->twillModel()->scopeDraft($query);
    }

    /** @return list<string> None: the fields are the same in every language. */
    public function getTranslatedAttributes(): array
    {
        return [];
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(static::$tagsModel, 'taggable', config('twill.tagged_table', 'tagged'), 'taggable_id', 'tag_id');
    }

    protected static function bootTaggableTrait(): void
    {
        static::$tagsModel = Tag::class;
    }

    private function twillModel(): TwillModel
    {
        return (new TwillModel)->setTable($this->getTable())->fillable($this->getFillable());
    }
}
