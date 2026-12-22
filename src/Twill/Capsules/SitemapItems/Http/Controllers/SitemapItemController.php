<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use BrunosCode\TwillSeoGeo\Twill\Concerns\EscapesListing;

/**
 * The URLs of the sitemap. They follow the records: editors only switch a
 * URL off (unpublish) to leave it out of the sitemap.
 */
class SitemapItemController extends ModuleController
{
    use EscapesListing;

    protected $moduleName = 'sitemapItems';

    protected function setUpController(): void
    {
        $this->setTitleColumnKey('url');
        $this->setTitleColumnLabel('URL');
        $this->setSearchColumns(['url']);
        $this->setModelName('SitemapItem');

        $this->disableCreate();
        $this->disableEdit();
        $this->disableEditor();
        $this->disableDelete();
        $this->disableBulkDelete();
        $this->disableRestore();
        $this->disableForceDelete();
        $this->disableBulkRestore();
        $this->disableBulkForceDelete();
        $this->disablePermalink();
        $this->disableSortable();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return TableColumns::make([
            Text::make()->field('locale')->title('Locale')->sortable()
                ->customRender(fn (SitemapItem $item) => e($item->locale)),
            Text::make()->field('sitemapable_type')->title('Record')
                ->customRender(fn (SitemapItem $item) => e(class_basename($item->sitemapable_type).' #'.$item->sitemapable_id)),
            Text::make()->field('last_modified_at')->title('Last modified')->sortable()
                ->customRender(fn (SitemapItem $item) => $item->last_modified_at?->toDateTimeString() ?? ''),
        ]);
    }
}
