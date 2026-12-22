<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Services\Listings\Columns\Link;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Concerns\EscapesListing;

/**
 * The paths answered with a 404, most hit first. Editors redirect them, or
 * delete the noise; a redirect saved for a path removes it from the list.
 */
class NotFoundUrlController extends ModuleController
{
    use EscapesListing;

    protected $moduleName = 'notFoundUrls';

    protected $defaultOrders = ['hits' => 'desc'];

    protected function setUpController(): void
    {
        $this->setTitleColumnKey('path');
        $this->setTitleColumnLabel('Path');
        $this->setSearchColumns(['path', 'last_referer']);
        $this->setModelName('NotFoundUrl');

        $this->disableCreate();
        $this->disableEdit();
        $this->disableEditor();
        $this->disablePublish();
        $this->disableBulkPublish();
        $this->disablePermalink();
        $this->disableSortable();
        $this->disableRestore();
        $this->disableBulkRestore();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        $columns = [
            Text::make()->field('hits')->title('Hits')->sortable(),
            Text::make()->field('last_seen_at')->title('Last seen')->sortable()
                ->customRender(fn (NotFoundUrl $url) => $url->last_seen_at?->toDateTimeString() ?? ''),
            Text::make()->field('last_referer')->title('Last referer')
                ->customRender(fn (NotFoundUrl $url) => e((string) $url->last_referer)),
        ];

        if (app(FeatureRegistry::class)->isEnabled('redirects')) {
            // The path comes from the request: escaped, it is any visitor's input.
            $columns[] = Link::make()->field('redirect')->title('')
                ->url(fn (NotFoundUrl $url) => e(moduleRoute('redirects', 'seo', 'create', ['source' => $url->path])))
                ->content(e('Redirect…'));
        }

        return TableColumns::make($columns);
    }
}
