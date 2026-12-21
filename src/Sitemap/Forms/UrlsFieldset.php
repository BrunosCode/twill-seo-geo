<?php

namespace BrunosCode\TwillSeoGeo\Sitemap\Forms;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\BladePartial;
use A17\Twill\Services\Forms\Fieldset;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Database\Eloquent\Model;

/**
 * Side fieldset of the record's form: its URLs in the sitemap, read only.
 *
 *     public function getSideFieldsets(TwillModelContract $model): Form
 *     {
 *         return parent::getSideFieldsets($model)->addFieldset(UrlsFieldset::make($model));
 *     }
 */
class UrlsFieldset
{
    public static function make(TwillModelContract $model): Fieldset
    {
        $items = $model instanceof Model && $model->exists
            ? SitemapItem::query()->of($model)->orderBy('locale')->get()
            : collect();

        return Fieldset::make()
            ->title('URLs')
            ->id('seo-geo-urls')
            ->fields([
                BladePartial::make()->view('twill-seo-geo::fields.urls')->withAdditionalParams([
                    'sitemapItems' => $items,
                    'sitemapListUrl' => route(config('twill.admin_route_name_prefix', 'admin.').'seo.sitemapItems.index'),
                ]),
            ]);
    }
}
