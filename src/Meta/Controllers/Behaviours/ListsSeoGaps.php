<?php

namespace BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours;

use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\Filters\QuickFilter;
use A17\Twill\Services\Listings\Filters\QuickFilters;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Meta\SeoGaps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * For the Twill ModuleController of a model with HasSeoMetadata: the listing
 * gets an "SEO" column with the empty SEO fields of each record, per locale,
 * and an "SEO incomplete" quick filter. The fields are those of
 * `seo-geo.features.meta.required`.
 *
 * A controller that defines getIndexTableColumns() or quickFilters() itself
 * adds seoGapsColumn() and seoGapsQuickFilter() there.
 */
trait ListsSeoGaps
{
    protected function getIndexTableColumns(): TableColumns
    {
        return parent::getIndexTableColumns()->add($this->seoGapsColumn());
    }

    public function quickFilters(): QuickFilters
    {
        return parent::quickFilters()->add($this->seoGapsQuickFilter());
    }

    protected function seoGapsColumn(): Text
    {
        return Text::make()
            ->field('seo_gaps')
            ->title('SEO')
            ->optional()
            ->customRender(fn (Model $record) => e(app(SeoGaps::class)->describe($record)));
    }

    protected function seoGapsQuickFilter(): QuickFilter
    {
        return QuickFilter::make()
            ->label('SEO incomplete')
            ->queryString('seo-incomplete')
            ->amount(fn () => app(SeoGaps::class)->incomplete($this->repository->getBaseModel()->newQuery())->count())
            ->apply(fn (Builder $query) => app(SeoGaps::class)->incomplete($query));
    }
}
