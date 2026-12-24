<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Controllers;

use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;

class ArticleListingController extends ListingStub
{
    use ListsSeoGaps;

    public function columns(): TableColumns
    {
        return $this->getIndexTableColumns();
    }
}
